<?php

namespace App\Services;

use App\Enums\OrderFulfilmentStatus;
use App\Enums\OrderPaymentStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Events\OrderPlacedEvent;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Models\ProductVariation;
use App\Models\ShippingPoint;
use App\Services\Payment\MpesaGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(
        private CartService $cart,
        private MpesaGateway $mpesa,
        private CouponService $coupons,
    ) {}

    /**
     * Create the order + payment and initiate STK Push.
     *
     * @return array{order: Order, payment: Payment, stk_response: array}
     */

    public function placeOrder(Cart $cart, array $customer): array
    {
        Log::info('Checkout: placeOrder START', [
            'cart_id' => $cart->id,
            'cart_user_id' => $cart->user_id ?? null,
            'customer_email' => $customer['email'] ?? null,
            'customer_phone' => $customer['phone'] ?? null,
            'shipping_point_id' => $customer['shipping_point_id'] ?? null,
            'idempotency_key' => $customer['idempotency_key'] ?? null,
        ]);

        $result = DB::transaction(function () use ($cart, $customer) {
            Log::debug('Checkout: transaction opened, loading cart items');

            $items = $cart->items()
                ->with('variation.product')
                ->lockForUpdate()
                ->get();

            Log::debug('Checkout: cart items loaded', [
                'cart_id' => $cart->id,
                'item_count' => $items->count(),
            ]);

            if ($items->isEmpty()) {
                Log::warning('Checkout: aborting — cart is empty', [
                    'cart_id' => $cart->id,
                ]);

                throw new \InvalidArgumentException('Your cart is empty.');
            }

            $subtotal = 0.0;
            $snapshots = [];

            /*
        |--------------------------------------------------------------------------
        | Validate stock and calculate order subtotal
        |--------------------------------------------------------------------------
        */

            foreach ($items as $item) {
                $variation = ProductVariation::whereKey($item->variation_id)
                    ->lockForUpdate()
                    ->first();

                Log::debug('Checkout: processing line item', [
                    'cart_item_id' => $item->id,
                    'variation_id' => $item->variation_id,
                    'requested_qty' => $item->quantity,
                    'variation_found' => (bool) $variation,
                    'available_stock' => $variation?->stock_quantity,
                ]);

                if (! $variation || $variation->stock_quantity < $item->quantity) {
                    $name = $variation?->product?->name ?? 'a product';

                    Log::warning('Checkout: aborting — insufficient stock', [
                        'variation_id' => $item->variation_id,
                        'product_name' => $name,
                        'requested_qty' => $item->quantity,
                        'available_stock' => $variation?->stock_quantity ?? 0,
                    ]);

                    throw new \InvalidArgumentException(
                        "Insufficient stock for {$name}. Only "
                            . ($variation?->stock_quantity ?? 0)
                            . ' available.'
                    );
                }

                $unitPrice = (float) (
                    $variation->sale_price
                    ?? $variation->price
                    ?? $variation->product->price
                );

                $lineTotal = $unitPrice * $item->quantity;
                $subtotal += $lineTotal;

                Log::debug('Checkout: line item priced', [
                    'variation_id' => $variation->id,
                    'sku' => $variation->sku,
                    'unit_price' => $unitPrice,
                    'quantity' => $item->quantity,
                    'line_total' => $lineTotal,
                    'running_subtotal' => $subtotal,
                ]);

                $snapshots[] = [
                    'variation_id' => $variation->id,
                    'product_name' => $variation->product->name,
                    'sku' => $variation->sku,
                    'attributes' => $variation->attributeValues->map(fn($av) => [
                        'name' => $av->attribute->name,
                        'value' => $av->value,
                    ])->values()->all(),
                    'unit_price' => number_format($unitPrice, 2, '.', ''),
                    'quantity' => $item->quantity,
                    'line_total' => number_format($lineTotal, 2, '.', ''),
                ];
            }

            Log::info('Checkout: subtotal computed', [
                'cart_id' => $cart->id,
                'subtotal' => $subtotal,
                'line_count' => count($snapshots),
            ]);

            /*
        |--------------------------------------------------------------------------
        | Validate and apply coupon
        |--------------------------------------------------------------------------
        */

            $couponCode = $this->cart->getCouponCode();
            $discountTotal = 0.0;
            $coupon = null;

            Log::debug('Checkout: coupon lookup', [
                'coupon_code_from_cart' => $couponCode,
            ]);

            if ($couponCode) {
                try {
                    $couponResult = $this->coupons->validate(
                        $couponCode,
                        $subtotal,
                        $customer['email'],
                        auth()->user(),
                    );

                    $coupon = $couponResult['coupon'];
                    $discountTotal = $couponResult['discount'];

                    Log::info('Checkout: coupon applied', [
                        'coupon_code' => $coupon?->code,
                        'discount_total' => $discountTotal,
                    ]);
                } catch (\InvalidArgumentException $e) {
                    // Coupon became invalid between cart and checkout.
                    // Clear it silently, preserving the existing checkout behaviour.

                    Log::warning('Checkout: coupon invalid at checkout — clearing silently', [
                        'coupon_code' => $couponCode,
                        'reason' => $e->getMessage(),
                    ]);

                    $this->cart->forgetCoupon();
                }
            } else {
                Log::debug('Checkout: no coupon in cart');
            }

            /*
|--------------------------------------------------------------------------
| Resolve shipping point and determine shipping fee
|--------------------------------------------------------------------------
|
| Never trust a shipping fee submitted by the frontend.
| Always retrieve the active pickup point and its configured fee
| from the database.
|
*/

            $shippingPoint = ShippingPoint::query()
                ->whereKey($customer['shipping_point_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            Log::debug('Checkout: shipping point lookup', [
                'shipping_point_id' => $customer['shipping_point_id'],
                'point_found' => (bool) $shippingPoint,
                'point_active' => $shippingPoint?->is_active,
            ]);

            if (! $shippingPoint) {
                Log::warning('Checkout: aborting — shipping point unavailable', [
                    'shipping_point_id' => $customer['shipping_point_id'],
                ]);

                throw new \InvalidArgumentException(
                    'The selected pickup point is no longer available. Please select another pickup point.'
                );
            }

            // Always charge the configured pickup-point fee.
            // There is no free-shipping threshold.
            $shippingFee = (float) $shippingPoint->fee;

            $grandTotal = max(0, $subtotal - $discountTotal + $shippingFee);

            Log::info('Checkout: totals computed', [
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'shipping_point_id' => $shippingPoint->id,
                'shipping_courier' => $shippingPoint->courier,
                'shipping_region' => $shippingPoint->region,
                'shipping_center' => $shippingPoint->center,
                'shipping_fee' => $shippingFee,
                'grand_total' => $grandTotal,
                'coupon_code' => $coupon?->code,
            ]);

            /*
        |--------------------------------------------------------------------------
        | Create order
        |--------------------------------------------------------------------------
        */

            $orderNumber = $this->generateOrderNumber();

            Log::debug('Checkout: creating order', [
                'order_number' => $orderNumber,
                'user_id' => auth()->id(),
            ]);

            $order = Order::create([
                'ulid' => (string) Str::ulid(),
                'order_number' => $orderNumber,
                'user_id' => auth()->id(),
                'cart_id' => $cart->id,
                'customer_name' => $customer['name'],
                'customer_email' => $customer['email'],
                'customer_phone' => $customer['phone'],
                'shipping_address' => [
                    'shipping_point_id' => $shippingPoint->id,

                    'courier' => $shippingPoint->courier,
                    'region' => $shippingPoint->region,
                    'center' => $shippingPoint->center,
                    'street' => $shippingPoint->street,
                    'direction_tip' => $shippingPoint->direction_tip,

                    'recipient_name' => $customer['name'],
                    'phone' => $customer['phone'],

                    'instructions' => $customer['instructions'] ?? null,
                    'label' => $customer['address_label'] ?? null,
                ],
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'shipping_fee' => number_format($shippingFee, 2, '.', ''),
                'coupon_code' => $coupon?->code,
                'discount_total' => number_format($discountTotal, 2, '.', ''),
                'grand_total' => number_format($grandTotal, 2, '.', ''),
                'payment_status' => OrderPaymentStatus::Pending,
                'fulfilment_status' => OrderFulfilmentStatus::Pending,
                'idempotency_key' => $customer['idempotency_key'],
            ]);

            Log::info('Checkout: order created', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'grand_total' => $order->grand_total,
            ]);

            foreach ($snapshots as $snapshot) {
                $order->items()->create($snapshot);
            }

            Log::debug('Checkout: order items written', [
                'order_id' => $order->id,
                'item_count' => count($snapshots),
            ]);

            /*
        |--------------------------------------------------------------------------
        | Record coupon usage
        |--------------------------------------------------------------------------
        */

            if ($coupon) {
                $this->coupons->redeem(
                    $coupon,
                    $order,
                    $discountTotal,
                    auth()->user()
                );

                Log::info('Checkout: coupon redeemed', [
                    'order_id' => $order->id,
                    'coupon_code' => $coupon->code,
                    'discount_total' => $discountTotal,
                ]);
            }

            /*
        |--------------------------------------------------------------------------
        | Record initial order statuses
        |--------------------------------------------------------------------------
        */

            $order->recordStatus(null, 'pending', 'payment');
            $order->recordStatus(null, 'pending', 'fulfilment');

            Log::debug('Checkout: initial status history recorded', [
                'order_id' => $order->id,
            ]);

            /*
        |--------------------------------------------------------------------------
        | Create payment
        |--------------------------------------------------------------------------
        */

            $payment = Payment::create([
                'ulid' => (string) Str::ulid(),
                'order_id' => $order->id,
                'provider' => PaymentProvider::Mpesa,
                'amount' => $order->grand_total,
                'currency' => 'KES',
                'status' => PaymentStatus::Pending,
                'idempotency_key' => Str::uuid()->toString(),
            ]);

            Log::info('Checkout: payment record created', [
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'provider' => $payment->provider->value,
            ]);

            /*
        |--------------------------------------------------------------------------
        | Initiate M-Pesa STK Push
        |--------------------------------------------------------------------------
        */

            Log::info('Checkout: initiating M-Pesa STK push', [
                'payment_id' => $payment->id,
                'order_number' => $order->order_number,
                'phone' => $customer['phone'],
                'amount' => $order->grand_total,
            ]);

            $stkResponse = $this->mpesa->initiate(
                $payment,
                $customer['phone'],
                $order->order_number
            );

            Log::info('Checkout: M-Pesa STK raw response received', [
                'payment_id' => $payment->id,
                'order_number' => $order->order_number,
                'response' => $stkResponse,
            ]);

            /*
        |--------------------------------------------------------------------------
        | Validate Daraja acceptance
        |--------------------------------------------------------------------------
        |
        | This confirms that Daraja accepted the STK request.
        | It does NOT confirm that the customer completed payment.
        | Final payment success is handled by the M-Pesa callback.
        |
        */

            $checkoutRequestId = $stkResponse['checkoutRequestId'] ?? null;
            $responseCode = (string) ($stkResponse['responseCode'] ?? '');

            $stkAccepted = $responseCode === '0'
                && ! empty($checkoutRequestId);

            if (! $stkAccepted) {
                Log::error('Checkout: M-Pesa STK push was not accepted', [
                    'payment_id' => $payment->id,
                    'order_number' => $order->order_number,
                    'response_code' => $responseCode,
                    'response_description' => $stkResponse['responseDescription'] ?? null,
                    'error_code' => $stkResponse['errorCode'] ?? null,
                    'error_message' => $stkResponse['errorMessage'] ?? null,
                    'raw_response' => $stkResponse,
                ]);

                throw new \RuntimeException(
                    $stkResponse['responseDescription']
                        ?? $stkResponse['errorMessage']
                        ?? 'M-Pesa STK Push request was not accepted.'
                );
            }

            Log::info('Checkout: M-Pesa STK request accepted by Daraja', [
                'payment_id' => $payment->id,
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'checkout_request_id' => $checkoutRequestId,
                'merchant_request_id' => $stkResponse['merchantRequestId'] ?? null,
                'response_code' => $responseCode,
                'note' => 'Awaiting customer payment and Safaricom callback.',
            ]);

            /*
        |--------------------------------------------------------------------------
        | Update payment to Processing
        |--------------------------------------------------------------------------
        */

            $payment->update([
                'checkout_request_id' => $checkoutRequestId,
                'merchant_request_id' => $stkResponse['merchantRequestId'] ?? null,
                'status' => PaymentStatus::Processing,
                'raw_request' => [
                    'phone' => $customer['phone'],
                    'amount' => $order->grand_total,
                ],
                'raw_response' => $stkResponse,
            ]);

            Log::debug('Checkout: payment updated to Processing', [
                'payment_id' => $payment->id,
                'checkout_request_id' => $checkoutRequestId,
                'payment_status' => PaymentStatus::Processing->value,
            ]);

            /*
        |--------------------------------------------------------------------------
        | Record payment initiation attempt
        |--------------------------------------------------------------------------
        */

            PaymentAttempt::create([
                'payment_id' => $payment->id,
                'event' => 'initiate',
                'request_payload' => [
                    'phone' => $customer['phone'],
                    'amount' => $order->grand_total,
                ],
                'response_payload' => $stkResponse,
                'status_code' => 200,
            ]);

            Log::debug('Checkout: PaymentAttempt recorded', [
                'payment_id' => $payment->id,
                'event' => 'initiate',
                'checkout_request_id' => $checkoutRequestId,
            ]);

            return [
                'order' => $order,
                'payment' => $payment,
                'stk_response' => $stkResponse,
            ];
        });

        /*
    |--------------------------------------------------------------------------
    | Transaction committed
    |--------------------------------------------------------------------------
    |
    | No OrderPlacedEvent is dispatched here.
    | STK acceptance is not payment success.
    |
    */

        Log::info('Checkout: transaction committed; awaiting M-Pesa callback', [
            'order_id' => $result['order']->id,
            'order_number' => $result['order']->order_number,
            'payment_id' => $result['payment']->id,
            'checkout_request_id' => $result['stk_response']['checkoutRequestId'] ?? null,
            'payment_status' => $result['payment']->status->value,
        ]);

        Log::info('Checkout: placeOrder END', [
            'order_id' => $result['order']->id,
            'order_number' => $result['order']->order_number,
            'payment_id' => $result['payment']->id,
            'checkout_request_id' => $result['stk_response']['checkoutRequestId'] ?? null,
            'next_step' => 'Awaiting M-Pesa payment callback.',
        ]);

        return $result;
    }


    private function generateOrderNumber(): string
    {
        do {
            $number = 'ORD-' . substr((string) Str::ulid(), -12);
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}

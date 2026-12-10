<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderReview;
use App\Models\ProductReview;
use App\Models\StoreSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Display the authenticated customer's orders.
     */
    public function index(): Response
    {
        $orders = Order::query()
            ->where('user_id', auth()->id())
            ->withCount('items')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Customer/Orders/Index', [
            'orders' => $orders,
        ]);
    }

    /**
     * Display an individual order.
     */
    public function show(Order $order): Response
    {
        $this->authorizeOrderOwnership($order);

        $order->load([
            'items.variation',
            'items.productReview',
            'payments',
            'orderReview',
        ]);

        $isReviewEligible = $order->payment_status->value === 'paid'
            && $order->fulfilment_status->value === 'delivered';

        return Inertia::render('Customer/Orders/Show', [
            'order' => [
                'id' => $order->id,
                'ulid' => $order->ulid,
                'order_number' => $order->order_number,
                'created_at' => $order->created_at?->toDateTimeString(),

                'subtotal' => $order->subtotal,
                'shipping_fee' => $order->shipping_fee,
                'discount_total' => $order->discount_total,
                'coupon_code' => $order->coupon_code,
                'grand_total' => $order->grand_total,

                'payment_status' => $order->payment_status->value,
                'fulfilment_status' => $order->fulfilment_status->value,

                'shipping_address' => $order->shipping_address,

                'paid_at' => $order->paid_at?->toDateTimeString(),

                'can_review' => $isReviewEligible,

                'order_review' => $order->orderReview
                    ? [
                        'id' => $order->orderReview->id,
                        'rating' => $order->orderReview->rating,
                        'status' => $order->orderReview->status,
                        'title' => $order->orderReview->title,
                        'comment' => $order->orderReview->comment,
                    ]
                    : null,

                'items' => $order->items->map(function ($item) use ($isReviewEligible) {
                    $review = $item->productReview;

                    return [
                        'id' => $item->id,
                        'product_name' => $item->product_name,
                        'sku' => $item->sku,
                        'attributes' => $item->attributes,
                        'unit_price' => $item->unit_price,
                        'quantity' => $item->quantity,
                        'line_total' => $item->line_total,
                        'variation_id' => $item->variation_id,

                        'can_review' => $isReviewEligible
                            && $item->variation_id !== null
                            && $review === null,

                        'product_review' => $review
                            ? [
                                'id' => $review->id,
                                'rating' => $review->rating,
                                'status' => $review->status,
                                'title' => $review->title,
                                'comment' => $review->comment,
                            ]
                            : null,
                    ];
                })->values(),

                'payments' => $order->payments->map(fn($payment) => [
                    'provider' => $payment->provider->value,
                    'amount' => $payment->amount,
                    'status' => $payment->status->value,
                    'provider_reference' => $payment->provider_reference,
                    'paid_at' => $payment->paid_at?->toDateTimeString(),
                ])->values(),
            ],
        ]);
    }

    /**
     * Download the customer's order receipt.
     */
    public function printReceipt(Order $order)
    {
        $this->authorizeOrderOwnership($order);

        if (! $order->fulfilment_status->canGenerateReceipt()) {
            return back()->with(
                'error',
                'A receipt cannot be generated until the order is dispatched or delivered.'
            );
        }

        $order->load([
            'items',
            'payments',
        ]);

        $settings = StoreSetting::public()
            ->pluck('value', 'key')
            ->toArray();

        $pdf = Pdf::loadView('admin.orders.receipt-pdf', [
            'order' => $order,
            'settings' => $settings,
        ]);

        return $pdf->download(
            'receipt-' . $order->order_number . '.pdf'
        );
    }

    /**
     * Ensure customers can only access their own orders.
     */
    private function authorizeOrderOwnership(Order $order): void
    {
        abort_unless(
            (string) $order->user_id === (string) auth()->id(),
            403
        );
    }
}

<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderFulfilmentStatus;
use App\Enums\OrderPaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReview;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    /**
     * Display the authenticated customer's reviews.
     */
    public function index(Request $request): Response
    {
        $userId = $request->user()->id;

        $productReviews = ProductReview::query()
            ->with([
                'product:id,name,slug',
                'order:id',
            ])
            ->where('user_id', $userId)
            ->latest()
            ->paginate(10, ['*'], 'product_page')
            ->withQueryString();

        $orderReviews = OrderReview::query()
            ->with([
                'order:id',
            ])
            ->where('user_id', $userId)
            ->latest()
            ->paginate(10, ['*'], 'order_page')
            ->withQueryString();

        return Inertia::render('Customer/Reviews/Index', [
            'productReviews' => $productReviews,
            'orderReviews' => $orderReviews,
        ]);
    }

    /**
     * Submit a review for an individual purchased product.
     */
    public function storeProductReview(
        Request $request,
        Order $order,
        OrderItem $item
    ): RedirectResponse {
        $user = $request->user();

        // Ensure the order belongs to this customer and is reviewable.
        $this->ensureReviewableOrder($order, (string) $user->id);

        // Ensure the selected item belongs to the specified order.
        if ((string) $item->order_id !== (string) $order->id) {
            abort(404);
        }

        // Load the product variation to determine the actual product.
        $item->loadMissing('variation');

        if (! $item->variation || ! $item->variation->product_id) {
            throw ValidationException::withMessages([
                'review' => 'This order item cannot be reviewed because its product information is unavailable.',
            ]);
        }

        // Prevent duplicate reviews for the same order item.
        $alreadyReviewed = ProductReview::query()
            ->where('user_id', $user->id)
            ->where('order_item_id', $item->id)
            ->exists();

        if ($alreadyReviewed) {
            throw ValidationException::withMessages([
                'review' => 'You have already reviewed this product from this order.',
            ]);
        }

        $validated = $request->validate([
            'rating' => [
                'required',
                'integer',
                'between:1,5',
            ],
            'title' => [
                'nullable',
                'string',
                'max:255',
            ],
            'comment' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        ProductReview::create([
            'user_id' => $user->id,
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'product_id' => $item->variation->product_id,
            'rating' => $validated['rating'],
            'title' => $validated['title'] ?? null,
            'comment' => $validated['comment'] ?? null,
            'is_verified_purchase' => true,
            'status' => 'pending',
        ]);

        return back()->with(
            'success',
            'Thank you. Your product review has been submitted for approval.'
        );
    }

    /**
     * Submit an overall review for a completed order.
     */
    public function storeOrderReview(
        Request $request,
        Order $order
    ): RedirectResponse {
        $user = $request->user();

        // Ensure the order belongs to this customer and is reviewable.
        $this->ensureReviewableOrder($order, (string) $user->id);

        // Prevent duplicate reviews for the same order.
        $alreadyReviewed = OrderReview::query()
            ->where('user_id', $user->id)
            ->where('order_id', $order->id)
            ->exists();

        if ($alreadyReviewed) {
            throw ValidationException::withMessages([
                'review' => 'You have already reviewed this order.',
            ]);
        }

        $validated = $request->validate([
            'rating' => [
                'required',
                'integer',
                'between:1,5',
            ],
            'title' => [
                'nullable',
                'string',
                'max:255',
            ],
            'comment' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        OrderReview::create([
            'user_id' => $user->id,
            'order_id' => $order->id,
            'rating' => $validated['rating'],
            'title' => $validated['title'] ?? null,
            'comment' => $validated['comment'] ?? null,
            'status' => 'pending',
        ]);

        return back()->with(
            'success',
            'Thank you. Your order review has been submitted for approval.'
        );
    }

    /**
     * Ensure the order belongs to the customer,
     * has been successfully paid, and has been delivered.
     */
    private function ensureReviewableOrder(
        Order $order,
        string $userId
    ): void {
        // Customer ownership verification.
        if ((string) $order->user_id !== $userId) {
            abort(404);
        }

        // Payment status is an enum cast on the Order model.
        if ($order->payment_status !== OrderPaymentStatus::Paid) {
            throw ValidationException::withMessages([
                'review' => 'Only successfully paid orders can be reviewed.',
            ]);
        }

        // Fulfilment status is also an enum cast.
        if ($order->fulfilment_status !== OrderFulfilmentStatus::Delivered) {
            throw ValidationException::withMessages([
                'review' => 'You can review this order after it has been delivered.',
            ]);
        }
    }
}

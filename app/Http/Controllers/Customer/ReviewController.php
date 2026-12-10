<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReview;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $userId = $request->user()->id;

        $productReviews = ProductReview::query()
            ->with(['product:id,name,slug', 'order:id'])
            ->where('user_id', $userId)
            ->latest()
            ->paginate(10, ['*'], 'product_page')
            ->withQueryString();

        $orderReviews = OrderReview::query()
            ->with(['order:id'])
            ->where('user_id', $userId)
            ->latest()
            ->paginate(10, ['*'], 'order_page')
            ->withQueryString();

        return Inertia::render('Customer/Reviews/Index', [
            'productReviews' => $productReviews,
            'orderReviews' => $orderReviews,
        ]);
    }

    public function storeProductReview(
        Request $request,
        Order $order,
        OrderItem $item
    ): RedirectResponse {
        $user = $request->user();

        $this->ensureReviewableOrder($order, $user->id);

        if ((string) $item->order_id !== (string) $order->id) {
            abort(404);
        }

        $item->loadMissing('variation');

        if (! $item->variation || ! $item->variation->product_id) {
            throw ValidationException::withMessages([
                'review' => 'This order item cannot be reviewed because its product information is unavailable.',
            ]);
        }

        if (
            ProductReview::query()
            ->where('user_id', $user->id)
            ->where('order_item_id', $item->id)
            ->exists()
        ) {
            throw ValidationException::withMessages([
                'review' => 'You have already reviewed this product from this order.',
            ]);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:255'],
            'comment' => ['nullable', 'string', 'max:2000'],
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

    public function storeOrderReview(
        Request $request,
        Order $order
    ): RedirectResponse {
        $user = $request->user();

        $this->ensureReviewableOrder($order, $user->id);

        if (
            OrderReview::query()
            ->where('user_id', $user->id)
            ->where('order_id', $order->id)
            ->exists()
        ) {
            throw ValidationException::withMessages([
                'review' => 'You have already reviewed this order.',
            ]);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:255'],
            'comment' => ['nullable', 'string', 'max:2000'],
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

    private function ensureReviewableOrder(Order $order, string $userId): void
    {
        if ((string) $order->user_id !== $userId) {
            abort(404);
        }

        if ($order->payment_status !== 'paid') {
            throw ValidationException::withMessages([
                'review' => 'Only successfully paid orders can be reviewed.',
            ]);
        }

        if ($order->fulfilment_status !== 'delivered') {
            throw ValidationException::withMessages([
                'review' => 'You can review this order after it has been delivered.',
            ]);
        }
    }
}

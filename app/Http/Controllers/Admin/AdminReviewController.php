<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderReview;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $type = $request->string('type')->toString() ?: 'product';

        abort_unless(in_array($type, ['product', 'order'], true), 404);

        $status = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());

        $model = $type === 'product'
            ? ProductReview::query()->with([
                'user:id,name,email',
                'product:id,name,slug',
                'order:id',
                'orderItem:id',
            ])
            : OrderReview::query()->with([
                'user:id,name,email',
                'order:id,order_number',
            ]);

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $model->where('status', $status);
        } else {
            $status = '';
        }

        if ($search !== '') {
            $model->where(function ($query) use ($search, $type) {
                $query->whereHas('user', function ($userQuery) use ($search) {
                    $userQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });

                if ($type === 'product') {
                    $query->orWhereHas('product', function ($productQuery) use ($search) {
                        $productQuery->where('name', 'like', "%{$search}%");
                    });
                }

                $query->orWhere('order_id', 'like', "%{$search}%");
            });
        }

        $reviews = $model
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Admin/Reviews/Index', [
            'reviews' => $reviews,
            'filters' => [
                'type' => $type,
                'status' => $status,
                'search' => $search,
            ],
            'stats' => [
                'product' => [
                    'total' => ProductReview::count(),
                    'pending' => ProductReview::where('status', 'pending')->count(),
                    'approved' => ProductReview::where('status', 'approved')->count(),
                    'rejected' => ProductReview::where('status', 'rejected')->count(),
                ],
                'order' => [
                    'total' => OrderReview::count(),
                    'pending' => OrderReview::where('status', 'pending')->count(),
                    'approved' => OrderReview::where('status', 'approved')->count(),
                    'rejected' => OrderReview::where('status', 'rejected')->count(),
                ],
            ],
        ]);
    }

    public function approve(string $type, string $review): RedirectResponse
    {
        $model = $this->findReview($type, $review);

        $model->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Review approved successfully.');
    }

    public function reject(string $type, string $review): RedirectResponse
    {
        $model = $this->findReview($type, $review);

        $model->update([
            'status' => 'rejected',
            'approved_at' => null,
        ]);

        return back()->with('success', 'Review rejected successfully.');
    }

    public function destroy(string $type, string $review): RedirectResponse
    {
        $this->findReview($type, $review)->delete();

        return back()->with('success', 'Review deleted successfully.');
    }

    private function findReview(string $type, string $review): ProductReview|OrderReview
    {
        abort_unless(in_array($type, ['product', 'order'], true), 404);

        return $type === 'product'
            ? ProductReview::findOrFail($review)
            : OrderReview::findOrFail($review);
    }
}

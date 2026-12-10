<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingPoint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ShippingPointController extends Controller
{
    public function index(Request $request): Response
    {
        $points = ShippingPoint::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();

                $query->where(function ($q) use ($search) {
                    $q->where('courier', 'like', "%{$search}%")
                        ->orWhere('region', 'like', "%{$search}%")
                        ->orWhere('center', 'like', "%{$search}%")
                        ->orWhere('street', 'like', "%{$search}%");
                });
            })
            ->orderBy('region')
            ->orderBy('courier')
            ->orderBy('center')
            ->paginate(10)
            ->withQueryString()
            ->through(fn(ShippingPoint $point) => [
                'id' => $point->id,
                'courier' => $point->courier,
                'region' => $point->region,
                'center' => $point->center,
                'street' => $point->street,
                'direction_tip' => $point->direction_tip,
                'fee' => $point->fee,
                'is_active' => $point->is_active,
                'customer_addresses_count' => $point->customerAddresses()->count(),
            ]);
        return Inertia::render('Admin/Shipping/AdminIndex', [
            'points' => $points,
            'filters' => [
                'search' => $request->get('search'),
            ],
            'stats' => [
                'total' => ShippingPoint::count(),
                'active' => ShippingPoint::where('is_active', true)->count(),
                'inactive' => ShippingPoint::where('is_active', false)->count(),
            ],
        ]);
    }


    public function store(Request $request): RedirectResponse
    {

        $data = $this->validated($request);

        $point = ShippingPoint::create($data);

        return back()->with('success', 'Pickup point created successfully.');
    }

    public function update(Request $request, ShippingPoint $point): RedirectResponse
    {


        $data = $this->validated($request);

        $point->update($data);

        return back()->with('success', 'Pickup point updated successfully.');
    }

    public function destroy(ShippingPoint $point): RedirectResponse
    {


        if ($point->customerAddresses()->exists()) {

            return back()->with(
                'error',
                'This pickup point is saved by customers. Deactivate it instead of deleting it.'
            );
        }

        $point->delete();

        return back()->with('success', 'Pickup point deleted successfully.');
    }

    public function toggle(ShippingPoint $point): RedirectResponse
    {
        $point->update([
            'is_active' => ! $point->is_active,
        ]);

        return back()->with(
            'success',
            $point->is_active
                ? 'Pickup point activated.'
                : 'Pickup point deactivated.'
        );
    }


    public function bulkUpdate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'points' => ['required', 'array', 'min:1'],
            'points.*.id' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists('shipping_points', 'id'),
            ],
            'points.*.fee' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'points.*.is_active' => ['required', 'boolean'],
        ]);

        foreach ($data['points'] as $row) {
            ShippingPoint::whereKey($row['id'])->update([
                'fee' => number_format((float) $row['fee'], 2, '.', ''),
                'is_active' => $row['is_active'],
            ]);
        }

        return back()->with('success', 'Pickup-point fees and availability updated.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'courier' => ['required', 'string', 'max:100'],
            'region' => ['required', 'string', 'max:150'],
            'center' => ['required', 'string', 'max:150'],
            'street' => ['required', 'string', 'max:255'],
            'direction_tip' => ['nullable', 'string', 'max:255'],
            'fee' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'courier.required' => 'Please enter the courier name.',
            'region.required' => 'Please enter the region.',
            'center.required' => 'Please enter the pickup center.',
            'street.required' => 'Please enter the street or physical location.',
            'fee.required' => 'Please enter the pickup fee.',
            'fee.min' => 'The pickup fee cannot be negative.',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use App\Models\ShippingPoint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();

        $addresses = $user->addresses()
            ->with('shippingPoint')
            ->orderByDesc('is_default')
            ->orderBy('label')
            ->get();

        $shippingPoints = ShippingPoint::query()
            ->where('is_active', true)
            ->orderBy('region')
            ->orderBy('courier')
            ->orderBy('center')
            ->get([
                'id',
                'courier',
                'region',
                'center',
                'street',
                'direction_tip',
                'fee',
            ]);

        return Inertia::render('Customer/Addresses/Index', [
            'addresses' => $addresses,
            'shippingPoints' => $shippingPoints,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $user = auth()->user();

        DB::transaction(function () use ($data, $user) {
            $isFirstAddress = ! $user->addresses()->exists();

            $data['is_default'] = $isFirstAddress
                ? true
                : ($data['is_default'] ?? false);

            if ($data['is_default']) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create($data);
        });

        return back()->with('success', 'Pickup address saved successfully.');
    }

    public function update(Request $request, CustomerAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === auth()->id(), 403);

        $data = $this->validated($request);

        DB::transaction(function () use ($address, $data) {
            if (! empty($data['is_default']) && ! $address->is_default) {
                auth()->user()->addresses()
                    ->whereKeyNot($address->id)
                    ->update(['is_default' => false]);
            }

            $address->update($data);
        });

        return back()->with('success', 'Pickup address updated successfully.');
    }

    public function destroy(CustomerAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === auth()->id(), 403);

        $user = auth()->user();
        $wasDefault = $address->is_default;

        DB::transaction(function () use ($address, $user, $wasDefault) {
            $address->delete();

            if ($wasDefault) {
                $next = $user->addresses()
                    ->orderBy('created_at')
                    ->first();

                $next?->update(['is_default' => true]);
            }
        });

        return back()->with('success', 'Pickup address removed.');
    }

    public function setDefault(CustomerAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === auth()->id(), 403);

        DB::transaction(function () use ($address) {
            $user = auth()->user();

            $user->addresses()->update(['is_default' => false]);

            $address->update(['is_default' => true]);
        });

        return back()->with('success', 'Default pickup address updated.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'shipping_point_id' => [
                'required',
                'uuid',
                'exists:shipping_points,id',
                function ($attribute, $value, $fail) {
                    $active = ShippingPoint::query()
                        ->whereKey($value)
                        ->where('is_active', true)
                        ->exists();

                    if (! $active) {
                        $fail('Please select an available pickup point.');
                    }
                },
            ],
            'label' => ['nullable', 'string', 'max:50'],
            'is_default' => ['sometimes', 'boolean'],
        ], [
            'shipping_point_id.required' => 'Please select a pickup point.',
            'shipping_point_id.exists' => 'The selected pickup point does not exist.',

        ]);
    }
}

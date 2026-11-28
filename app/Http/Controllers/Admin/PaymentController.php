<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    private const STATUSES = [
        'pending',
        'processing',
        'succeeded',
        'failed',
        'cancelled',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->only([
            'search',
            'status',
            'provider',
        ]);

        $payments = Payment::query()
            ->with([
                'order:id,ulid,order_number,customer_name,customer_email,customer_phone,grand_total',
            ])
            ->withCount('attempts')
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $search = trim($request->string('search')->toString());

                $query->where(function (Builder $subQuery) use ($search) {
                    $subQuery
                        ->where('provider_reference', 'like', "%{$search}%")
                        ->orWhere('checkout_request_id', 'like', "%{$search}%")
                        ->orWhere('merchant_request_id', 'like', "%{$search}%")
                        ->orWhere('ulid', 'like', "%{$search}%")
                        ->orWhereHas('order', function (Builder $orderQuery) use ($search) {
                            $orderQuery
                                ->where('order_number', 'like', "%{$search}%")
                                ->orWhere('customer_name', 'like', "%{$search}%")
                                ->orWhere('customer_email', 'like', "%{$search}%")
                                ->orWhere('customer_phone', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                $request->filled('status') && in_array($request->status, self::STATUSES, true),
                fn (Builder $query) => $query->where('status', $request->status)
            )
            ->when(
                $request->filled('provider'),
                fn (Builder $query) => $query->where('provider', $request->provider)
            )
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Payment $payment) => [
                'id' => $payment->id,
                'ulid' => $payment->ulid,
                'provider' => $payment->provider->value,
                'amount' => number_format((float) $payment->amount, 2),
                'currency' => $payment->currency,
                'status' => $payment->status->value,
                'provider_reference' => $payment->provider_reference,
                'checkout_request_id' => $payment->checkout_request_id,
                'attempts_count' => $payment->attempts_count,
                'paid_at' => $this->formatDate($payment->paid_at),
                'created_at' => $this->formatDate($payment->created_at),
                'order' => $payment->order ? [
                    'ulid' => $payment->order->ulid,
                    'order_number' => $payment->order->order_number,
                    'customer_name' => $payment->order->customer_name,
                    'customer_email' => $payment->order->customer_email,
                ] : null,
            ]);

        return Inertia::render('Admin/Payments/Index', [
            'payments' => $payments,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
                'provider' => $filters['provider'] ?? '',
            ],
            'statuses' => collect(self::STATUSES)->map(fn ($status) => [
                'value' => $status,
                'label' => ucfirst($status),
            ])->values(),
            'providers' => [
                ['value' => 'mpesa', 'label' => 'M-Pesa'],
            ],
            'stats' => [
                'total' => Payment::count(),
                'pending' => Payment::where('status', 'pending')->count(),
                'processing' => Payment::where('status', 'processing')->count(),
                'succeeded' => Payment::where('status', 'succeeded')->count(),
                'failed' => Payment::where('status', 'failed')->count(),
            ],
        ]);
    }

    public function show(Payment $payment): Response
    {
        $payment->load([
            'order',
            'attempts' => fn ($query) => $query->orderBy('created_at'),
        ]);

        $order = $payment->order;

        return Inertia::render('Admin/Payments/Show', [
            'payment' => [
                'id' => $payment->id,
                'ulid' => $payment->ulid,
                'provider' => $payment->provider->value,
                'amount' => number_format((float) $payment->amount, 2),
                'currency' => $payment->currency,
                'status' => $payment->status->value,
                'checkout_request_id' => $payment->checkout_request_id,
                'merchant_request_id' => $payment->merchant_request_id,
                'provider_reference' => $payment->provider_reference,
                'idempotency_key' => $payment->idempotency_key,
                'failure_reason' => $payment->failure_reason,
                'paid_at' => $this->formatDate($payment->paid_at),
                'created_at' => $this->formatDate($payment->created_at),
                'updated_at' => $this->formatDate($payment->updated_at),

                'raw_request' => $this->sanitizePayload($payment->raw_request),
                'raw_response' => $this->sanitizePayload($payment->raw_response),

                'order' => $order ? [
                    'id' => $order->id,
                    'ulid' => $order->ulid,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_name,
                    'customer_email' => $order->customer_email,
                    'customer_phone' => $order->customer_phone,
                    'grand_total' => number_format((float) $order->grand_total, 2),
                    'payment_status' => $order->payment_status->value,
                    'fulfilment_status' => $order->fulfilment_status->value,
                ] : null,

                'attempts' => $payment->attempts->map(fn (PaymentAttempt $attempt) => [
                    'id' => $attempt->id,
                    'event' => $attempt->event,
                    'status_code' => $attempt->status_code,
                    'request_payload' => $this->sanitizePayload($attempt->request_payload),
                    'response_payload' => $this->sanitizePayload($attempt->response_payload),
                    'created_at' => $this->formatDate($attempt->created_at),
                ])->values(),
            ],
        ]);
    }

    private function formatDate($date): ?string
    {
        return $date
            ? Carbon::parse($date)->format('D d-m-Y H:i:s')
            : null;
    }

    /**
     * Remove credentials and mask phone numbers before exposing
     * provider payloads in the admin interface.
     */
    private function sanitizePayload(mixed $payload): mixed
    {
        if (! is_array($payload)) {
            return $payload;
        }

        $sensitiveKeys = [
            'password',
            'secret',
            'token',
            'authorization',
            'api_key',
            'apikey',
            'passkey',
            'securitycredential',
            'pin',
        ];

        $phoneKeys = [
            'phone',
            'phonenumber',
            'msisdn',
            'mobile',
            'recipient',
        ];

        $sanitized = [];

        foreach ($payload as $key => $value) {
            $normalizedKey = strtolower(str_replace(['_', '-'], '', (string) $key));

            if (
                collect($sensitiveKeys)->contains(
                    fn ($sensitiveKey) => str_contains($normalizedKey, $sensitiveKey)
                )
            ) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            if (
                collect($phoneKeys)->contains(
                    fn ($phoneKey) => str_contains($normalizedKey, $phoneKey)
                )
            ) {
                $sanitized[$key] = $this->maskPhone($value);
                continue;
            }

            $sanitized[$key] = is_array($value)
                ? $this->sanitizePayload($value)
                : $value;
        }

        return $sanitized;
    }

    private function maskPhone(mixed $value): mixed
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return $value;
        }

        $phone = (string) $value;

        if (strlen($phone) < 7) {
            return '[MASKED]';
        }

        return substr($phone, 0, 3)
            . str_repeat('*', max(0, strlen($phone) - 7))
            . substr($phone, -4);
    }
}

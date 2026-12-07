<?php

namespace App\Jobs;

use App\Enums\OrderPaymentStatus;
use App\Models\Payment;
use App\Models\PaymentAttempt;
use App\Services\InventoryService;
use App\Services\Payment\MpesaGateway;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReconcileMpesaPaymentJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Queue exception retries.
     */
    public int $tries = 3;

    /**
     * Prevent duplicate queued jobs for the same payment.
     */
    public int $uniqueFor = 3600;

    public function __construct(
        public string $paymentId
    ) {}

    public function uniqueId(): string
    {
        return 'mpesa-reconciliation-' . $this->paymentId;
    }

    public function handle(
        MpesaGateway $gateway,
        InventoryService $inventory
    ): void {
        /*
        |--------------------------------------------------------------------------
        | Step 1: Reserve the single reconciliation query
        |--------------------------------------------------------------------------
        |
        | We use the existing payment_attempts table to ensure that a payment
        | can only be queried once.
        |
        | The reservation is created before contacting Safaricom. This
        | prevents another job from sending a duplicate query.
        |
        */

        $reservation = DB::transaction(function () {
            $payment = Payment::query()
                ->whereKey($this->paymentId)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                return null;
            }

            if ($payment->status->value !== 'processing') {
                return null;
            }

            if (! $payment->checkout_request_id) {
                return null;
            }

            // Do not query this payment more than once.
            $alreadyQueried = $payment->attempts()
                ->where('event', 'query')
                ->exists();

            if ($alreadyQueried) {
                return null;
            }

            // Ensure the payment has reached the five-minute threshold.
            if ($payment->created_at->gt(now()->subMinutes(5))) {
                return null;
            }

            $attempt = $payment->attempts()->create([
                'event' => 'query',
                'request_payload' => [
                    'CheckoutRequestID' => $payment->checkout_request_id,
                ],
                'response_payload' => [
                    'state' => 'query_reserved',
                ],
                'status_code' => 0,
                'created_at' => now(),
            ]);

            return [
                'checkout_request_id' => $payment->checkout_request_id,
                'attempt_id' => $attempt->id,
            ];
        });

        if (! $reservation) {
            return;
        }

        $checkoutId = $reservation['checkout_request_id'];

        /*
        |--------------------------------------------------------------------------
        | Step 2: Query Safaricom once
        |--------------------------------------------------------------------------
        */

        Log::info('M-Pesa reconciliation: sending one status query', [
            'payment_id' => $this->paymentId,
            'checkout_request_id' => $checkoutId,
        ]);

        $status = $gateway->queryStatus($checkoutId);

        /*
        |--------------------------------------------------------------------------
        | Step 3: Update the existing payment attempt
        |--------------------------------------------------------------------------
        */

        $responseCode = (int) ($status['ResultCode'] ?? 0);

        PaymentAttempt::whereKey($reservation['attempt_id'])
            ->update([
                'response_payload' => $status ?? [
                    'error' => 'No response received from Daraja.',
                ],
                'status_code' => $responseCode,
            ]);

        if ($status === null) {
            Log::warning('M-Pesa reconciliation: no response received', [
                'payment_id' => $this->paymentId,
                'checkout_request_id' => $checkoutId,
            ]);

            // The query has been recorded. Do not automatically query again.
            return;
        }

        $resultCode = (int) ($status['ResultCode'] ?? -1);
        $resultDesc = $status['ResultDesc'] ?? 'No result description provided.';

        Log::info('M-Pesa reconciliation: response received', [
            'payment_id' => $this->paymentId,
            'checkout_request_id' => $checkoutId,
            'result_code' => $resultCode,
            'result_description' => $resultDesc,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Step 4: Handle successful payment
        |--------------------------------------------------------------------------
        */

        if ($resultCode === 0) {
            $receipt = $status['MpesaReceiptNumber'] ?? null;

            if (! $receipt) {
                Log::warning(
                    'M-Pesa reconciliation: success response has no receipt',
                    [
                        'payment_id' => $this->paymentId,
                        'checkout_request_id' => $checkoutId,
                    ]
                );

                // Wait for the normal callback or manual reconciliation.
                return;
            }

            $order = DB::transaction(function () use ($receipt, $inventory) {
                $payment = Payment::query()
                    ->whereKey($this->paymentId)
                    ->lockForUpdate()
                    ->first();

                if (! $payment || $payment->status->value !== 'processing') {
                    return null;
                }

                $payment->loadMissing('order.items.variation');

                $payment->markSucceeded($receipt);

                $payment->order->markPaid($receipt);

                foreach ($payment->order->items as $item) {
                    if ($item->variation) {
                        $inventory->recordSale(
                            $item->variation,
                            $item->quantity,
                            $payment->order
                        );
                    }
                }

                return $payment->order->fresh();
            });

            if ($order) {
                try {
                    \App\Events\OrderPaidEvent::dispatch($order);

                    Log::info(
                        'M-Pesa reconciliation: order successfully marked paid',
                        [
                            'payment_id' => $this->paymentId,
                            'order_id' => $order->id,
                            'order_number' => $order->order_number,
                            'receipt' => $receipt,
                        ]
                    );
                } catch (\Throwable $e) {
                    Log::error(
                        'M-Pesa reconciliation: paid notification dispatch failed',
                        [
                            'payment_id' => $this->paymentId,
                            'order_id' => $order->id,
                            'error' => $e->getMessage(),
                        ]
                    );
                }
            }

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Step 5: Handle definitive payment failure
        |--------------------------------------------------------------------------
        */

        if (in_array($resultCode, [1032, 1037, 1031, 2001, 1001], true)) {
            $order = DB::transaction(function () use ($resultCode, $resultDesc) {
                $payment = Payment::query()
                    ->whereKey($this->paymentId)
                    ->lockForUpdate()
                    ->first();

                if (! $payment || $payment->status->value !== 'processing') {
                    return null;
                }

                $payment->loadMissing('order');

                $payment->markFailed("{$resultCode}: {$resultDesc}");

                $order = $payment->order;

                $order->update([
                    'payment_status' => OrderPaymentStatus::Cancelled,
                    'cancelled_at' => now(),
                ]);

                $order->recordStatus(
                    'pending',
                    'cancelled',
                    'payment',
                    $resultDesc
                );

                return $order->fresh();
            });

            if ($order) {
                try {
                    \App\Events\PaymentFailedEvent::dispatch(
                        $order,
                        $resultDesc
                    );

                    Log::info(
                        'M-Pesa reconciliation: failed payment processed',
                        [
                            'payment_id' => $this->paymentId,
                            'order_id' => $order->id,
                            'result_code' => $resultCode,
                        ]
                    );
                } catch (\Throwable $e) {
                    Log::error(
                        'M-Pesa reconciliation: failure notification dispatch failed',
                        [
                            'payment_id' => $this->paymentId,
                            'order_id' => $order->id,
                            'error' => $e->getMessage(),
                        ]
                    );
                }
            }

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Step 6: Unresolved response
        |--------------------------------------------------------------------------
        |
        | Other response codes are retained for manual review.
        | No additional automatic query will be sent.
        |
        */

        Log::warning('M-Pesa reconciliation: unresolved response', [
            'payment_id' => $this->paymentId,
            'checkout_request_id' => $checkoutId,
            'result_code' => $resultCode,
            'result_description' => $resultDesc,
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('M-Pesa reconciliation job failed permanently', [
            'payment_id' => $this->paymentId,
            'error' => $e->getMessage(),
        ]);
    }
}

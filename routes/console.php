
<?php

use App\Jobs\ReconcileMpesaPaymentJob;
use App\Models\Payment;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| M-Pesa Payment Reconciliation
|--------------------------------------------------------------------------
|
| Run every five minutes.
|
| Only payments that:
| - Are still processing.
| - Have a CheckoutRequestID.
| - Are at least five minutes old.
| - Have never had a reconciliation query.
|
| Each payment is queried only once automatically.
|
*/

// Schedule::call(function () {
//     Payment::query()
//         ->where('status', 'processing')
//         ->whereNotNull('checkout_request_id')
//         ->where('created_at', '<=', now()->subMinutes(5))
//         ->whereDoesntHave('attempts', function ($query) {
//             $query->where('event', 'query');
//         })
//         ->orderBy('created_at')
//         ->limit(5)
//         ->get()
//         ->each(function (Payment $payment) {
//             ReconcileMpesaPaymentJob::dispatch($payment->id);
//         });

// })
//     ->everyFiveMinutes()
//     ->name('reconcile-mpesa-payments')
//     ->withoutOverlapping();

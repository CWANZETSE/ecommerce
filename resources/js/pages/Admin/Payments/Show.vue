<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { admin_payments_index, admin_orders_show } from "@/routes";
import {
    ArrowLeft,
    CheckCircle2,
    Clock3,
    FileJson,
    History,
    XCircle,
} from "@lucide/vue";

interface Payload {
    [key: string]: unknown;
}

interface PaymentAttempt {
    id: string;
    event: string;
    status_code: number | null;
    request_payload: Payload | null;
    response_payload: Payload | null;
    created_at: string | null;
}

interface PaymentDetails {
    id: string;
    ulid: string;
    provider: string;
    amount: string;
    currency: string;
    status: string;
    checkout_request_id: string | null;
    merchant_request_id: string | null;
    provider_reference: string | null;
    idempotency_key: string | null;
    failure_reason: string | null;
    paid_at: string | null;
    created_at: string | null;
    updated_at: string | null;
    raw_request: Payload | null;
    raw_response: Payload | null;
    order: {
        id: string;
        ulid: string;
        order_number: string;
        customer_name: string;
        customer_email: string;
        customer_phone: string;
        grand_total: string;
        payment_status: string;
        fulfilment_status: string;
    } | null;
    attempts: PaymentAttempt[];
}

const props = defineProps<{
    payment: PaymentDetails;
}>();

function badgeClass(status: string): string {
    switch (status) {
        case "succeeded":
        case "paid":
            return "badge bg-success/10 text-success dark:bg-success/15";
        case "pending":
            return "badge bg-warning/10 text-warning dark:bg-warning/15";
        case "processing":
            return "badge bg-info/10 text-info dark:bg-info/15";
        case "failed":
        case "cancelled":
            return "badge bg-error/10 text-error dark:bg-error/15";
        default:
            return "badge bg-slate-150 text-slate-600 dark:bg-navy-500 dark:text-navy-200";
    }
}

function formatPayload(payload: Payload | null): string {
    if (!payload || Object.keys(payload).length === 0) {
        return "No payload recorded.";
    }

    return JSON.stringify(payload, null, 2);
}

function eventLabel(event: string): string {
    return event.charAt(0).toUpperCase() + event.slice(1);
}
</script>

<template>
    <Head :title="`Payment ${payment.ulid}`" />

    <div class="p-4 sm:p-5 lg:p-6">
        <!-- Heading -->
        <div
            class="mb-6 overflow-hidden rounded-xl bg-primary/10 px-6 py-5 dark:bg-primary/10"
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h4
                        class="mb-3 text-xl font-semibold text-dark dark:text-white"
                    >
                        Payment details
                    </h4>

                    <p
                        class="break-all text-xs text-slate-500 dark:text-navy-300"
                    >
                        {{ payment.ulid }}
                    </p>
                </div>

                <Link
                    :href="admin_payments_index.url()"
                    class="inline-flex items-center gap-2 rounded-lg border border-primary/20 bg-white px-3.5 py-2 text-xs font-semibold text-primary transition-colors hover:bg-primary/5 dark:border-navy-500 dark:bg-navy-800 dark:text-accent-light"
                >
                    <ArrowLeft class="size-4" />
                    Back to payments
                </Link>
            </div>
        </div>

        <!-- Main summary -->
        <div class="mb-5 grid grid-cols-1 gap-4 lg:grid-cols-3">
            <div
                class="rounded-xl bg-white p-5 shadow-sm dark:bg-navy-800 lg:col-span-2"
            >
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p
                            class="text-xs uppercase tracking-wide text-slate-500"
                        >
                            Payment amount
                        </p>

                        <h2
                            class="mt-2 text-3xl font-bold text-slate-800 dark:text-white"
                        >
                            {{ payment.currency }} {{ payment.amount }}
                        </h2>
                    </div>

                    <span
                        :class="badgeClass(payment.status)"
                        class="rounded-full px-3 py-1.5 text-xs font-semibold capitalize"
                    >
                        {{ payment.status }}
                    </span>
                </div>

                <div
                    class="mt-6 grid grid-cols-1 gap-5 border-t border-slate-150 pt-5 dark:border-slate-700 sm:grid-cols-2"
                >
                    <div>
                        <p class="text-xs text-slate-400">Payment provider</p>
                        <p
                            class="mt-1 font-semibold text-slate-700 dark:text-navy-100"
                        >
                            {{ payment.provider.toUpperCase() }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-400">Created at</p>
                        <p
                            class="mt-1 font-medium text-slate-700 dark:text-navy-100"
                        >
                            {{ payment.created_at ?? "—" }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-400">Paid at</p>
                        <p
                            class="mt-1 font-medium text-slate-700 dark:text-navy-100"
                        >
                            {{ payment.paid_at ?? "—" }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs text-slate-400">Last updated</p>
                        <p
                            class="mt-1 font-medium text-slate-700 dark:text-navy-100"
                        >
                            {{ payment.updated_at ?? "—" }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-white p-5 shadow-sm dark:bg-navy-800">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-slate-800 dark:text-white">
                        Payment attempts
                    </h3>
                    <History class="size-5 text-primary" />
                </div>

                <p
                    class="mt-4 text-3xl font-bold text-slate-800 dark:text-white"
                >
                    {{ payment.attempts.length }}
                </p>

                <p class="mt-1 text-xs text-slate-500 dark:text-navy-300">
                    Recorded provider interactions
                </p>

                <div
                    class="mt-5 border-t border-slate-150 pt-4 dark:border-slate-700"
                >
                    <p class="text-xs text-slate-400">Payment status</p>
                    <span
                        :class="badgeClass(payment.status)"
                        class="mt-2 inline-flex capitalize"
                    >
                        {{ payment.status }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Order information -->
        <div
            v-if="payment.order"
            class="mb-5 rounded-xl bg-white p-5 shadow-sm dark:bg-navy-800"
        >
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h3 class="font-semibold text-slate-800 dark:text-white">
                    Related order
                </h3>

                <Link
                    :href="admin_orders_show.url(payment.order.ulid)"
                    class="text-xs font-semibold text-primary transition-colors hover:text-primary/70 dark:text-accent-light"
                >
                    View order →
                </Link>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <p class="text-xs text-slate-400">Order number</p>
                    <p
                        class="mt-1 font-semibold text-slate-700 dark:text-navy-100"
                    >
                        {{ payment.order.order_number }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Customer</p>
                    <p
                        class="mt-1 font-semibold text-slate-700 dark:text-navy-100"
                    >
                        {{ payment.order.customer_name }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        {{ payment.order.customer_email }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Customer phone</p>
                    <p
                        class="mt-1 font-medium text-slate-700 dark:text-navy-100"
                    >
                        {{ payment.order.customer_phone || "—" }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Order payment status</p>
                    <span
                        :class="badgeClass(payment.order.payment_status)"
                        class="mt-1 inline-flex capitalize"
                    >
                        {{ payment.order.payment_status }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Provider references -->
        <div class="mb-5 rounded-xl bg-white p-5 shadow-sm dark:bg-navy-800">
            <h3 class="mb-4 font-semibold text-slate-800 dark:text-white">
                Provider references
            </h3>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                <div>
                    <p class="text-xs text-slate-400">M-Pesa receipt</p>
                    <p
                        class="mt-1 break-all font-mono text-sm font-semibold text-slate-700 dark:text-navy-100"
                    >
                        {{ payment.provider_reference || "Not available" }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Checkout request ID</p>
                    <p
                        class="mt-1 break-all font-mono text-sm text-slate-700 dark:text-navy-100"
                    >
                        {{ payment.checkout_request_id || "Not available" }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Merchant request ID</p>
                    <p
                        class="mt-1 break-all font-mono text-sm text-slate-700 dark:text-navy-100"
                    >
                        {{ payment.merchant_request_id || "Not available" }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-slate-400">Idempotency key</p>
                    <p
                        class="mt-1 break-all font-mono text-sm text-slate-700 dark:text-navy-100"
                    >
                        {{ payment.idempotency_key || "Not available" }}
                    </p>
                </div>
            </div>

            <div
                v-if="payment.failure_reason"
                class="mt-5 rounded-lg border border-error/20 bg-error/5 p-4 dark:bg-error/10"
            >
                <div
                    class="flex items-center gap-2 text-sm font-semibold text-error"
                >
                    <XCircle class="size-4" />
                    Failure reason
                </div>
                <p class="mt-2 text-sm text-slate-700 dark:text-navy-100">
                    {{ payment.failure_reason }}
                </p>
            </div>
        </div>

        <!-- Attempts timeline -->
        <div class="mb-5 rounded-xl bg-white p-5 shadow-sm dark:bg-navy-800">
            <div class="mb-5 flex items-center justify-between gap-3">
                <div>
                    <h3 class="font-semibold text-slate-800 dark:text-white">
                        Payment attempt history
                    </h3>
                    <p class="mt-1 text-xs text-slate-500 dark:text-navy-300">
                        Request and response records captured during payment
                        processing.
                    </p>
                </div>

                <History class="size-5 text-primary" />
            </div>

            <div v-if="payment.attempts.length" class="space-y-5">
                <div
                    v-for="(attempt, index) in payment.attempts"
                    :key="attempt.id"
                    class="relative border-l-2 border-primary/20 pb-1 pl-6 last:border-transparent"
                >
                    <span
                        class="absolute -left-[9px] top-0 flex size-4 items-center justify-center rounded-full bg-primary/15 ring-4 ring-white dark:ring-navy-800"
                    >
                        <span class="size-1.5 rounded-full bg-primary" />
                    </span>

                    <div class="rounded-xl p-4 dark:border-slate-700">
                        <div
                            class="flex flex-wrap items-center justify-between gap-3"
                        >
                            <div class="flex items-center gap-2">
                                <h4
                                    class="font-semibold text-slate-800 dark:text-white"
                                >
                                    {{ eventLabel(attempt.event) }}
                                </h4>

                                <span
                                    class="badge rounded-full bg-primary/10 text-primary dark:bg-accent-light/15 dark:text-accent-light"
                                >
                                    #{{ index + 1 }}
                                </span>
                            </div>

                            <div class="flex items-center gap-3">
                                <span
                                    v-if="attempt.status_code"
                                    class="badge rounded-full bg-slate-100 text-slate-600 dark:bg-navy-600 dark:text-navy-100"
                                >
                                    HTTP {{ attempt.status_code }}
                                </span>

                                <span class="text-xs text-slate-400">
                                    {{ attempt.created_at ?? "—" }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                            <div>
                                <p
                                    class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500"
                                >
                                    <FileJson class="size-3.5" />
                                    Request payload
                                </p>

                                <details class="group">
                                    <summary
                                        class="cursor-pointer text-xs font-semibold text-primary dark:text-accent-light"
                                    >
                                        View request
                                    </summary>
                                    <pre
                                        class="mt-3 max-h-96 overflow-auto rounded-lg bg-slate-50 p-3 text-xs leading-relaxed text-slate-700 dark:bg-navy-900 dark:text-navy-100"
                                        >{{
                                            formatPayload(
                                                attempt.request_payload,
                                            )
                                        }}</pre
                                    >
                                </details>
                            </div>

                            <div>
                                <p
                                    class="mb-2 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-slate-500"
                                >
                                    <FileJson class="size-3.5" />
                                    Response payload
                                </p>

                                <details class="group">
                                    <summary
                                        class="cursor-pointer text-xs font-semibold text-primary dark:text-accent-light"
                                    >
                                        View response
                                    </summary>
                                    <pre
                                        class="mt-3 max-h-96 overflow-auto rounded-lg bg-slate-50 p-3 text-xs leading-relaxed text-slate-700 dark:bg-navy-900 dark:text-navy-100"
                                        >{{
                                            formatPayload(
                                                attempt.response_payload,
                                            )
                                        }}</pre
                                    >
                                </details>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-else
                class="rounded-lg border border-dashed border-slate-200 py-10 text-center dark:border-navy-600"
            >
                <Clock3 class="mx-auto mb-2 size-7 text-slate-400" />
                <p
                    class="text-sm font-medium text-slate-600 dark:text-navy-200"
                >
                    No payment attempts recorded.
                </p>
            </div>
        </div>

        <!-- Original payment payloads -->
        <div class="rounded-xl bg-white p-5 shadow-sm dark:bg-navy-800">
            <div class="mb-4">
                <h3 class="font-semibold text-slate-800 dark:text-white">
                    Original payment payloads
                </h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-navy-300">
                    Initial request and response stored against the payment
                    record.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                <div>
                    <details>
                        <summary
                            class="cursor-pointer text-sm font-semibold text-primary dark:text-accent-light"
                        >
                            View original request
                        </summary>
                        <pre
                            class="mt-3 max-h-96 overflow-auto rounded-lg bg-slate-50 p-3 text-xs leading-relaxed text-slate-700 dark:bg-navy-900 dark:text-navy-100"
                            >{{ formatPayload(payment.raw_request) }}</pre
                        >
                    </details>
                </div>

                <div>
                    <details>
                        <summary
                            class="cursor-pointer text-sm font-semibold text-primary dark:text-accent-light"
                        >
                            View original response
                        </summary>
                        <pre
                            class="mt-3 max-h-96 overflow-auto rounded-lg bg-slate-50 p-3 text-xs leading-relaxed text-slate-700 dark:bg-navy-900 dark:text-navy-100"
                            >{{ formatPayload(payment.raw_response) }}</pre
                        >
                    </details>
                </div>
            </div>
        </div>
    </div>
</template>

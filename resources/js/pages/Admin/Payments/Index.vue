<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import {
    admin_dashboard,
    admin_payments_index,
    admin_payments_show,
} from "@/routes";
import Pagination from "@/components/Pagination.vue";
import { CreditCard, History, HistoryIcon, Wallet } from "@lucide/vue";

interface PaymentRow {
    id: string;
    ulid: string;
    provider: string;
    amount: string;
    currency: string;
    status: string;
    provider_reference: string | null;
    checkout_request_id: string | null;
    attempts_count: number;
    paid_at: string | null;
    created_at: string | null;
    order: {
        ulid: string;
        order_number: string;
        customer_name: string;
        customer_email: string;
    } | null;
}

interface StatusOption {
    value: string;
    label: string;
}

interface Paginator<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    from: number | null;
    to: number | null;
    total: number;
}

const props = defineProps<{
    payments: Paginator<PaymentRow>;
    filters: {
        search: string;
        status: string;
        provider: string;
    };
    statuses: StatusOption[];
    providers: StatusOption[];
    stats: {
        total: number;
        pending: number;
        processing: number;
        succeeded: number;
        failed: number;
    };
}>();

const search = ref(props.filters.search ?? "");
const status = ref(props.filters.status ?? "");
const provider = ref(props.filters.provider ?? "");

watch([search, status, provider], () => {
    router.get(
        admin_payments_index.url(),
        {
            search: search.value || undefined,
            status: status.value || undefined,
            provider: provider.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
});

function badgeClass(value: string): string {
    switch (value) {
        case "succeeded":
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

function formatDate(value: string | null): string {
    return value || "—";
}
</script>

<template>
    <Head title="Payments" />

    <div class="p-4 sm:p-5 lg:p-6">
        <!-- Page heading -->
        <div
            class="mb-6 overflow-hidden rounded-xl bg-primary/10 px-6 py-5 dark:bg-primary/10"
        >
            <div class="relative flex items-center justify-between gap-6">
                <div>
                    <h4
                        class="mb-3 text-xl font-semibold text-dark dark:text-white"
                    >
                        Payments
                    </h4>

                    <ol class="flex items-center whitespace-nowrap text-sm">
                        <li>
                            <Link
                                :href="admin_dashboard.url()"
                                class="text-link opacity-80 dark:text-darklink"
                            >
                                Home
                            </Link>
                        </li>
                        <li class="mx-2.5 text-slate-400">/</li>
                        <li class="text-default dark:text-darklink">
                            Payments
                        </li>
                    </ol>
                </div>

                <div
                    class="hidden size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary lg:flex"
                >
                    <CreditCard class="size-6" />
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
            <input
                v-model="search"
                type="search"
                placeholder="Order #, customer, receipt, checkout ID…"
                class="form-input min-w-[240px] flex-1 rounded-lg border border-slate-300 bg-transparent px-3.5 py-2 text-sm dark:border-navy-450"
            />

            <select
                v-model="status"
                class="form-select rounded-lg border border-slate-300 bg-transparent px-3 py-2 text-sm dark:border-navy-450"
            >
                <option value="">All payment statuses</option>
                <option
                    v-for="item in statuses"
                    :key="item.value"
                    :value="item.value"
                >
                    {{ item.label }}
                </option>
            </select>

            <select
                v-model="provider"
                class="form-select rounded-lg border border-slate-300 bg-transparent px-3 py-2 text-sm dark:border-navy-450"
            >
                <option value="">All providers</option>
                <option
                    v-for="item in providers"
                    :key="item.value"
                    :value="item.value"
                >
                    {{ item.label }}
                </option>
            </select>
        </div>

        <!-- Payments table -->
        <!-- Payments Table Card -->
        <div
            class="overflow-hidden rounded-2xl bg-white shadow-sm dark:border-slate-700 dark:bg-navy-800"
        >
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-150 bg-primary/[0.025] text-2xs uppercase tracking-wider text-slate-500 dark:border-slate-700 dark:bg-primary/[0.04] dark:text-navy-300"
                        >
                            <th
                                class="whitespace-nowrap px-5 py-4 font-bold dark:border-slate-700"
                            >
                                Date
                            </th>
                            <th
                                class="whitespace-nowrap px-5 py-4 font-bold dark:border-slate-700"
                            >
                                Order #
                            </th>
                            <th
                                class="whitespace-nowrap px-5 py-4 font-bold dark:border-slate-700"
                            >
                                Customer
                            </th>
                            <th
                                class="whitespace-nowrap px-5 py-4 font-bold dark:border-slate-700"
                            >
                                Provider
                            </th>
                            <th
                                class="whitespace-nowrap px-5 py-4 font-bold dark:border-slate-700"
                            >
                                Amount
                            </th>
                            <th
                                class="whitespace-nowrap px-5 py-4 font-bold dark:border-slate-700"
                            >
                                Status
                            </th>
                            <th
                                class="whitespace-nowrap px-5 py-4 font-bold dark:border-slate-700"
                            >
                                Attempts
                            </th>
                            <th
                                class="whitespace-nowrap px-5 py-4 text-right font-bold dark:border-slate-700"
                            >
                                Action
                            </th>
                        </tr>
                    </thead>

                    <tbody
                        class="divide-y divide-slate-150 dark:divide-slate-150/15"
                    >
                        <tr
                            v-for="payment in payments.data"
                            :key="payment.ulid"
                            class="transition-colors hover:bg-primary/[0.025] dark:hover:bg-primary/[0.05]"
                        >
                            <td
                                class="whitespace-nowrap px-5 py-3.5 align-middle text-slate-600 dark:border-slate-700 dark:text-navy-200"
                            >
                                <span
                                    class="badge space-x-1 rounded-full bg-primary/10 text-primary dark:bg-accent-light/15 dark:text-accent-light"
                                >
                                    <HistoryIcon class="size-3" />
                                </span>
                                {{ formatDate(payment.created_at) }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-3 text-xs font-bold text-slate-700 dark:border-slate-700 dark:text-navy-100"
                            >
                                {{ payment.order?.order_number ?? "—" }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-3 dark:border-slate-700"
                            >
                                <p
                                    class="font-semibold text-slate-700 dark:text-navy-100"
                                >
                                    {{ payment.order?.customer_name ?? "—" }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-400">
                                    {{ payment.order?.customer_email ?? "" }}
                                </p>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-3 dark:border-slate-700"
                            >
                                <span
                                    class="badge rounded-full bg-primary/10 text-primary dark:bg-accent-light/15 dark:text-accent-light"
                                >
                                    {{ payment.provider.toUpperCase() }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-3 font-semibold text-slate-700 dark:border-slate-700 dark:text-navy-100"
                            >
                                {{ payment.currency }} {{ payment.amount }}
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-3 dark:border-slate-700"
                            >
                                <span
                                    :class="badgeClass(payment.status)"
                                    class="capitalize"
                                >
                                    {{ payment.status }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-3 text-slate-600 dark:border-slate-700 dark:text-navy-200"
                            >
                                <span class="inline-flex items-center gap-1.5">
                                    <History class="size-3.5" />
                                    {{ payment.attempts_count }}
                                </span>
                            </td>

                            <td
                                class="whitespace-nowrap px-5 py-3 text-right dark:border-slate-700"
                            >
                                <Link
                                    :href="
                                        admin_payments_show.url(payment.ulid)
                                    "
                                    class="inline-flex items-center justify-center rounded-lg border border-primary/20 bg-primary/[0.06] px-3 py-2 text-xs font-semibold text-primary transition-colors hover:bg-primary/15 focus:bg-primary/15 active:bg-primary/20 dark:border-accent-light/20 dark:bg-accent-light/[0.06] dark:text-accent-light dark:hover:bg-accent-light/15"
                                >
                                    View
                                </Link>
                            </td>
                        </tr>

                        <tr v-if="payments.data.length === 0">
                            <td
                                colspan="8"
                                class="px-5 py-10 text-center text-sm text-slate-400 dark:border-slate-700 dark:text-navy-300"
                            >
                                <Wallet
                                    class="mx-auto mb-2 size-7 opacity-50"
                                />
                                No payments found.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Unified Pagination Component -->
            <Pagination :paginator="payments" />
        </div>
    </div>
</template>

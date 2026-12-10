<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import StorefrontLayout from "@/layouts/StorefrontLayout.vue";

interface Order {
    id: string;
    ulid: string;
    order_number: string;
    created_at: string;
    grand_total: number | string;
    payment_status: string;
    fulfilment_status: string;
    items_count: number;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedOrders {
    data: Order[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
}

defineProps<{
    orders: PaginatedOrders;
}>();

const formatCurrency = (amount: number | string) =>
    new Intl.NumberFormat("en-KE", {
        style: "currency",
        currency: "KES",
        maximumFractionDigits: 2,
    }).format(Number(amount ?? 0));

const formatDate = (date: string) =>
    new Intl.DateTimeFormat("en-KE", {
        dateStyle: "medium",
        timeStyle: "short",
    }).format(new Date(date));

const statusClass = (status: string) => {
    const value = status.toLowerCase();

    if (["paid", "delivered", "succeeded"].includes(value)) {
        return "bg-emerald-50 text-emerald-700 ring-emerald-600/20";
    }

    if (["pending", "processing"].includes(value)) {
        return "bg-amber-50 text-amber-700 ring-amber-600/20";
    }

    if (["cancelled", "failed", "refunded"].includes(value)) {
        return "bg-rose-50 text-rose-700 ring-rose-600/20";
    }

    return "bg-slate-100 text-slate-700 ring-slate-500/20";
};

const formatStatus = (status: string) =>
    status
        .replaceAll("_", " ")
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
</script>

<template>
    <Head title="My Orders" />

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    My Orders
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    View and track your purchases.
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm text-slate-600"
            >
                {{ orders.total }} {{ orders.total === 1 ? "order" : "orders" }}
            </div>
        </div>

        <div
            v-if="orders.data.length"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
        >
            <div class="divide-y divide-slate-100">
                <div
                    v-for="order in orders.data"
                    :key="order.id"
                    class="space-y-4 p-5 transition hover:bg-slate-50/70 sm:p-6"
                >
                    <div
                        class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div>
                            <p
                                class="text-xs font-medium uppercase tracking-wider text-slate-400"
                            >
                                Order number
                            </p>

                            <h2 class="mt-1 font-semibold text-slate-900">
                                {{ order.order_number }}
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Placed {{ formatDate(order.created_at) }}
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <span
                                class="inline-flex rounded-full px-3 py-1 text-xs font-medium ring-1 ring-inset"
                                :class="statusClass(order.payment_status)"
                            >
                                Payment:
                                {{ formatStatus(order.payment_status) }}
                            </span>

                            <span
                                class="inline-flex rounded-full px-3 py-1 text-xs font-medium ring-1 ring-inset"
                                :class="statusClass(order.fulfilment_status)"
                            >
                                {{ formatStatus(order.fulfilment_status) }}
                            </span>
                        </div>
                    </div>

                    <div
                        class="flex flex-col gap-4 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                            <div>
                                <p class="text-xs text-slate-400">Items</p>
                                <p class="mt-1 font-medium text-slate-700">
                                    {{ order.items_count }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-slate-400">
                                    Order total
                                </p>
                                <p class="mt-1 font-semibold text-slate-900">
                                    {{ formatCurrency(order.grand_total) }}
                                </p>
                            </div>
                        </div>

                        <Link
                            :href="`/customer/orders/${order.ulid}`"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                        >
                            View order
                            <span aria-hidden="true">→</span>
                        </Link>
                    </div>
                </div>
            </div>

            <div
                v-if="orders.last_page > 1"
                class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/70 px-5 py-4"
            >
                <p class="text-sm text-slate-500">
                    Page {{ orders.current_page }} of {{ orders.last_page }}
                </p>

                <div class="flex flex-wrap gap-1">
                    <template
                        v-for="(link, index) in orders.links"
                        :key="index"
                    >
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="rounded-lg px-3 py-2 text-sm transition"
                            :class="
                                link.active
                                    ? 'bg-indigo-600 font-semibold text-white'
                                    : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-100'
                            "
                            v-html="link.label"
                        />

                        <span
                            v-else
                            class="rounded-lg px-3 py-2 text-sm text-slate-300"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </div>

        <div
            v-else
            class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center"
        >
            <div
                class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-indigo-50 text-2xl text-indigo-600"
            >
                <span aria-hidden="true">▤</span>
            </div>

            <h2 class="mt-5 text-lg font-semibold text-slate-900">
                No orders yet
            </h2>

            <p class="mx-auto mt-2 max-w-sm text-sm text-slate-500">
                Your purchases will appear here once you place your first order.
            </p>

            <Link
                href="/"
                class="mt-6 inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700"
            >
                Start shopping
            </Link>
        </div>
    </div>
</template>

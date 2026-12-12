<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import StorefrontLayout from "@/layouts/StorefrontLayout.vue";
import ReviewForm from "@/components/reviews/ReviewForm.vue";

interface Review {
    id: string;
    rating: number;
    status: string;
    title: string | null;
    comment: string | null;
}

interface OrderItem {
    id: string;
    product_name: string;
    sku: string | null;
    attributes: Record<string, unknown> | null;
    unit_price: number | string;
    quantity: number;
    line_total: number | string;
    variation_id: string | null;
    can_review: boolean;
    product_review: Review | null;
}

interface Payment {
    provider: string;
    amount: number | string;
    status: string;
    provider_reference: string | null;
    paid_at: string | null;
}

interface ShippingAddress {
    courier?: string;
    region?: string;
    center?: string;
    street?: string;
    direction_tip?: string | null;
    label?: string;
    instructions?: string | null;
}

interface Order {
    id: string;
    ulid: string;
    order_number: string;
    created_at: string;
    subtotal: number | string;
    shipping_fee: number | string;
    discount_total: number | string;
    coupon_code: string | null;
    grand_total: number | string;
    payment_status: string;
    fulfilment_status: string;
    shipping_address: ShippingAddress | null;
    paid_at: string | null;
    can_review: boolean;
    order_review: Review | null;
    items: OrderItem[];
    payments: Payment[];
}

const props = defineProps<{
    order: Order;
}>();

const formatCurrency = (amount: number | string) =>
    new Intl.NumberFormat("en-KE", {
        style: "currency",
        currency: "KES",
        maximumFractionDigits: 2,
    }).format(Number(amount ?? 0));

const formatDate = (date: string | null) => {
    if (!date) return "—";

    return new Intl.DateTimeFormat("en-KE", {
        dateStyle: "medium",
        timeStyle: "short",
    }).format(new Date(date));
};

const formatStatus = (status: string) =>
    status
        .replaceAll("_", " ")
        .replace(/\b\w/g, (letter) => letter.toUpperCase());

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

const reviewStatusClass = (status: string) => {
    if (status === "approved") {
        return "badge space-x-2.5 rounded-full bg-success/10 text-success dark:bg-success/15";
    }

    if (status === "rejected") {
        return "badge space-x-2.5 rounded-full bg-error/10 text-error dark:bg-error/15";
    }

    return "badge space-x-2.5 rounded-full bg-warning/10 text-warning dark:bg-warning/15";
};

const receiptUrl = `/customer/orders/print/receipt/${props.order.ulid}`;

const productReviewUrl = (item: OrderItem) =>
    `/customer/orders/${props.order.ulid}/items/${item.id}/review`;

const orderReviewUrl = `/customer/orders/${props.order.ulid}/order-review`;
</script>

<template>
    <Head :title="`Order ${order.order_number}`" />

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            <!-- Top Navigation Bar -->
            <div class="flex items-center justify-between">
                <Link
                    href="/customer/orders"
                    class="btn bg-primary font-medium text-white hover:bg-primary-focus focus:bg-primary-focus active:bg-primary-focus/90 dark:bg-accent dark:hover:bg-accent-focus dark:focus:bg-accent-focus dark:active:bg-accent/90"
                >
                    <span
                        aria-hidden="true"
                        class="transition-transform duration-200 group-hover:-translate-x-1"
                        >←</span
                    >
                    Back to my orders
                </Link>

                <a
                    v-if="
                        ['dispatched', 'delivered'].includes(
                            order.fulfilment_status,
                        )
                    "
                    :href="receiptUrl"
                    class="inline-flex items-center justify-center gap-2 rounded-full bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm shadow-indigo-500/20 transition-all duration-200 hover:bg-indigo-500 hover:shadow-md dark:bg-indigo-500 dark:hover:bg-indigo-400"
                >
                    <span aria-hidden="true" class="text-sm leading-none"
                        >↓</span
                    >
                    Download receipt
                </a>
            </div>

            <!-- Hero Order Banner -->
            <div class="overflow-hidden rounded-3xl card">
                <div
                    class="border-b border-slate-100 bg-gradient-to-r from-slate-900 via-slate-800 to-indigo-950 px-6 py-7 text-white sm:px-8 sm:py-9"
                >
                    <div
                        class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
                    >
                        <div>
                            <p
                                class="text-[11px] font-semibold uppercase tracking-[0.2em] text-indigo-300"
                            >
                                Order Reference
                            </p>
                            <h1
                                class="mt-1.5 font-mono text-2xl font-bold tracking-tight text-white sm:text-4xl"
                            >
                                {{ order.order_number }}
                            </h1>
                        </div>

                        <div class="sm:text-right">
                            <p
                                class="text-[11px] font-semibold uppercase tracking-wider text-slate-400"
                            >
                                Order Date
                            </p>
                            <p class="mt-1 text-sm font-medium text-slate-200">
                                Placed {{ formatDate(order.created_at) }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Status Cards Grid -->
                <div
                    class="grid divide-y divide-slate-200 sm:grid-cols-2 sm:divide-x sm:divide-y-0"
                >
                    <div class="p-6 sm:px-8">
                        <div class="flex items-center justify-between">
                            <p
                                class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500"
                            >
                                Payment status
                            </p>
                            <span
                                class="inline-flex rounded-full px-3.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                :class="statusClass(order.payment_status)"
                            >
                                {{ formatStatus(order.payment_status) }}
                            </span>
                        </div>

                        <p
                            v-if="order.paid_at"
                            class="mt-3 text-xs font-medium text-slate-500 dark:text-slate-400"
                        >
                            Paid on {{ formatDate(order.paid_at) }}
                        </p>
                    </div>

                    <div class="p-6 sm:px-8">
                        <div class="flex items-center justify-between">
                            <p
                                class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500"
                            >
                                Fulfilment status
                            </p>
                            <span
                                class="inline-flex rounded-full px-3.5 py-1 text-xs font-semibold ring-1 ring-inset"
                                :class="statusClass(order.fulfilment_status)"
                            >
                                {{ formatStatus(order.fulfilment_status) }}
                            </span>
                        </div>

                        <p
                            class="mt-3 text-xs text-slate-500 dark:text-slate-400"
                        >
                            Track the progress of your order here.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Main Two-Column Workspace -->
            <div class="grid items-start gap-8 lg:grid-cols-12">
                <!-- Primary Column (8 cols) -->
                <div class="space-y-8 lg:col-span-8">
                    <!-- Order items -->
                    <section class="overflow-hidden rounded-3xl card">
                        <div
                            class="flex items-center justify-between border-b border-slate-200 px-6 py-5 dark:border-navy-400 sm:px-8"
                        >
                            <div>
                                <h2
                                    class="text-lg font-bold tracking-tight text-slate-900 dark:text-white"
                                >
                                    Order items
                                </h2>
                                <p
                                    class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                >
                                    {{ order.items.length }}
                                    {{
                                        order.items.length === 1
                                            ? "item"
                                            : "items"
                                    }}
                                    in this shipment
                                </p>
                            </div>
                        </div>

                        <div
                            class="is-scrollbar-hidden min-w-full overflow-x-auto"
                        >
                            <table class="w-full text-left">
                                <thead>
                                    <tr
                                        class="border-y border-transparent border-b-slate-200 dark:border-b-navy-500"
                                    >
                                        <th
                                            class="whitespace-nowrap px-3 py-3 font-semibold uppercase text-slate-800 dark:text-navy-100 lg:px-5"
                                        >
                                            #
                                        </th>

                                        <th
                                            class="whitespace-nowrap px-3 py-3 font-semibold uppercase text-slate-800 dark:text-navy-100 lg:px-5"
                                        >
                                            Product
                                        </th>

                                        <th
                                            class="whitespace-nowrap px-3 py-3 font-semibold uppercase text-slate-800 dark:text-navy-100 lg:px-5"
                                        >
                                            Variation
                                        </th>

                                        <th
                                            class="whitespace-nowrap px-3 py-3 font-semibold uppercase text-slate-800 dark:text-navy-100 lg:px-5"
                                        >
                                            Unit Price
                                        </th>

                                        <th
                                            class="whitespace-nowrap px-3 py-3 font-semibold uppercase text-slate-800 dark:text-navy-100 lg:px-5"
                                        >
                                            Quantity
                                        </th>

                                        <th
                                            class="whitespace-nowrap px-3 py-3 text-right font-semibold uppercase text-slate-800 dark:text-navy-100 lg:px-5"
                                        >
                                            Subtotal
                                        </th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <template
                                        v-for="(item, index) in order.items"
                                        :key="item.id"
                                    >
                                        <!-- Order item -->
                                        <tr
                                            class="border-y border-transparent border-b-slate-200 dark:border-b-navy-500"
                                        >
                                            <td
                                                class="whitespace-nowrap px-4 py-4 text-sm text-slate-500 dark:text-slate-400 sm:px-5"
                                            >
                                                {{ index + 1 }}
                                            </td>

                                            <td
                                                class="min-w-[200px] px-4 py-4 sm:px-5"
                                            >
                                                <div
                                                    class="line-clamp-3 max-w-[240px] text-sm font-semibold leading-5 text-slate-800 dark:text-navy-100"
                                                >
                                                    {{ item.product_name }}
                                                </div>

                                                <p
                                                    v-if="item.sku"
                                                    class="mt-1 font-mono text-xs text-slate-400 dark:text-slate-500"
                                                >
                                                    SKU: {{ item.sku }}
                                                </p>
                                            </td>

                                            <td
                                                class="min-w-[180px] px-4 py-4 sm:px-5"
                                            >
                                                <div
                                                    v-if="
                                                        item.attributes?.length
                                                    "
                                                    class="flex flex-wrap gap-2"
                                                >
                                                    <span
                                                        v-for="(
                                                            attribute,
                                                            attributeIndex
                                                        ) in item.attributes"
                                                        :key="attributeIndex"
                                                        class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-xs font-medium text-primary dark:bg-accent-light/15 dark:text-accent-light"
                                                    >
                                                        <span
                                                            >{{
                                                                attribute?.name
                                                            }}:</span
                                                        >
                                                        <span>{{
                                                            attribute?.value
                                                        }}</span>
                                                    </span>
                                                </div>

                                                <span
                                                    v-else
                                                    class="text-xs text-slate-400 dark:text-slate-500"
                                                >
                                                    —
                                                </span>
                                            </td>

                                            <td
                                                class="whitespace-nowrap px-4 py-4 text-sm text-slate-700 dark:text-slate-200 sm:px-5"
                                            >
                                                {{
                                                    formatCurrency(
                                                        item.unit_price,
                                                    )
                                                }}
                                            </td>

                                            <td
                                                class="whitespace-nowrap px-4 py-4 text-sm text-slate-700 dark:text-slate-200 sm:px-5"
                                            >
                                                {{ item.quantity }}
                                            </td>

                                            <td
                                                class="whitespace-nowrap px-4 py-4 text-right text-sm font-semibold text-slate-800 dark:text-navy-100 sm:px-5"
                                            >
                                                {{
                                                    formatCurrency(
                                                        Number(
                                                            item.unit_price,
                                                        ) *
                                                            Number(
                                                                item.quantity,
                                                            ),
                                                    )
                                                }}
                                            </td>
                                        </tr>

                                        <!-- Product review -->
                                        <tr
                                            class="border-y border-transparent border-b-slate-200 bg-slate-50/50 dark:border-b-navy-500 dark:bg-navy-800/20"
                                        >
                                            <td
                                                colspan="6"
                                                class="px-4 py-4 sm:px-5"
                                            >
                                                <ReviewForm
                                                    v-if="
                                                        order.can_review &&
                                                        item.can_review
                                                    "
                                                    :action="
                                                        productReviewUrl(item)
                                                    "
                                                    :heading="`Review ${item.product_name}`"
                                                    description="Share your feedback about this product."
                                                    submit-label="Submit product review"
                                                />

                                                <div
                                                    v-else-if="
                                                        item.product_review
                                                    "
                                                    class="flex flex-col justify-between gap-3 rounded-lg bg-warning/10 px-4 py-4 sm:flex-row sm:items-center dark:bg-accent-light/15"
                                                >
                                                    <div>
                                                        <p
                                                            class="text-sm font-semibold text-slate-800 dark:text-slate-200"
                                                        >
                                                            Product review
                                                            submitted
                                                        </p>

                                                        <p
                                                            class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                                                        >
                                                            Thank you for
                                                            sharing your
                                                            feedback.
                                                        </p>
                                                    </div>

                                                    <span
                                                        class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold"
                                                        :class="
                                                            reviewStatusClass(
                                                                item
                                                                    .product_review
                                                                    .status,
                                                            )
                                                        "
                                                    >
                                                        {{
                                                            formatStatus(
                                                                item
                                                                    .product_review
                                                                    .status,
                                                            )
                                                        }}
                                                    </span>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <!-- Payment history -->
                    <section class="overflow-hidden rounded-3xl card">
                        <div
                            class="border-b border-slate-200 px-6 py-5 dark:border-navy-400 sm:px-8"
                        >
                            <h2
                                class="text-lg font-bold tracking-tight text-slate-900 dark:text-white"
                            >
                                Payment history
                            </h2>
                        </div>

                        <div class="p-6 sm:px-8">
                            <div
                                v-if="order.payments.length"
                                class="divide-y divide-slate-200 dark:divide-navy-400"
                            >
                                <div
                                    v-for="(payment, index) in order.payments"
                                    :key="index"
                                    class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div>
                                        <p
                                            class="font-semibold text-slate-900 dark:text-white"
                                        >
                                            {{ formatStatus(payment.provider) }}
                                        </p>

                                        <p
                                            v-if="payment.provider_reference"
                                            class="mt-1 font-mono text-xs text-slate-500 dark:text-slate-400"
                                        >
                                            Reference:
                                            {{ payment.provider_reference }}
                                        </p>

                                        <p
                                            v-if="payment.paid_at"
                                            class="mt-1 text-xs text-slate-400 dark:text-slate-500"
                                        >
                                            {{ formatDate(payment.paid_at) }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-3.5">
                                        <span
                                            class="rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                                            :class="statusClass(payment.status)"
                                        >
                                            {{ formatStatus(payment.status) }}
                                        </span>

                                        <span
                                            class="text-base font-bold tabular-nums text-slate-900 dark:text-white"
                                        >
                                            {{ formatCurrency(payment.amount) }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <p
                                v-else
                                class="rounded-2xl border border-dashed border-slate-200 py-8 text-center text-sm text-slate-500 dark:border-slate-800 dark:text-slate-400"
                            >
                                No payment records available.
                            </p>
                        </div>
                    </section>

                    <!-- Overall order review -->
                    <section class="rounded-3xl card p-6 sm:p-8">
                        <div v-if="order.can_review && !order.order_review">
                            <ReviewForm
                                :action="orderReviewUrl"
                                heading="Review your order"
                                description="How was your overall shopping and delivery experience?"
                                submit-label="Submit order review"
                            />
                        </div>

                        <div v-else-if="order.order_review">
                            <div
                                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div>
                                    <h2
                                        class="text-lg font-bold tracking-tight text-slate-900 dark:text-white"
                                    >
                                        Order review submitted
                                    </h2>
                                    <p
                                        class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                                    >
                                        Thank you for sharing your overall
                                        experience.
                                    </p>
                                </div>

                                <span
                                    class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold"
                                    :class="
                                        reviewStatusClass(
                                            order.order_review.status,
                                        )
                                    "
                                >
                                    {{
                                        formatStatus(order.order_review.status)
                                    }}
                                </span>
                            </div>

                            <div class="card p-5">
                                <div
                                    class="flex items-center gap-1 text-amber-500"
                                >
                                    <span
                                        v-for="star in 5"
                                        :key="star"
                                        class="text-lg"
                                    >
                                        {{
                                            star <= order.order_review.rating
                                                ? "★"
                                                : "☆"
                                        }}
                                    </span>
                                </div>

                                <p
                                    v-if="order.order_review.title"
                                    class="mt-2 font-semibold text-slate-900 dark:text-white"
                                >
                                    {{ order.order_review.title }}
                                </p>

                                <p
                                    v-if="order.order_review.comment"
                                    class="mt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300"
                                >
                                    {{ order.order_review.comment }}
                                </p>
                            </div>
                        </div>

                        <div v-else>
                            <h2
                                class="text-base font-bold text-slate-900 dark:text-white"
                            >
                                Review your order
                            </h2>
                            <p
                                class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                            >
                                You can submit an order review once your order
                                has been paid and delivered.
                            </p>
                        </div>
                    </section>
                </div>

                <!-- Secondary Sidebar (4 cols) -->
                <div class="space-y-8 lg:col-span-4">
                    <!-- Order summary -->
                    <section class="overflow-hidden rounded-3xl card">
                        <div
                            class="border-b border-slate-200 px-6 py-5 dark:border-navy-400"
                        >
                            <h2
                                class="text-base font-bold tracking-tight text-slate-900 dark:text-white"
                            >
                                Order summary
                            </h2>
                        </div>

                        <div class="p-6">
                            <div class="space-y-3.5 text-sm">
                                <div
                                    class="flex justify-between gap-4 text-slate-600 dark:text-slate-400"
                                >
                                    <span>Subtotal</span>
                                    <span
                                        class="font-medium tabular-nums text-slate-900 dark:text-slate-200"
                                        >{{
                                            formatCurrency(order.subtotal)
                                        }}</span
                                    >
                                </div>

                                <div
                                    class="flex justify-between gap-4 text-slate-600 dark:text-slate-400"
                                >
                                    <span>Shipping fee</span>
                                    <span
                                        class="font-medium tabular-nums text-slate-900 dark:text-slate-200"
                                        >{{
                                            formatCurrency(order.shipping_fee)
                                        }}</span
                                    >
                                </div>

                                <div
                                    v-if="Number(order.discount_total) > 0"
                                    class="flex justify-between gap-4 rounded-xl bg-emerald-50/90 px-3 py-2 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"
                                >
                                    <span class="font-medium">
                                        Discount
                                        <span
                                            v-if="order.coupon_code"
                                            class="font-mono text-xs"
                                        >
                                            ({{ order.coupon_code }})
                                        </span>
                                    </span>
                                    <span class="font-semibold tabular-nums"
                                        >-{{
                                            formatCurrency(order.discount_total)
                                        }}</span
                                    >
                                </div>

                                <div
                                    class="border-t border-slate-200 pt-4 dark:border-navy-400"
                                >
                                    <div
                                        class="flex items-baseline justify-between gap-4 rounded-2xl bg-slate-50 p-4 dark:bg-slate-800/60"
                                    >
                                        <span
                                            class="text-sm font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300"
                                            >Total</span
                                        >
                                        <span
                                            class="text-xl font-extrabold tabular-nums text-slate-900 dark:text-white"
                                            >{{
                                                formatCurrency(
                                                    order.grand_total,
                                                )
                                            }}</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Delivery details -->
                    <section class="overflow-hidden rounded-3xl card">
                        <div
                            class="border-b border-slate-200 px-6 py-5 dark:border-navy-400"
                        >
                            <h2
                                class="text-base font-bold tracking-tight text-slate-900 dark:text-white"
                            >
                                Delivery details
                            </h2>
                        </div>

                        <div class="p-6">
                            <div
                                v-if="order.shipping_address"
                                class="space-y-4 text-sm"
                            >
                                <div
                                    v-if="order.shipping_address.courier"
                                    class="card p-3"
                                >
                                    <p
                                        class="text-[11px] font-semibold uppercase tracking-wider text-slate-400"
                                    >
                                        Courier
                                    </p>
                                    <p
                                        class="mt-1 font-bold text-slate-900 dark:text-white"
                                    >
                                        {{ order.shipping_address.courier }}
                                    </p>
                                </div>

                                <div v-if="order.shipping_address.region">
                                    <p
                                        class="text-xs font-medium text-slate-400"
                                    >
                                        Region
                                    </p>
                                    <p
                                        class="mt-1 font-semibold text-slate-800 dark:text-slate-200"
                                    >
                                        {{ order.shipping_address.region }}
                                    </p>
                                </div>

                                <div v-if="order.shipping_address.center">
                                    <p
                                        class="text-xs font-medium text-slate-400"
                                    >
                                        Pickup centre
                                    </p>
                                    <p
                                        class="mt-1 font-semibold text-slate-800 dark:text-slate-200"
                                    >
                                        {{ order.shipping_address.center }}
                                    </p>
                                </div>

                                <div v-if="order.shipping_address.street">
                                    <p
                                        class="text-xs font-medium text-slate-400"
                                    >
                                        Location
                                    </p>
                                    <p
                                        class="mt-1 font-semibold text-slate-800 dark:text-slate-200"
                                    >
                                        {{ order.shipping_address.street }}
                                    </p>
                                </div>

                                <div
                                    v-if="order.shipping_address.direction_tip"
                                    class="border-t border-slate-200 pt-3 dark:border-navy-400"
                                >
                                    <p
                                        class="text-xs font-medium text-slate-400"
                                    >
                                        Directions
                                    </p>
                                    <p
                                        class="mt-1 leading-relaxed text-slate-700 dark:text-slate-300"
                                    >
                                        {{
                                            order.shipping_address.direction_tip
                                        }}
                                    </p>
                                </div>

                                <div
                                    v-if="order.shipping_address.instructions"
                                    class="border-t border-slate-200 pt-3 dark:border-navy-400"
                                >
                                    <p
                                        class="text-xs font-medium text-slate-400"
                                    >
                                        Additional instructions
                                    </p>
                                    <p
                                        class="mt-1 italic leading-relaxed text-slate-700 dark:text-slate-300"
                                    >
                                        "{{
                                            order.shipping_address.instructions
                                        }}"
                                    </p>
                                </div>
                            </div>

                            <p
                                v-else
                                class="text-sm text-slate-500 dark:text-slate-400"
                            >
                                No shipping information available.
                            </p>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</template>

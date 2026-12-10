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
        return "bg-emerald-50 text-emerald-700";
    }

    if (status === "rejected") {
        return "bg-rose-50 text-rose-700";
    }

    return "bg-amber-50 text-amber-700";
};

const receiptUrl = `/customer/orders/print/receipt/${props.order.ulid}`;

const productReviewUrl = (item: OrderItem) =>
    `/customer/orders/${props.order.ulid}/items/${item.id}/review`;

const orderReviewUrl = `/customer/orders/${props.order.ulid}/order-review`;
</script>

<template>
    <Head :title="`Order ${order.order_number}`" />

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <!-- Page heading -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <Link
                    href="/customer/orders"
                    class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-indigo-600"
                >
                    <span aria-hidden="true">←</span>
                    Back to my orders
                </Link>

                <h1
                    class="mt-3 text-2xl font-bold tracking-tight text-slate-900"
                >
                    Order {{ order.order_number }}
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Placed {{ formatDate(order.created_at) }}
                </p>
            </div>

            <a
                v-if="
                    ['dispatched', 'delivered'].includes(
                        order.fulfilment_status,
                    )
                "
                :href="receiptUrl"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
            >
                <span aria-hidden="true">↓</span>
                Download receipt
            </a>
        </div>

        <!-- Order statuses -->
        <div class="grid gap-4 sm:grid-cols-2">
            <div
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
            >
                <p class="text-sm text-slate-500">Payment status</p>

                <span
                    class="mt-3 inline-flex rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                    :class="statusClass(order.payment_status)"
                >
                    {{ formatStatus(order.payment_status) }}
                </span>

                <p v-if="order.paid_at" class="mt-3 text-xs text-slate-500">
                    Paid on {{ formatDate(order.paid_at) }}
                </p>
            </div>

            <div
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
            >
                <p class="text-sm text-slate-500">Fulfilment status</p>

                <span
                    class="mt-3 inline-flex rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset"
                    :class="statusClass(order.fulfilment_status)"
                >
                    {{ formatStatus(order.fulfilment_status) }}
                </span>

                <p class="mt-3 text-xs text-slate-500">
                    Track the progress of your order here.
                </p>
            </div>
        </div>

        <!-- Order items -->
        <section
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
        >
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="font-semibold text-slate-900">Order items</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ order.items.length }}
                    {{ order.items.length === 1 ? "item" : "items" }}
                </p>
            </div>

            <div class="divide-y divide-slate-100">
                <div
                    v-for="item in order.items"
                    :key="item.id"
                    class="space-y-4 p-5 sm:p-6"
                >
                    <div
                        class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div class="min-w-0">
                            <h3 class="font-semibold text-slate-900">
                                {{ item.product_name }}
                            </h3>

                            <p
                                v-if="item.sku"
                                class="mt-1 text-xs text-slate-500"
                            >
                                SKU: {{ item.sku }}
                            </p>

                            <div
                                v-if="
                                    item.attributes &&
                                    Object.keys(item.attributes).length
                                "
                                class="mt-2 flex flex-wrap gap-2"
                            >
                                <span
                                    v-for="(value, key) in item.attributes"
                                    :key="key"
                                    class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs text-slate-600"
                                >
                                    {{ key }}: {{ value }}
                                </span>
                            </div>

                            <p class="mt-2 text-sm text-slate-500">
                                {{ formatCurrency(item.unit_price) }}
                                × {{ item.quantity }}
                            </p>
                        </div>

                        <p class="font-semibold text-slate-900">
                            {{ formatCurrency(item.line_total) }}
                        </p>
                    </div>

                    <!-- Product review -->
                    <div class="border-t border-slate-100 pt-4">
                        <ReviewForm
                            v-if="order.can_review && item.can_review"
                            :action="productReviewUrl(item)"
                            :heading="`Review ${item.product_name}`"
                            description="Share your feedback about this product."
                            submit-label="Submit product review"
                        />

                        <div
                            v-else-if="item.product_review"
                            class="flex flex-col gap-2 rounded-xl bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <p class="text-sm font-semibold text-slate-800">
                                    Product review submitted
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Thank you for sharing your feedback.
                                </p>
                            </div>

                            <span
                                class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold"
                                :class="
                                    reviewStatusClass(
                                        item.product_review.status,
                                    )
                                "
                            >
                                {{ formatStatus(item.product_review.status) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Order totals and shipping -->
        <div class="grid gap-6 lg:grid-cols-2">
            <section
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
            >
                <h2 class="font-semibold text-slate-900">Delivery details</h2>

                <div
                    v-if="order.shipping_address"
                    class="mt-4 space-y-3 text-sm"
                >
                    <div v-if="order.shipping_address.courier">
                        <p class="text-xs text-slate-400">Courier</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ order.shipping_address.courier }}
                        </p>
                    </div>

                    <div v-if="order.shipping_address.region">
                        <p class="text-xs text-slate-400">Region</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ order.shipping_address.region }}
                        </p>
                    </div>

                    <div v-if="order.shipping_address.center">
                        <p class="text-xs text-slate-400">Pickup centre</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ order.shipping_address.center }}
                        </p>
                    </div>

                    <div v-if="order.shipping_address.street">
                        <p class="text-xs text-slate-400">Location</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ order.shipping_address.street }}
                        </p>
                    </div>

                    <div v-if="order.shipping_address.direction_tip">
                        <p class="text-xs text-slate-400">Directions</p>
                        <p class="mt-1 text-slate-700">
                            {{ order.shipping_address.direction_tip }}
                        </p>
                    </div>

                    <div v-if="order.shipping_address.instructions">
                        <p class="text-xs text-slate-400">
                            Additional instructions
                        </p>
                        <p class="mt-1 text-slate-700">
                            {{ order.shipping_address.instructions }}
                        </p>
                    </div>
                </div>

                <p v-else class="mt-4 text-sm text-slate-500">
                    No shipping information available.
                </p>
            </section>

            <section
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
            >
                <h2 class="font-semibold text-slate-900">Order summary</h2>

                <div class="mt-5 space-y-3 text-sm">
                    <div class="flex justify-between gap-4 text-slate-600">
                        <span>Subtotal</span>
                        <span>{{ formatCurrency(order.subtotal) }}</span>
                    </div>

                    <div class="flex justify-between gap-4 text-slate-600">
                        <span>Shipping fee</span>
                        <span>{{ formatCurrency(order.shipping_fee) }}</span>
                    </div>

                    <div
                        v-if="Number(order.discount_total) > 0"
                        class="flex justify-between gap-4 text-emerald-700"
                    >
                        <span>
                            Discount
                            <span v-if="order.coupon_code">
                                ({{ order.coupon_code }})
                            </span>
                        </span>
                        <span>-{{ formatCurrency(order.discount_total) }}</span>
                    </div>

                    <div class="border-t border-slate-100 pt-4">
                        <div
                            class="flex justify-between gap-4 text-base font-bold text-slate-900"
                        >
                            <span>Total</span>
                            <span>{{ formatCurrency(order.grand_total) }}</span>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Payment history -->
        <section
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
        >
            <h2 class="font-semibold text-slate-900">Payment history</h2>

            <div
                v-if="order.payments.length"
                class="mt-4 divide-y divide-slate-100"
            >
                <div
                    v-for="(payment, index) in order.payments"
                    :key="index"
                    class="flex flex-col gap-2 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <p class="font-medium text-slate-800">
                            {{ formatStatus(payment.provider) }}
                        </p>

                        <p
                            v-if="payment.provider_reference"
                            class="mt-1 text-xs text-slate-500"
                        >
                            Reference: {{ payment.provider_reference }}
                        </p>

                        <p
                            v-if="payment.paid_at"
                            class="mt-1 text-xs text-slate-500"
                        >
                            {{ formatDate(payment.paid_at) }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <span
                            class="rounded-full px-3 py-1 text-xs font-semibold"
                            :class="statusClass(payment.status)"
                        >
                            {{ formatStatus(payment.status) }}
                        </span>

                        <span class="font-semibold text-slate-900">
                            {{ formatCurrency(payment.amount) }}
                        </span>
                    </div>
                </div>
            </div>

            <p v-else class="mt-4 text-sm text-slate-500">
                No payment records available.
            </p>
        </section>

        <!-- Overall order review -->
        <section
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
        >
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
                        <h2 class="font-semibold text-slate-900">
                            Order review submitted
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Thank you for sharing your overall experience.
                        </p>
                    </div>

                    <span
                        class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold"
                        :class="reviewStatusClass(order.order_review.status)"
                    >
                        {{ formatStatus(order.order_review.status) }}
                    </span>
                </div>

                <div class="mt-4">
                    <div class="flex items-center gap-1 text-amber-500">
                        <span v-for="star in 5" :key="star" class="text-lg">
                            {{ star <= order.order_review.rating ? "★" : "☆" }}
                        </span>
                    </div>

                    <p
                        v-if="order.order_review.title"
                        class="mt-2 font-medium text-slate-800"
                    >
                        {{ order.order_review.title }}
                    </p>

                    <p
                        v-if="order.order_review.comment"
                        class="mt-1 text-sm text-slate-600"
                    >
                        {{ order.order_review.comment }}
                    </p>
                </div>
            </div>

            <div v-else>
                <h2 class="font-semibold text-slate-900">Review your order</h2>
                <p class="mt-1 text-sm text-slate-500">
                    You can submit an order review once your order has been paid
                    and delivered.
                </p>
            </div>
        </section>
    </div>
</template>

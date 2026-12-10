<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { ref, computed } from "vue";
import StorefrontLayout from "@/layouts/StorefrontLayout.vue";

interface Product {
    id: string;
    name: string;
    slug: string;
}

interface RelatedOrder {
    id: string;
}

interface Review {
    id: string;
    rating: number;
    title: string | null;
    comment: string | null;
    status: "pending" | "approved" | "rejected";
    created_at: string;
    product?: Product | null;
    order?: RelatedOrder | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedReviews {
    data: Review[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
}

const props = defineProps<{
    productReviews: PaginatedReviews;
    orderReviews: PaginatedReviews;
}>();

const activeTab = ref<"product" | "order">("product");

const currentReviews = computed(() =>
    activeTab.value === "product" ? props.productReviews : props.orderReviews,
);

function formatDate(value: string) {
    return new Date(value).toLocaleDateString("en-KE", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    });
}

function orderReference(order?: RelatedOrder | null) {
    return order?.id ? order.id.slice(0, 8).toUpperCase() : "—";
}
</script>

<template>
    <Head title="My Reviews" />

    <StorefrontLayout>
        <div class="mx-auto max-w-5xl space-y-6 px-4 py-8 sm:px-6">
            <div>
                <h1
                    class="text-2xl font-semibold text-slate-900 dark:text-white"
                >
                    My Reviews
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    View the product and order reviews you have submitted.
                </p>
            </div>

            <div
                class="flex gap-2 border-b border-slate-200 dark:border-slate-700"
            >
                <button
                    type="button"
                    class="border-b-2 px-4 py-3 text-sm font-medium transition"
                    :class="
                        activeTab === 'product'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-slate-500 hover:text-slate-800'
                    "
                    @click="activeTab = 'product'"
                >
                    Product reviews
                    <span class="ml-1 text-xs">
                        ({{ productReviews.total }})
                    </span>
                </button>

                <button
                    type="button"
                    class="border-b-2 px-4 py-3 text-sm font-medium transition"
                    :class="
                        activeTab === 'order'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-slate-500 hover:text-slate-800'
                    "
                    @click="activeTab = 'order'"
                >
                    Order reviews
                    <span class="ml-1 text-xs">
                        ({{ orderReviews.total }})
                    </span>
                </button>
            </div>

            <div v-if="currentReviews.data.length" class="space-y-4">
                <article
                    v-for="review in currentReviews.data"
                    :key="review.id"
                    class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900"
                >
                    <div
                        class="flex flex-col justify-between gap-3 sm:flex-row"
                    >
                        <div class="min-w-0">
                            <p
                                class="font-semibold text-slate-900 dark:text-white"
                            >
                                <template v-if="activeTab === 'product'">
                                    {{
                                        review.product?.name ?? "Product review"
                                    }}
                                </template>
                                <template v-else> Order review </template>
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                Order #{{ orderReference(review.order) }}
                            </p>
                        </div>

                        <div class="shrink-0 sm:text-right">
                            <p class="text-amber-500">
                                <span v-for="star in 5" :key="star">
                                    {{ star <= review.rating ? "★" : "☆" }}
                                </span>
                            </p>

                            <p class="mt-1 text-xs text-slate-500">
                                {{ formatDate(review.created_at) }}
                            </p>
                        </div>
                    </div>

                    <h2
                        v-if="review.title"
                        class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-100"
                    >
                        {{ review.title }}
                    </h2>

                    <p
                        class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600 dark:text-slate-300"
                    >
                        {{ review.comment || "No written comment provided." }}
                    </p>

                    <div
                        class="mt-4 border-t border-slate-100 pt-3 dark:border-slate-800"
                    >
                        <span
                            class="inline-flex rounded-full px-3 py-1 text-xs font-medium capitalize"
                            :class="{
                                'bg-amber-50 text-amber-700':
                                    review.status === 'pending',
                                'bg-emerald-50 text-emerald-700':
                                    review.status === 'approved',
                                'bg-rose-50 text-rose-700':
                                    review.status === 'rejected',
                            }"
                        >
                            {{ review.status }}
                        </span>

                        <p
                            v-if="review.status === 'pending'"
                            class="mt-2 text-xs text-slate-500"
                        >
                            Your review is awaiting moderation.
                        </p>
                        <p
                            v-else-if="review.status === 'approved'"
                            class="mt-2 text-xs text-slate-500"
                        >
                            Your review has been approved.
                        </p>
                        <p v-else class="mt-2 text-xs text-slate-500">
                            Your review was not approved.
                        </p>
                    </div>
                </article>

                <div
                    v-if="currentReviews.links.length > 3"
                    class="flex flex-wrap justify-end gap-1"
                >
                    <button
                        v-for="(link, index) in currentReviews.links"
                        :key="index"
                        type="button"
                        :disabled="!link.url"
                        class="min-w-9 rounded-md border px-3 py-2 text-xs disabled:opacity-40"
                        :class="
                            link.active
                                ? 'border-primary bg-primary text-white'
                                : 'border-slate-200 dark:border-slate-700'
                        "
                        @click="
                            link.url &&
                            router.visit(link.url, {
                                preserveScroll: true,
                            })
                        "
                        v-html="link.label"
                    />
                </div>
            </div>

            <div
                v-else
                class="rounded-xl border border-dashed border-slate-300 px-5 py-14 text-center dark:border-slate-700"
            >
                <h2 class="font-medium text-slate-800 dark:text-white">
                    No
                    {{ activeTab === "product" ? "product" : "order" }} reviews
                    yet
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    Reviews you submit after receiving your orders will appear
                    here.
                </p>
            </div>
        </div>
    </StorefrontLayout>
</template>

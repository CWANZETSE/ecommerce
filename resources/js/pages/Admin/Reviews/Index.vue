<script setup lang="ts">
import StickyNoteSVG from "@/components/SVG/stickyNoteSVG.vue";
import { Head, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";

interface User {
    id: string;
    name: string;
    email: string;
}

interface Product {
    id: string;
    name: string;
    slug: string;
}

interface RelatedOrder {
    id: string;
    order_number?: string;
}

interface Review {
    id: string;
    rating: number;
    title: string | null;
    comment: string | null;
    status: "pending" | "approved" | "rejected";
    is_verified_purchase?: boolean;
    approved_at?: string | null;
    created_at: string;
    user: User;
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

interface ReviewStats {
    total: number;
    pending: number;
    approved: number;
    rejected: number;
}

const props = defineProps<{
    reviews: PaginatedReviews;
    filters: {
        type: "product" | "order";
        status: string;
        search: string;
    };
    stats: {
        product: ReviewStats;
        order: ReviewStats;
    };
}>();

const search = ref(props.filters.search);
const status = ref(props.filters.status);

watch(
    () => props.filters,
    (filters) => {
        search.value = filters.search;
        status.value = filters.status;
    },
);

const currentStats = computed(() => props.stats[props.filters.type]);

const statusOptions = computed(() => [
    {
        label: "All",
        value: "",
        count: currentStats.value.total,
    },
    {
        label: "Pending",
        value: "pending",
        count: currentStats.value.pending,
    },
    {
        label: "Approved",
        value: "approved",
        count: currentStats.value.approved,
    },
    {
        label: "Rejected",
        value: "rejected",
        count: currentStats.value.rejected,
    },
]);

function visitFilters(
    type = props.filters.type,
    nextStatus = status.value,
    nextSearch = search.value,
) {
    router.get(
        "/admin/reviews",
        {
            type,
            status: nextStatus || undefined,
            search: nextSearch || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function switchType(type: "product" | "order") {
    if (type === props.filters.type) return;

    status.value = "";
    search.value = "";

    visitFilters(type, "", "");
}

function setStatus(value: string) {
    status.value = value;
    visitFilters(props.filters.type, value);
}

function searchReviews() {
    visitFilters();
}

function moderate(review: Review, action: "approve" | "reject" | "delete") {
    const message =
        action === "approve"
            ? "Approve this review?"
            : action === "reject"
              ? "Reject this review?"
              : "Permanently delete this review?";

    if (!window.confirm(message)) return;

    const url = `/admin/reviews/${props.filters.type}/${review.id}`;

    if (action === "delete") {
        router.delete(url, {
            preserveScroll: true,
        });

        return;
    }

    router.patch(
        `${url}/${action}`,
        {},
        {
            preserveScroll: true,
        },
    );
}

function formatDate(value: string) {
    return new Date(value).toLocaleDateString("en-KE", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    });
}

function orderReference(order?: RelatedOrder | null) {
    if (!order) return "Unavailable order";

    return order.order_number
        ? order.order_number
        : order.id
          ? order.id.slice(0, 8).toUpperCase()
          : "—";
}

function statusClass(value: string) {
    const classes: Record<string, string> = {
        pending:
            "bg-warning/10 text-warning dark:bg-warning/15 dark:text-warning",
        approved:
            "bg-success/10 text-success dark:bg-success/15 dark:text-success",
        rejected: "bg-error/10 text-error dark:bg-error/15 dark:text-error",
    };

    return (
        classes[value] ??
        "bg-slate-100 text-slate-600 dark:bg-navy-600 dark:text-navy-200"
    );
}
</script>

<template>
    <Head title="Reviews" />

    <div class="space-y-5 p-4 sm:p-5 lg:p-6">
        <!-- Page heading -->
        <div
            class="mb-6 overflow-hidden rounded-md border-none bg-primary/10 px-6 py-4 !shadow-none dark:bg-primary/10"
            style="border-radius: 12px"
        >
            <div class="relative flex items-center justify-between gap-6">
                <div>
                    <h1
                        class="mb-2 text-xl font-semibold text-dark dark:text-slate-800"
                    >
                        Reviews
                    </h1>

                    <p class="text-sm text-slate-600 dark:text-navy-200">
                        Manage customer product and order feedback.
                    </p>
                </div>

                <div
                    class="hidden size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary dark:bg-accent-light/10 dark:text-accent-light sm:flex"
                >
                    <StickyNoteSVG />
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div
            class="rounded-2xl border border-slate-150 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-navy-800 sm:p-5"
        >
            <!-- Review type selector -->
            <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <button
                    type="button"
                    @click="switchType('product')"
                    class="flex items-center justify-between rounded-xl border p-4 text-left transition-all"
                    :class="
                        filters.type === 'product'
                            ? 'border-primary bg-primary/[0.06] ring-1 ring-primary/20 dark:bg-primary/[0.10]'
                            : 'border-slate-200 bg-white hover:border-primary/40 hover:bg-primary/[0.025] dark:border-navy-500 dark:bg-navy-800'
                    "
                    :aria-pressed="filters.type === 'product'"
                >
                    <div>
                        <p
                            class="font-semibold"
                            :class="
                                filters.type === 'product'
                                    ? 'text-primary dark:text-accent-light'
                                    : 'text-slate-700 dark:text-navy-100'
                            "
                        >
                            Product Reviews
                        </p>

                        <p
                            class="mt-1 text-xs text-slate-500 dark:text-navy-300"
                        >
                            Individual product feedback
                        </p>
                    </div>

                    <span
                        class="rounded-lg px-3 py-1.5 text-sm font-bold"
                        :class="
                            filters.type === 'product'
                                ? 'bg-primary text-white'
                                : 'bg-slate-100 text-slate-600 dark:bg-navy-600 dark:text-navy-100'
                        "
                    >
                        {{ stats.product.total }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="switchType('order')"
                    class="flex items-center justify-between rounded-xl border p-4 text-left transition-all"
                    :class="
                        filters.type === 'order'
                            ? 'border-primary bg-primary/[0.06] ring-1 ring-primary/20 dark:bg-primary/[0.10]'
                            : 'border-slate-200 bg-white hover:border-primary/40 hover:bg-primary/[0.025] dark:border-navy-500 dark:bg-navy-800'
                    "
                    :aria-pressed="filters.type === 'order'"
                >
                    <div>
                        <p
                            class="font-semibold"
                            :class="
                                filters.type === 'order'
                                    ? 'text-primary dark:text-accent-light'
                                    : 'text-slate-700 dark:text-navy-100'
                            "
                        >
                            Order Reviews
                        </p>

                        <p
                            class="mt-1 text-xs text-slate-500 dark:text-navy-300"
                        >
                            Overall customer order experience
                        </p>
                    </div>

                    <span
                        class="rounded-lg px-3 py-1.5 text-sm font-bold"
                        :class="
                            filters.type === 'order'
                                ? 'bg-primary text-white'
                                : 'bg-slate-100 text-slate-600 dark:bg-navy-600 dark:text-navy-100'
                        "
                    >
                        {{ stats.order.total }}
                    </span>
                </button>
            </div>

            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="option in statusOptions"
                        :key="option.value"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-xs font-semibold transition-colors"
                        :class="
                            status === option.value
                                ? 'border-primary bg-primary text-white'
                                : 'border-slate-200 bg-white text-slate-600 hover:border-primary/40 hover:bg-primary/[0.04] hover:text-primary dark:border-navy-500 dark:bg-navy-800 dark:text-navy-200 dark:hover:border-accent/40'
                        "
                        @click="setStatus(option.value)"
                    >
                        {{ option.label }}

                        <span
                            class="rounded-md px-1.5 py-0.5 text-[10px]"
                            :class="
                                status === option.value
                                    ? 'bg-white/20 text-white'
                                    : 'bg-slate-100 text-slate-500 dark:bg-navy-600 dark:text-navy-200'
                            "
                        >
                            {{ option.count }}
                        </span>
                    </button>
                </div>

                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="relative w-full sm:max-w-md">
                        <svg
                            class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                        >
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m16 16 4 4" />
                        </svg>

                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search customer, product or review..."
                            class="form-input w-full rounded-lg border border-slate-300 bg-transparent py-2 pl-10 pr-3.5 text-sm placeholder:text-slate-400/70 hover:border-slate-400 focus:border-primary dark:border-navy-450 dark:hover:border-navy-400 dark:focus:border-accent"
                            @keyup.enter="searchReviews"
                        />
                    </div>

                    <button
                        type="button"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary/10 px-4 py-2.5 text-xs font-semibold text-primary transition-colors hover:bg-primary/20 dark:bg-accent-light/10 dark:text-accent-light dark:hover:bg-accent-light/20"
                        @click="searchReviews"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="size-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <circle cx="11" cy="11" r="7" />
                            <path stroke-linecap="round" d="m16 16 4 4" />
                        </svg>

                        Search reviews
                    </button>
                </div>
            </div>
        </div>

        <!-- Reviews table -->
        <div
            class="overflow-hidden rounded-2xl border border-slate-150 bg-white shadow-sm dark:border-slate-700 dark:bg-navy-800"
        >
            <div
                class="flex flex-col gap-2 border-b border-slate-150 bg-primary/[0.025] px-5 py-4 dark:border-slate-700 dark:bg-primary/[0.04] sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h2 class="font-semibold text-slate-800 dark:text-navy-100">
                        {{
                            filters.type === "product"
                                ? "Product reviews"
                                : "Order reviews"
                        }}
                    </h2>

                    <p class="mt-1 text-xs text-slate-500 dark:text-navy-300">
                        {{ reviews.total }} matching reviews
                    </p>
                </div>

                <span
                    class="inline-flex w-fit items-center rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary dark:bg-accent-light/10 dark:text-accent-light"
                >
                    {{
                        filters.type === "product"
                            ? "Product feedback"
                            : "Order feedback"
                    }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr
                            class="border-b border-slate-150 bg-primary/[0.025] text-2xs uppercase tracking-wider text-slate-500 dark:border-slate-700 dark:bg-primary/[0.04] dark:text-navy-300"
                        >
                            <th class="whitespace-nowrap px-5 py-4 font-bold">
                                Customer
                            </th>

                            <th class="whitespace-nowrap px-5 py-4 font-bold">
                                Review
                            </th>

                            <th class="whitespace-nowrap px-5 py-4 font-bold">
                                {{
                                    filters.type === "product"
                                        ? "Product"
                                        : "Order"
                                }}
                            </th>

                            <th class="whitespace-nowrap px-5 py-4 font-bold">
                                Rating
                            </th>

                            <th class="whitespace-nowrap px-5 py-4 font-bold">
                                Status
                            </th>

                            <th class="whitespace-nowrap px-5 py-4 font-bold">
                                Date
                            </th>

                            <th
                                class="whitespace-nowrap px-5 py-4 text-right font-bold"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody
                        class="divide-y divide-slate-150 dark:divide-slate-150/15"
                    >
                        <tr
                            v-for="review in reviews.data"
                            :key="review.id"
                            class="transition-colors hover:bg-primary/[0.025] dark:hover:bg-primary/[0.05]"
                        >
                            <!-- Customer -->
                            <td class="min-w-52 px-5 py-4">
                                <p
                                    class="font-semibold text-slate-700 dark:text-navy-100"
                                >
                                    {{
                                        review.user?.name ?? "Unknown customer"
                                    }}
                                </p>

                                <p
                                    class="mt-1 text-xs text-slate-500 dark:text-navy-300"
                                >
                                    {{ review.user?.email ?? "—" }}
                                </p>
                            </td>

                            <!-- Review content -->
                            <td class="min-w-64 max-w-sm px-5 py-4">
                                <p
                                    v-if="review.title"
                                    class="font-semibold text-slate-700 dark:text-navy-100"
                                >
                                    {{ review.title }}
                                </p>

                                <p
                                    class="mt-1 whitespace-pre-line text-sm leading-5 text-slate-600 dark:text-navy-200"
                                >
                                    {{
                                        review.comment ||
                                        "No written comment provided."
                                    }}
                                </p>

                                <span
                                    v-if="
                                        filters.type === 'product' &&
                                        review.is_verified_purchase
                                    "
                                    class="mt-2 inline-flex items-center gap-1 rounded-full bg-primary/10 px-2 py-1 text-[10px] font-semibold text-primary dark:bg-accent-light/10 dark:text-accent-light"
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        class="size-3"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M5 12l4 4L19 6"
                                        />
                                    </svg>

                                    Verified purchase
                                </span>
                            </td>

                            <!-- Product / Order -->
                            <td class="min-w-40 px-5 py-4">
                                <template v-if="filters.type === 'product'">
                                    <p
                                        class="font-medium text-slate-700 dark:text-navy-100"
                                    >
                                        {{
                                            review.product?.name ??
                                            "Unavailable product"
                                        }}
                                    </p>
                                </template>

                                <template v-else>
                                    <p
                                        class="font-medium text-slate-700 dark:text-navy-100"
                                    >
                                        Order #{{
                                            orderReference(review.order)
                                        }}
                                    </p>
                                </template>

                                <p class="mt-1 text-xs text-slate-400">
                                    {{
                                        filters.type === "product"
                                            ? "Purchased product"
                                            : "Customer order"
                                    }}
                                </p>
                            </td>

                            <!-- Rating -->
                            <td class="whitespace-nowrap px-5 py-4">
                                <div
                                    class="flex items-center gap-1 text-amber-500"
                                >
                                    <span
                                        v-for="star in 5"
                                        :key="star"
                                        class="text-sm"
                                    >
                                        {{ star <= review.rating ? "★" : "☆" }}
                                    </span>
                                </div>

                                <p
                                    class="mt-1 text-xs text-slate-500 dark:text-navy-300"
                                >
                                    {{ review.rating }}/5
                                </p>
                            </td>

                            <!-- Status -->
                            <td class="whitespace-nowrap px-5 py-4">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold capitalize"
                                    :class="statusClass(review.status)"
                                >
                                    {{ review.status }}
                                </span>
                            </td>

                            <!-- Date -->
                            <td
                                class="whitespace-nowrap px-5 py-4 text-sm text-slate-500 dark:text-navy-300"
                            >
                                {{ formatDate(review.created_at) }}
                            </td>

                            <!-- Actions -->
                            <td class="whitespace-nowrap px-5 py-4">
                                <div
                                    class="flex items-center justify-end gap-2"
                                >
                                    <button
                                        v-if="review.status !== 'approved'"
                                        type="button"
                                        class="inline-flex size-9 items-center justify-center rounded-lg border border-success/20 bg-success/[0.06] text-success transition-colors hover:bg-success/15"
                                        title="Approve review"
                                        @click="moderate(review, 'approve')"
                                    >
                                        <svg
                                            xmlns="http://www.w3.org/2000/svg"
                                            class="size-4"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M5 12l4 4L19 6"
                                            />
                                        </svg>
                                    </button>

                                    <button
                                        v-if="review.status !== 'rejected'"
                                        type="button"
                                        class="inline-flex size-9 items-center justify-center rounded-lg border border-warning/20 bg-warning/[0.06] text-warning transition-colors hover:bg-warning/15"
                                        title="Reject review"
                                        @click="moderate(review, 'reject')"
                                    >
                                        <svg
                                            xmlns="http://www.w3.org/2000/svg"
                                            class="size-4"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M6 6l12 12M18 6L6 18"
                                            />
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        class="inline-flex size-9 items-center justify-center rounded-lg border border-secondary/20 bg-secondary/[0.06] text-secondary transition-colors hover:bg-secondary/15"
                                        title="Delete review"
                                        @click="moderate(review, 'delete')"
                                    >
                                        <svg
                                            xmlns="http://www.w3.org/2000/svg"
                                            class="size-4"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                            />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>

                        <!-- Empty state -->
                        <tr v-if="reviews.data.length === 0">
                            <td colspan="7" class="px-5 py-14 text-center">
                                <div
                                    class="mx-auto flex size-12 items-center justify-center rounded-xl bg-error/10 text-error dark:bg-error/10 dark:text-error"
                                >
                                    <StickyNoteSVG />
                                </div>

                                <p
                                    class="mt-4 font-semibold text-slate-700 dark:text-navy-100"
                                >
                                    No reviews found
                                </p>

                                <p
                                    class="mt-1 text-sm text-slate-500 dark:text-navy-300"
                                >
                                    There are no reviews matching the selected
                                    filters.
                                </p>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                v-if="reviews.links.length > 3"
                class="flex flex-col gap-3 border-t border-slate-150 px-5 py-4 dark:border-slate-700 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-xs text-slate-500 dark:text-navy-300">
                    Page {{ reviews.current_page }} of {{ reviews.last_page }}
                    <span class="mx-1">·</span>
                    {{ reviews.total }} reviews
                </p>

                <div class="flex flex-wrap gap-1">
                    <button
                        v-for="(link, index) in reviews.links"
                        :key="index"
                        type="button"
                        :disabled="!link.url"
                        class="min-w-9 rounded-lg border px-3 py-2 text-xs transition-colors disabled:cursor-not-allowed disabled:opacity-40"
                        :class="
                            link.active
                                ? 'border-primary bg-primary font-semibold text-white'
                                : 'border-slate-200 bg-white text-slate-600 hover:border-primary/40 hover:bg-primary/[0.04] dark:border-navy-500 dark:bg-navy-800 dark:text-navy-200'
                        "
                        @click="
                            link.url &&
                            router.visit(link.url, {
                                preserveScroll: true,
                                preserveState: true,
                            })
                        "
                        v-html="link.label"
                    />
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import type { PageProps } from "@/types";

import {
    admin_dashboard,
    admin_reviews_index,
    admin_reviews_approve,
    admin_reviews_reject,
    admin_reviews_destroy,
} from "@/routes";

import Pagination from "@/components/Pagination.vue";

interface ReviewUser {
    id: string;
    name: string;
    email: string;
    phone?: string | null;
}

interface ReviewProduct {
    id: string;
    name: string;
    slug: string;
}

interface Review {
    id: string;
    rating: number;
    title: string | null;
    comment: string | null;
    status: "pending" | "approved" | "rejected";
    is_verified_purchase: boolean;
    approved_at: string | null;
    created_at: string;
    user: ReviewUser | null;
    product: ReviewProduct | null;
}

interface Paginator<T> {
    data: T[];
    links: {
        url: string | null;
        label: string;
        active: boolean;
    }[];
    current_page: number;
    from: number | null;
    to: number | null;
    total: number;
    last_page?: number;
}

interface Props extends PageProps {
    reviews: Paginator<Review>;
    filters: {
        search: string | null;
        status: string | null;
    };
    counts: {
        total: number;
        pending: number;
        approved: number;
        rejected: number;
    };
}

const props = defineProps<Props>();

const search = ref(props.filters.search ?? "");
const status = ref(props.filters.status ?? "");

const selectedReview = ref<Review | null>(null);

const statusOptions = [
    { label: "All reviews", value: "", count: props.counts.total },
    { label: "Pending", value: "pending", count: props.counts.pending },
    { label: "Approved", value: "approved", count: props.counts.approved },
    { label: "Rejected", value: "rejected", count: props.counts.rejected },
];

watch([search, status], ([searchValue, statusValue]) => {
    router.get(
        admin_reviews_index.url(),
        {
            search: searchValue || undefined,
            status: statusValue || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
});

function setStatus(value: string) {
    status.value = value;
}

function openReview(review: Review) {
    selectedReview.value = review;
}

function closeReview() {
    selectedReview.value = null;
}

function approveReview(review: Review) {
    if (
        !confirm(
            `Approve the review from ${review.user?.name ?? "this customer"}?`,
        )
    ) {
        return;
    }

    router.patch(
        admin_reviews_approve.url(review.id),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedReview.value = null;
            },
        },
    );
}

function rejectReview(review: Review) {
    if (
        !confirm(
            `Reject the review from ${review.user?.name ?? "this customer"}?`,
        )
    ) {
        return;
    }

    router.patch(
        admin_reviews_reject.url(review.id),
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedReview.value = null;
            },
        },
    );
}

function deleteReview(review: Review) {
    if (
        !confirm(
            `Permanently delete this review from ${review.user?.name ?? "this customer"}? This action cannot be undone.`,
        )
    ) {
        return;
    }

    router.delete(admin_reviews_destroy.url(review.id), {
        preserveScroll: true,
        onSuccess: () => {
            selectedReview.value = null;
        },
    });
}

function statusClasses(value: Review["status"]): string {
    switch (value) {
        case "approved":
            return "bg-success/10 text-success";

        case "rejected":
            return "bg-error/10 text-error";

        default:
            return "bg-warning/10 text-warning";
    }
}

function formatDate(value: string | null): string {
    if (!value) return "—";

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) return "—";

    return new Intl.DateTimeFormat("en-KE", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    }).format(date);
}

function ratingLabel(rating: number): string {
    return `${rating} out of 5`;
}
</script>

<template>
    <Head title="Product Reviews" />

    <div class="p-4 sm:p-5 lg:p-6">
        <!-- Page heading -->
        <div
            class="mb-6 overflow-hidden rounded-xl border-0 bg-primary/10 px-6 py-4 shadow-none"
        >
            <div class="relative flex items-center justify-between gap-6">
                <div>
                    <h4
                        class="mb-3 text-xl font-semibold text-dark dark:text-white"
                    >
                        Product Reviews
                    </h4>

                    <ol
                        class="flex items-center whitespace-nowrap"
                        aria-label="Breadcrumb"
                    >
                        <li class="flex items-center">
                            <Link
                                class="text-sm leading-none text-link opacity-80 dark:text-darklink"
                                :href="admin_dashboard.url()"
                            >
                                Home
                            </Link>
                        </li>

                        <li>
                            <div
                                class="mx-2.5 flex items-center rounded-full bg-primary/10 p-0.5 dark:bg-primary"
                            ></div>
                        </li>

                        <li
                            class="flex items-center text-sm leading-none text-default dark:text-darklink"
                            aria-current="page"
                        >
                            Reviews
                        </li>
                    </ol>
                </div>

                <div
                    class="hidden size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary sm:flex"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="none"
                        class="size-6"
                        stroke="currentColor"
                        stroke-width="1.7"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 3.5l2.55 5.17 5.7.83-4.12 4.02.97 5.68L12 16.52l-5.1 2.68.97-5.68-4.12-4.02 5.7-.83L12 3.5z"
                        />
                    </svg>
                </div>
            </div>
        </div>

        <div class="space-y-5">
            <!-- Filters -->
            <div
                class="rounded-2xl border border-slate-150 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-navy-800 sm:p-5"
            >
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
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reviews table -->
            <div
                class="overflow-hidden rounded-2xl border border-slate-150 bg-white shadow-sm dark:border-slate-700 dark:bg-navy-800"
            >
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr
                                class="border-b border-slate-150 bg-primary/[0.025] text-2xs uppercase tracking-wider text-slate-500 dark:border-slate-700 dark:bg-primary/[0.04] dark:text-navy-300"
                            >
                                <th
                                    class="whitespace-nowrap border border-slate-150 px-5 py-4 font-bold dark:border-slate-700"
                                >
                                    Customer
                                </th>
                                <th
                                    class="min-w-[180px] border border-slate-150 px-5 py-4 font-bold dark:border-slate-700"
                                >
                                    Product / Review
                                </th>
                                <th
                                    class="whitespace-nowrap border border-slate-150 px-5 py-4 font-bold dark:border-slate-700"
                                >
                                    Rating
                                </th>
                                <th
                                    class="whitespace-nowrap border border-slate-150 px-5 py-4 font-bold dark:border-slate-700"
                                >
                                    Status
                                </th>
                                <th
                                    class="whitespace-nowrap border border-slate-150 px-5 py-4 font-bold dark:border-slate-700"
                                >
                                    Submitted
                                </th>
                                <th
                                    class="whitespace-nowrap border border-slate-150 px-5 py-4 text-right font-bold dark:border-slate-700"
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
                                <td
                                    class="whitespace-nowrap border border-slate-150 px-5 py-4 dark:border-slate-700"
                                >
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold uppercase text-primary"
                                        >
                                            {{
                                                review.user?.name?.charAt(0) ??
                                                "?"
                                            }}
                                        </div>

                                        <div class="min-w-0">
                                            <p
                                                class="font-semibold text-slate-700 dark:text-navy-100"
                                            >
                                                {{
                                                    review.user?.name ??
                                                    "Deleted customer"
                                                }}
                                            </p>
                                            <p
                                                class="mt-0.5 text-xs text-slate-400 dark:text-navy-300"
                                            >
                                                {{ review.user?.email ?? "—" }}
                                            </p>
                                            <span
                                                v-if="
                                                    review.is_verified_purchase
                                                "
                                                class="mt-1 inline-flex items-center gap-1 text-[10px] font-semibold text-success"
                                            >
                                                <svg
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                    class="size-3"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M10 1.75a1 1 0 01.7.29l1.12 1.12 1.58-.13a1 1 0 01.96.56l.7 1.42 1.42.7a1 1 0 01.56.96l-.13 1.58 1.12 1.12a1 1 0 010 1.41l-1.12 1.12.13 1.58a1 1 0 01-.56.96l-1.42.7-.7 1.42a1 1 0 01-.96.56l-1.58-.13-1.12 1.12a1 1 0 01-1.41 0l-1.12-1.12-1.58.13a1 1 0 01-.96-.56l-.7-1.42-1.42-.7a1 1 0 01-.56-.96l.13-1.58-1.12-1.12a1 1 0 010-1.41l1.12-1.12-.13-1.58a1 1 0 01.56-.96l1.42-.7.7-1.42a1 1 0 01.96-.56l1.58.13L9.3 2.04a1 1 0 01.7-.29zm3.03 6.03a.75.75 0 00-1.06-1.06L9 9.69 8.03 8.72a.75.75 0 00-1.06 1.06l1.5 1.5a.75.75 0 001.06 0l3.5-3.5z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                                Verified purchase
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Product and review -->
                                <td
                                    class="border border-slate-150 px-5 py-4 dark:border-slate-700"
                                >
                                    <p
                                        class="font-semibold text-slate-700 dark:text-navy-100"
                                    >
                                        {{
                                            review.product?.name ??
                                            "Deleted product"
                                        }}
                                    </p>

                                    <p
                                        v-if="review.title"
                                        class="mt-1 font-medium text-slate-600 dark:text-navy-200"
                                    >
                                        {{ review.title }}
                                    </p>

                                    <p
                                        class="mt-1 max-w-sm truncate text-xs text-slate-400 dark:text-navy-300"
                                    >
                                        {{
                                            review.comment ||
                                            "No written comment"
                                        }}
                                    </p>

                                    <button
                                        type="button"
                                        class="mt-1 text-xs font-semibold text-primary hover:underline dark:text-accent-light"
                                        @click="openReview(review)"
                                    >
                                        View review
                                    </button>
                                </td>

                                <!-- Rating -->
                                <td
                                    class="whitespace-nowrap border border-slate-150 px-5 py-4 dark:border-slate-700"
                                >
                                    <div
                                        class="flex items-center gap-1"
                                        :aria-label="ratingLabel(review.rating)"
                                        :title="ratingLabel(review.rating)"
                                    >
                                        <span
                                            v-for="star in 5"
                                            :key="star"
                                            class="text-base leading-none"
                                            :class="
                                                star <= review.rating
                                                    ? 'text-amber-400'
                                                    : 'text-slate-200 dark:text-navy-500'
                                            "
                                        >
                                            ★
                                        </span>
                                    </div>
                                    <p
                                        class="mt-1 text-xs font-medium text-slate-500 dark:text-navy-300"
                                    >
                                        {{ review.rating }}/5
                                    </p>
                                </td>

                                <!-- Status -->
                                <td
                                    class="whitespace-nowrap border border-slate-150 px-5 py-4 dark:border-slate-700"
                                >
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold capitalize"
                                        :class="statusClasses(review.status)"
                                    >
                                        {{ review.status }}
                                    </span>
                                </td>

                                <!-- Date -->
                                <td
                                    class="whitespace-nowrap border border-slate-150 px-5 py-4 text-xs text-slate-500 dark:border-slate-700 dark:text-navy-300"
                                >
                                    {{ formatDate(review.created_at) }}
                                </td>

                                <!-- Actions -->
                                <td
                                    class="whitespace-nowrap border border-slate-150 px-5 py-4 text-right dark:border-slate-700"
                                >
                                    <div
                                        class="inline-flex items-center justify-end gap-2"
                                    >
                                        <button
                                            v-if="review.status !== 'approved'"
                                            type="button"
                                            class="inline-flex h-8 items-center justify-center rounded-lg border border-success/20 bg-success/[0.06] px-2.5 text-xs font-semibold text-success transition-colors hover:bg-success/15"
                                            @click="approveReview(review)"
                                        >
                                            Approve
                                        </button>

                                        <button
                                            v-if="review.status !== 'rejected'"
                                            type="button"
                                            class="inline-flex h-8 items-center justify-center rounded-lg border border-warning/20 bg-warning/[0.06] px-2.5 text-xs font-semibold text-warning transition-colors hover:bg-warning/15"
                                            @click="rejectReview(review)"
                                        >
                                            Reject
                                        </button>

                                        <button
                                            type="button"
                                            class="inline-flex h-8 items-center justify-center rounded-lg border border-error/20 bg-error/[0.06] px-2.5 text-xs font-semibold text-error transition-colors hover:bg-error/15"
                                            @click="deleteReview(review)"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            <tr v-if="reviews.data.length === 0">
                                <td
                                    colspan="6"
                                    class="border border-slate-150 px-5 py-14 text-center dark:border-slate-700"
                                >
                                    <div
                                        class="mx-auto flex size-12 items-center justify-center rounded-full bg-error/10 text-error"
                                    >
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            class="size-6"
                                            stroke="currentColor"
                                            stroke-width="1.7"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                d="M7 4h10a2 2 0 012 2v14l-7-4-7 4V6a2 2 0 012-2z"
                                            />
                                        </svg>
                                    </div>

                                    <p
                                        class="mt-3 font-semibold text-slate-700 dark:text-navy-100"
                                    >
                                        No reviews found
                                    </p>

                                    <p
                                        class="mt-1 text-xs text-slate-400 dark:text-navy-300"
                                    >
                                        Try changing your search or status
                                        filter.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <Pagination :paginator="reviews" />
            </div>
        </div>
    </div>

    <!-- Review details modal -->
    <Teleport to="body">
        <div
            v-if="selectedReview"
            class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-[2px]"
            @click.self="closeReview"
        >
            <div
                class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-navy-600 dark:bg-navy-800"
            >
                <div
                    class="flex items-start justify-between gap-4 border-b border-slate-150 bg-primary/[0.025] px-5 py-4 dark:border-slate-700 dark:bg-primary/[0.04] sm:px-6"
                >
                    <div>
                        <h3
                            class="text-lg font-semibold text-slate-800 dark:text-white"
                        >
                            Review details
                        </h3>
                        <p
                            class="mt-1 text-xs text-slate-500 dark:text-navy-300"
                        >
                            Submitted
                            {{ formatDate(selectedReview.created_at) }}
                        </p>
                    </div>

                    <button
                        type="button"
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 dark:text-navy-300 dark:hover:bg-navy-700 dark:hover:text-white"
                        aria-label="Close review details"
                        @click="closeReview"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            class="size-5"
                            stroke="currentColor"
                            stroke-width="1.8"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M6 6l12 12M18 6L6 18"
                            />
                        </svg>
                    </button>
                </div>

                <div class="space-y-5 p-5 sm:p-6">
                    <!-- Customer -->
                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-navy-300"
                        >
                            Customer
                        </p>

                        <p
                            class="mt-2 font-semibold text-slate-800 dark:text-white"
                        >
                            {{
                                selectedReview.user?.name ?? "Deleted customer"
                            }}
                        </p>

                        <p
                            class="mt-1 text-sm text-slate-500 dark:text-navy-300"
                        >
                            {{ selectedReview.user?.email ?? "—" }}
                        </p>

                        <p
                            v-if="selectedReview.user?.phone"
                            class="mt-1 text-sm text-slate-500 dark:text-navy-300"
                        >
                            {{ selectedReview.user.phone }}
                        </p>
                    </div>

                    <div
                        class="border-t border-slate-150 dark:border-slate-700"
                    ></div>

                    <!-- Product -->
                    <div>
                        <p
                            class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-navy-300"
                        >
                            Product
                        </p>

                        <p
                            class="mt-2 font-semibold text-slate-800 dark:text-white"
                        >
                            {{
                                selectedReview.product?.name ??
                                "Deleted product"
                            }}
                        </p>
                    </div>

                    <div
                        class="border-t border-slate-150 dark:border-slate-700"
                    ></div>

                    <!-- Rating and status -->
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div>
                            <p
                                class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-navy-300"
                            >
                                Rating
                            </p>

                            <div class="mt-2 flex items-center gap-1">
                                <span
                                    v-for="star in 5"
                                    :key="star"
                                    class="text-xl"
                                    :class="
                                        star <= selectedReview.rating
                                            ? 'text-amber-400'
                                            : 'text-slate-200 dark:text-navy-500'
                                    "
                                >
                                    ★
                                </span>
                                <span
                                    class="ml-2 text-sm font-semibold text-slate-600 dark:text-navy-200"
                                >
                                    {{ selectedReview.rating }}/5
                                </span>
                            </div>
                        </div>

                        <div>
                            <p
                                class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-navy-300"
                            >
                                Moderation status
                            </p>
                            <span
                                class="mt-2 inline-flex rounded-full px-3 py-1 text-xs font-semibold capitalize"
                                :class="statusClasses(selectedReview.status)"
                            >
                                {{ selectedReview.status }}
                            </span>
                        </div>
                    </div>

                    <!-- Verified purchase -->
                    <div
                        v-if="selectedReview.is_verified_purchase"
                        class="flex items-center gap-2 rounded-lg bg-success/[0.06] px-3 py-2.5 text-sm font-medium text-success"
                    >
                        <svg
                            viewBox="0 0 20 20"
                            fill="currentColor"
                            class="size-4 shrink-0"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M10 1.75a1 1 0 01.7.29l1.12 1.12 1.58-.13a1 1 0 01.96.56l.7 1.42 1.42.7a1 1 0 01.56.96l-.13 1.58 1.12 1.12a1 1 0 010 1.41l-1.12 1.12.13 1.58a1 1 0 01-.56.96l-1.42.7-.7 1.42a1 1 0 01-.96.56l-1.58-.13-1.12 1.12a1 1 0 01-1.41 0l-1.12-1.12-1.58.13a1 1 0 01-.96-.56l-.7-1.42-1.42-.7a1 1 0 01-.56-.96l.13-1.58-1.12-1.12a1 1 0 010-1.41l1.12-1.12-.13-1.58a1 1 0 01.56-.96l1.42-.7.7-1.42a1 1 0 01.96-.56l1.58.13L9.3 2.04a1 1 0 01.7-.29zm3.03 6.03a.75.75 0 00-1.06-1.06L9 9.69 8.03 8.72a.75.75 0 00-1.06 1.06l1.5 1.5a.75.75 0 001.06 0l3.5-3.5z"
                                clip-rule="evenodd"
                            />
                        </svg>
                        Verified purchase
                    </div>

                    <!-- Review content -->
                    <div
                        class="rounded-xl border border-slate-150 bg-slate-50 p-4 dark:border-slate-700 dark:bg-navy-900/50"
                    >
                        <p
                            class="text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-navy-300"
                        >
                            Review title
                        </p>

                        <p
                            class="mt-2 font-semibold text-slate-800 dark:text-white"
                        >
                            {{ selectedReview.title || "No title provided" }}
                        </p>

                        <p
                            class="mt-4 text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-navy-300"
                        >
                            Customer comment
                        </p>

                        <p
                            class="mt-2 whitespace-pre-wrap text-sm leading-6 text-slate-600 dark:text-navy-200"
                        >
                            {{
                                selectedReview.comment ||
                                "No written comment provided."
                            }}
                        </p>
                    </div>

                    <p
                        v-if="selectedReview.approved_at"
                        class="text-xs text-slate-400 dark:text-navy-300"
                    >
                        Approved on {{ formatDate(selectedReview.approved_at) }}
                    </p>
                </div>

                <!-- Modal actions -->
                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-150 px-5 py-4 dark:border-slate-700 sm:px-6"
                >
                    <button
                        type="button"
                        class="inline-flex h-9 items-center justify-center rounded-lg border border-error/20 bg-error/[0.06] px-3 text-xs font-semibold text-error transition-colors hover:bg-error/15"
                        @click="deleteReview(selectedReview)"
                    >
                        Delete review
                    </button>

                    <div class="ml-auto flex flex-wrap items-center gap-2">
                        <button
                            v-if="selectedReview.status !== 'rejected'"
                            type="button"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-warning/20 bg-warning/[0.06] px-3 text-xs font-semibold text-warning transition-colors hover:bg-warning/15"
                            @click="rejectReview(selectedReview)"
                        >
                            Reject
                        </button>

                        <button
                            v-if="selectedReview.status !== 'approved'"
                            type="button"
                            class="inline-flex h-9 items-center justify-center rounded-lg bg-primary px-4 text-xs font-semibold text-white transition-colors hover:bg-primary-focus"
                            @click="approveReview(selectedReview)"
                        >
                            Approve review
                        </button>

                        <button
                            type="button"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50 dark:border-navy-500 dark:bg-navy-800 dark:text-navy-200 dark:hover:bg-navy-700"
                            @click="closeReview"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>

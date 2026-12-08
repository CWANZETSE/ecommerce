<script setup lang="ts">
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import type { PageProps } from "@/types";
import {
    admin_shipping_index,
    admin_shipping_store,
    admin_shipping_update,
    admin_shipping_toggle,
    admin_shipping_destroy,
    admin_shipping_bulk,
    admin_dashboard,
} from "@/routes";
import ShippingSVG from "@/components/SVG/shippingSVG.vue";
import Pagination from "@/components/Pagination.vue";

interface ShippingPoint {
    id: string;
    courier: string;
    region: string;
    center: string;
    street: string;
    direction_tip: string | null;
    fee: string | number;
    is_active: boolean;
    customer_addresses_count: number;
}

interface Props extends PageProps {
    points: ShippingPoint[];
    filters: {
        search: string | null;
    };
    stats: {
        total: number;
        active: number;
        inactive: number;
    };
}

interface PointForm {
    courier: string;
    region: string;
    center: string;
    street: string;
    direction_tip: string;
    fee: number;
    is_active: boolean;
}

const props = defineProps<Props>();

/*
|--------------------------------------------------------------------------
| Search
|--------------------------------------------------------------------------
*/

const search = ref(props.filters?.search ?? "");

watch(search, (value) => {
    router.get(
        admin_shipping_index.url(),
        {
            search: value.trim() || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
});

/*
|--------------------------------------------------------------------------
| Create / edit modal
|--------------------------------------------------------------------------
*/

const showPointModal = ref(false);
const modalMode = ref<"create" | "edit">("create");
const editingPointId = ref<string | null>(null);

const emptyPointForm = (): PointForm => ({
    courier: "",
    region: "",
    center: "",
    street: "",
    direction_tip: "",
    fee: 0,
    is_active: true,
});

const pointForm = useForm<PointForm>(emptyPointForm());

function openCreateModal() {
    modalMode.value = "create";
    editingPointId.value = null;

    pointForm.reset();
    pointForm.clearErrors();
    Object.assign(pointForm, emptyPointForm());

    showPointModal.value = true;
}

function openEditModal(point: ShippingPoint) {
    modalMode.value = "edit";
    editingPointId.value = point?.id;

    pointForm.clearErrors();

    pointForm.courier = point?.courier;
    pointForm.region = point?.region;
    pointForm.center = point?.center;
    pointForm.street = point?.street;
    pointForm.direction_tip = point?.direction_tip ?? "";
    pointForm.fee = Number(point?.fee);
    pointForm.is_active = Boolean(point?.is_active);

    showPointModal.value = true;
}

function closePointModal() {
    if (pointForm.processing) return;

    showPointModal.value = false;
    editingPointId.value = null;

    pointForm.reset();
    pointForm.clearErrors();
}

function submitPointForm() {
    if (modalMode.value === "create") {
        pointForm.post(admin_shipping_store.url(), {
            preserveScroll: true,
            onSuccess: () => {
                showPointModal.value = false;
                pointForm.reset();
                pointForm.clearErrors();
            },
        });

        return;
    }

    if (!editingPointId.value) return;

    pointForm.patch(admin_shipping_update.url(editingPointId.value), {
        preserveScroll: true,
        onSuccess: () => {
            showPointModal.value = false;
            editingPointId.value = null;
            pointForm.reset();
            pointForm.clearErrors();
        },
    });
}

/*
|--------------------------------------------------------------------------
| Activate / deactivate / delete
|--------------------------------------------------------------------------
*/

function togglePoint(point: ShippingPoint) {
    router.patch(
        admin_shipping_toggle.url(point?.id),
        {},
        {
            preserveScroll: true,
        },
    );
}

function destroyPoint(point: ShippingPoint) {
    if (point?.customer_addresses_count > 0) {
        alert(
            "This pickup point is referenced by customer addresses. Deactivate it instead.",
        );

        return;
    }

    if (
        !confirm(`Delete ${point?.courier} pickup point at ${point?.center}?`)
    ) {
        return;
    }

    router.delete(admin_shipping_destroy.url(point?.id), {
        preserveScroll: true,
    });
}

/*
|--------------------------------------------------------------------------
| Bulk editing
|--------------------------------------------------------------------------
*/

const bulkMode = ref(false);
const bulkFee = ref<number>(0);

const bulkForm = useForm<{
    points: {
        id: string;
        fee: number;
        is_active: boolean;
    }[];
}>({
    points: [],
});

function enterBulk() {
    bulkForm.points = props.points.map((point) => ({
        id: point?.id,
        fee: Number(point?.fee),
        is_active: Boolean(point?.is_active),
    }));

    bulkForm.clearErrors();
    bulkMode.value = true;
}

function cancelBulk() {
    bulkMode.value = false;
    bulkForm.reset();
    bulkForm.clearErrors();
    bulkFee.value = 0;
}

function bulkRowIndex(pointId: string): number {
    return bulkForm.points.findIndex((point) => point?.id === pointId);
}

function applyBulkFee() {
    bulkForm.points.forEach((point) => {
        point.fee = Number(bulkFee.value);
    });
}

function saveBulk() {
    bulkForm.post(admin_shipping_bulk.url(), {
        preserveScroll: true,
        onSuccess: () => {
            bulkMode.value = false;
            bulkForm.reset();
            bulkFee.value = 0;
        },
    });
}

/*
|--------------------------------------------------------------------------
| Formatting
|--------------------------------------------------------------------------
*/

function formatFee(fee: string | number): string {
    return Number(fee).toLocaleString("en-KE", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}
</script>

<template>
    <Head title="Shipping Pickup Points" />

    <div class="p-4 sm:p-5 lg:p-6">
        <!-- Page header -->
        <div
            class="mb-6 overflow-hidden rounded-xl border border-primary/10 bg-primary/[0.06] px-5 py-5 dark:bg-primary/[0.08] sm:px-6"
        >
            <div class="flex items-center justify-between gap-5">
                <div>
                    <h1
                        class="text-xl font-semibold text-slate-800 dark:text-white"
                    >
                        Shipping Pickup Points
                    </h1>

                    <ol
                        class="mt-3 flex items-center whitespace-nowrap"
                        aria-label="Breadcrumb"
                    >
                        <li>
                            <Link
                                class="text-sm text-link opacity-80 dark:text-darklink"
                                :href="admin_dashboard.url()"
                            >
                                Home
                            </Link>
                        </li>

                        <li>
                            <span
                                class="mx-2.5 inline-flex size-1.5 rounded-full bg-primary/40"
                            ></span>
                        </li>

                        <li
                            class="text-sm text-slate-600 dark:text-navy-200"
                            aria-current="page"
                        >
                            Shipping
                        </li>
                    </ol>
                </div>

                <div
                    class="hidden size-12 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary dark:bg-primary/15 lg:flex"
                >
                    <ShippingSVG />
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div
                class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-navy-800"
            >
                <p
                    class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-navy-300"
                >
                    Total pickup points
                </p>

                <p
                    class="mt-2 text-2xl font-semibold tabular-nums text-slate-800 dark:text-white"
                >
                    {{ stats.total }}
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-navy-800"
            >
                <p
                    class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-navy-300"
                >
                    Active
                </p>

                <p
                    class="mt-2 text-2xl font-semibold tabular-nums text-emerald-600 dark:text-emerald-400"
                >
                    {{ stats.active }}
                </p>
            </div>

            <div
                class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-navy-800"
            >
                <p
                    class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-navy-300"
                >
                    Inactive
                </p>

                <p
                    class="mt-2 text-2xl font-semibold tabular-nums text-slate-600 dark:text-navy-200"
                >
                    {{ stats.inactive }}
                </p>
            </div>
        </div>

        <div class="space-y-4">
            <!-- Toolbar -->
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div v-if="!bulkMode" class="w-full sm:max-w-md">
                    <div class="relative">
                        <svg
                            class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-4-4" />
                        </svg>

                        <input
                            v-model="search"
                            placeholder="Search courier, region or pickup center..."
                            class="form-input w-full rounded-lg border border-slate-200 bg-white py-2.5 pl-10 pr-3.5 text-sm dark:border-navy-450 dark:bg-navy-800"
                        />
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:ml-auto">
                    <button
                        v-if="!bulkMode && points.length > 0"
                        type="button"
                        class="btn border border-slate-200 bg-white font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:bg-navy-800 dark:text-navy-100 dark:hover:bg-navy-700"
                        @click="enterBulk"
                    >
                        Bulk edit
                    </button>

                    <button
                        v-if="!bulkMode"
                        type="button"
                        class="btn bg-primary font-medium text-white hover:bg-primary-focus dark:bg-accent dark:hover:bg-accent-focus"
                        @click="openCreateModal"
                    >
                        <span class="mr-1.5 text-lg leading-none">+</span>
                        Add pickup point
                    </button>
                </div>
            </div>

            <!-- Bulk editor -->
            <div
                v-if="bulkMode"
                class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-navy-800 sm:p-5"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2
                            class="font-semibold text-slate-800 dark:text-white"
                        >
                            Bulk update pickup points
                        </h2>

                        <p
                            class="mt-1 text-xs text-slate-500 dark:text-navy-300"
                        >
                            Update fees and availability for the pickup points
                            currently displayed.
                        </p>
                    </div>

                    <button
                        type="button"
                        class="text-sm font-medium text-slate-500 hover:text-slate-800 dark:text-navy-300 dark:hover:text-white"
                        @click="cancelBulk"
                    >
                        Cancel
                    </button>
                </div>

                <div class="mt-4 flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-44">
                        <label
                            class="text-xs font-medium text-slate-600 dark:text-navy-200"
                        >
                            Set all fees (KES)
                        </label>

                        <input
                            v-model.number="bulkFee"
                            type="number"
                            min="0"
                            step="0.01"
                            class="form-input mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm dark:border-navy-450 dark:bg-navy-900"
                        />
                    </div>

                    <button
                        type="button"
                        class="btn border border-slate-200 bg-slate-50 font-medium text-slate-700 hover:bg-slate-100 dark:border-slate-600 dark:bg-navy-700 dark:text-navy-100 dark:hover:bg-navy-600"
                        @click="applyBulkFee"
                    >
                        Apply fee to all
                    </button>

                    <button
                        type="button"
                        class="btn ml-auto bg-primary font-medium text-white hover:bg-primary-focus dark:bg-accent dark:hover:bg-accent-focus"
                        :disabled="bulkForm.processing"
                        @click="saveBulk"
                    >
                        {{
                            bulkForm.processing
                                ? "Saving..."
                                : "Save all changes"
                        }}
                    </button>
                </div>

                <p
                    v-if="bulkForm.errors.points"
                    class="mt-2 text-xs text-error"
                >
                    {{ bulkForm.errors.points }}
                </p>
            </div>

            <!-- Pickup points table -->
            <div
                class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-navy-800"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 dark:border-slate-700 sm:px-5"
                >
                    <div>
                        <h2
                            class="text-sm font-semibold text-slate-800 dark:text-white"
                        >
                            Pickup locations
                        </h2>

                        <p
                            class="mt-0.5 text-xs text-slate-500 dark:text-navy-300"
                        >
                            {{ points.length }} pickup
                            {{ points.length === 1 ? "point" : "points" }}
                            displayed
                        </p>
                    </div>

                    <span
                        v-if="bulkMode"
                        class="rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary dark:bg-primary/15 dark:text-accent"
                    >
                        Bulk editing
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr
                                class="border-b border-slate-150 bg-primary/[0.025] text-2xs uppercase tracking-wider text-slate-500 dark:border-slate-700 dark:bg-primary/[0.04] dark:text-navy-300"
                            >
                                <th
                                    class="whitespace-nowrap px-4 py-4 font-bold"
                                >
                                    Courier / Region
                                </th>

                                <th
                                    class="whitespace-nowrap px-4 py-4 font-bold"
                                >
                                    Pickup center
                                </th>

                                <th class="min-w-56 px-4 py-4 font-bold">
                                    Location
                                </th>

                                <th
                                    class="whitespace-nowrap px-4 py-4 font-bold"
                                >
                                    Fee (KES)
                                </th>

                                <th
                                    class="whitespace-nowrap px-4 py-4 font-bold"
                                >
                                    Status
                                </th>

                                <th
                                    class="whitespace-nowrap px-4 py-4 text-right font-bold"
                                >
                                    Actions
                                </th>
                            </tr>
                        </thead>

                        <tbody
                            class="divide-y divide-slate-100 dark:divide-slate-700"
                        >
                            <tr
                                v-for="point in points.data"
                                :key="point?.id"
                                class="transition-colors hover:bg-primary/[0.025] dark:hover:bg-primary/[0.05]"
                            >
                                <!-- Courier / region -->
                                <td class="px-4 py-4">
                                    <p
                                        class="font-semibold text-slate-800 dark:text-navy-100"
                                    >
                                        {{ point?.courier }}
                                    </p>

                                    <p
                                        class="mt-1 text-xs text-slate-500 dark:text-navy-300"
                                    >
                                        {{ point?.region }}
                                    </p>
                                </td>

                                <!-- Pickup center -->
                                <td class="px-4 py-4">
                                    <p
                                        class="font-medium text-slate-800 dark:text-navy-100"
                                    >
                                        {{ point?.center }}
                                    </p>

                                    <p
                                        class="mt-1 text-xs text-slate-500 dark:text-navy-300"
                                    >
                                        {{ point?.customer_addresses_count }}
                                        saved customer
                                        {{
                                            point?.customer_addresses_count ===
                                            1
                                                ? "address"
                                                : "addresses"
                                        }}
                                    </p>
                                </td>

                                <!-- Location -->
                                <td class="px-4 py-4">
                                    <p
                                        class="text-slate-700 dark:text-navy-100"
                                    >
                                        {{ point?.street || "Not provided" }}
                                    </p>

                                    <p
                                        v-if="point?.direction_tip"
                                        class="mt-1 text-xs text-slate-500 dark:text-navy-300"
                                    >
                                        {{ point?.direction_tip }}
                                    </p>
                                </td>

                                <!-- Fee -->
                                <td
                                    class="whitespace-nowrap px-4 py-4 font-semibold tabular-nums text-slate-800 dark:text-navy-100"
                                >
                                    <template v-if="bulkMode">
                                        <input
                                            v-if="
                                                bulkRowIndex(point?.id) !== -1
                                            "
                                            v-model.number="
                                                bulkForm.points[
                                                    bulkRowIndex(point?.id)
                                                ].fee
                                            "
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            class="form-input w-28 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm dark:border-navy-500 dark:bg-navy-900"
                                        />
                                    </template>

                                    <template v-else>
                                        {{ formatFee(point?.fee) }}
                                    </template>
                                </td>

                                <!-- Status -->
                                <td class="whitespace-nowrap px-4 py-4">
                                    <template v-if="bulkMode">
                                        <label
                                            v-if="
                                                bulkRowIndex(point?.id) !== -1
                                            "
                                            class="inline-flex cursor-pointer items-center gap-2.5"
                                        >
                                            <input
                                                v-model="
                                                    bulkForm.points[
                                                        bulkRowIndex(point?.id)
                                                    ].is_active
                                                "
                                                type="checkbox"
                                                :true-value="true"
                                                :false-value="false"
                                                class="peer sr-only"
                                            />

                                            <span
                                                class="relative h-5 w-9 rounded-full bg-slate-300 transition-colors peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-primary/30 dark:bg-navy-500"
                                            >
                                                <span
                                                    class="absolute left-0.5 top-0.5 size-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                                ></span>
                                            </span>

                                            <span
                                                class="text-xs font-medium text-slate-600 dark:text-navy-200"
                                            >
                                                {{
                                                    bulkForm.points[
                                                        bulkRowIndex(point?.id)
                                                    ].is_active
                                                        ? "Active"
                                                        : "Inactive"
                                                }}
                                            </span>
                                        </label>
                                    </template>

                                    <template v-else>
                                        <span
                                            :class="
                                                point?.is_active
                                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'
                                                    : 'bg-slate-100 text-slate-600 dark:bg-navy-600 dark:text-navy-200'
                                            "
                                            class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                                        >
                                            {{
                                                point?.is_active
                                                    ? "Active"
                                                    : "Inactive"
                                            }}
                                        </span>
                                    </template>
                                </td>

                                <!-- Actions -->
                                <td
                                    class="whitespace-nowrap px-4 py-4 text-right"
                                >
                                    <template v-if="bulkMode">
                                        <span
                                            class="text-xs text-slate-400 dark:text-navy-400"
                                        >
                                            Bulk mode
                                        </span>
                                    </template>

                                    <template v-else>
                                        <div
                                            class="inline-flex items-center justify-end gap-3"
                                        >
                                            <button
                                                type="button"
                                                class="text-xs font-semibold text-primary hover:underline dark:text-accent"
                                                @click="openEditModal(point)"
                                            >
                                                Edit
                                            </button>

                                            <button
                                                type="button"
                                                class="text-xs font-medium text-slate-500 hover:underline dark:text-navy-300"
                                                @click="togglePoint(point)"
                                            >
                                                {{
                                                    point?.is_active
                                                        ? "Deactivate"
                                                        : "Activate"
                                                }}
                                            </button>

                                            <button
                                                type="button"
                                                class="text-xs font-medium text-error hover:underline"
                                                @click="destroyPoint(point)"
                                            >
                                                Delete
                                            </button>
                                        </div>
                                    </template>
                                </td>
                            </tr>

                            <!-- Empty state -->
                            <tr v-if="points.data.length === 0">
                                <td colspan="6" class="px-5 py-14 text-center">
                                    <div
                                        class="mx-auto flex size-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400 dark:bg-navy-700 dark:text-navy-300"
                                    >
                                        <svg
                                            class="size-6"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                        >
                                            <path
                                                d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9Z"
                                            />
                                            <path
                                                d="M3.5 7.5 12 12l8.5-4.5M12 12v9"
                                            />
                                        </svg>
                                    </div>

                                    <p
                                        class="mt-3 font-medium text-slate-700 dark:text-navy-100"
                                    >
                                        No pickup points found.
                                    </p>

                                    <p
                                        class="mt-1 text-xs text-slate-500 dark:text-navy-300"
                                    >
                                        Add a pickup point or adjust your
                                        search.
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <Pagination :paginator="points" />
            </div>
        </div>
    </div>

    <!-- Create / Edit modal -->
    <Teleport to="body">
        <div
            v-if="showPointModal"
            class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-3 backdrop-blur-[2px] sm:p-5"
            @click.self="closePointModal"
        >
            <div
                class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-navy-800"
                role="dialog"
                aria-modal="true"
                :aria-labelledby="'shipping-point-modal-title'"
            >
                <!-- Modal header -->
                <div
                    class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 dark:border-slate-700 sm:px-6"
                >
                    <div>
                        <h2
                            id="shipping-point-modal-title"
                            class="text-lg font-semibold text-slate-800 dark:text-white"
                        >
                            {{
                                modalMode === "create"
                                    ? "Add pickup point"
                                    : "Edit pickup point"
                            }}
                        </h2>

                        <p
                            class="mt-1 text-xs text-slate-500 dark:text-navy-300"
                        >
                            {{
                                modalMode === "create"
                                    ? "Add a courier collection location and configure its shipping fee."
                                    : "Update the pickup location details, fee and availability."
                            }}
                        </p>
                    </div>

                    <button
                        type="button"
                        :disabled="pointForm.processing"
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 disabled:opacity-50 dark:hover:bg-navy-700 dark:hover:text-white"
                        aria-label="Close modal"
                        @click="closePointModal"
                    >
                        <svg
                            class="size-5"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path d="m18 6-12 12M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal form -->
                <form @submit.prevent="submitPointForm">
                    <div
                        class="max-h-[70vh] space-y-5 overflow-y-auto px-5 py-5 sm:px-6"
                    >
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <!-- Courier -->
                            <div>
                                <label
                                    class="text-sm font-medium text-slate-700 dark:text-navy-100"
                                >
                                    Courier
                                    <span class="text-error">*</span>
                                </label>

                                <input
                                    v-model="pointForm.courier"
                                    type="text"
                                    placeholder="e.g. G4S"
                                    class="form-input mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm dark:border-navy-450 dark:bg-navy-900"
                                />

                                <p
                                    v-if="pointForm.errors.courier"
                                    class="mt-1 text-xs text-error"
                                >
                                    {{ pointForm.errors.courier }}
                                </p>
                            </div>

                            <!-- Region -->
                            <div>
                                <label
                                    class="text-sm font-medium text-slate-700 dark:text-navy-100"
                                >
                                    Region
                                    <span class="text-error">*</span>
                                </label>

                                <input
                                    v-model="pointForm.region"
                                    type="text"
                                    placeholder="e.g. Nairobi Region"
                                    class="form-input mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm dark:border-navy-450 dark:bg-navy-900"
                                />

                                <p
                                    v-if="pointForm.errors.region"
                                    class="mt-1 text-xs text-error"
                                >
                                    {{ pointForm.errors.region }}
                                </p>
                            </div>

                            <!-- Pickup center -->
                            <div class="sm:col-span-2">
                                <label
                                    class="text-sm font-medium text-slate-700 dark:text-navy-100"
                                >
                                    Pickup center
                                    <span class="text-error">*</span>
                                </label>

                                <input
                                    v-model="pointForm.center"
                                    type="text"
                                    placeholder="e.g. Airport JKIA, Nairobi"
                                    class="form-input mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm dark:border-navy-450 dark:bg-navy-900"
                                />

                                <p
                                    v-if="pointForm.errors.center"
                                    class="mt-1 text-xs text-error"
                                >
                                    {{ pointForm.errors.center }}
                                </p>
                            </div>

                            <!-- Street -->
                            <div class="sm:col-span-2">
                                <label
                                    class="text-sm font-medium text-slate-700 dark:text-navy-100"
                                >
                                    Street / physical location
                                    <span class="text-error">*</span>
                                </label>

                                <input
                                    v-model="pointForm.street"
                                    type="text"
                                    placeholder="e.g. Cargo Road, ABC Total Petrol Station"
                                    class="form-input mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm dark:border-navy-450 dark:bg-navy-900"
                                />

                                <p
                                    v-if="pointForm.errors.street"
                                    class="mt-1 text-xs text-error"
                                >
                                    {{ pointForm.errors.street }}
                                </p>
                            </div>

                            <!-- Direction tip -->
                            <div class="sm:col-span-2">
                                <label
                                    class="text-sm font-medium text-slate-700 dark:text-navy-100"
                                >
                                    Direction tip
                                    <span class="font-normal text-slate-400">
                                        (optional)
                                    </span>
                                </label>

                                <input
                                    v-model="pointForm.direction_tip"
                                    type="text"
                                    placeholder="e.g. Outside Cargo Center"
                                    class="form-input mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm dark:border-navy-450 dark:bg-navy-900"
                                />

                                <p
                                    v-if="pointForm.errors.direction_tip"
                                    class="mt-1 text-xs text-error"
                                >
                                    {{ pointForm.errors.direction_tip }}
                                </p>
                            </div>

                            <!-- Fee -->
                            <div>
                                <label
                                    class="text-sm font-medium text-slate-700 dark:text-navy-100"
                                >
                                    Shipping fee (KES)
                                    <span class="text-error">*</span>
                                </label>

                                <input
                                    v-model.number="pointForm.fee"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    class="form-input mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm dark:border-navy-450 dark:bg-navy-900"
                                />

                                <p
                                    v-if="pointForm.errors.fee"
                                    class="mt-1 text-xs text-error"
                                >
                                    {{ pointForm.errors.fee }}
                                </p>
                            </div>

                            <!-- Availability -->
                            <div>
                                <label
                                    class="text-sm font-medium text-slate-700 dark:text-navy-100"
                                >
                                    Availability
                                </label>

                                <label
                                    class="mt-1.5 flex min-h-[42px] cursor-pointer items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 dark:border-slate-600 dark:bg-navy-900"
                                >
                                    <span>
                                        <span
                                            class="block text-sm font-medium text-slate-700 dark:text-navy-100"
                                        >
                                            {{
                                                pointForm.is_active
                                                    ? "Active"
                                                    : "Inactive"
                                            }}
                                        </span>

                                        <span
                                            class="mt-0.5 block text-xs text-slate-500 dark:text-navy-300"
                                        >
                                            Available during checkout
                                        </span>
                                    </span>

                                    <input
                                        v-model="pointForm.is_active"
                                        type="checkbox"
                                        :true-value="true"
                                        :false-value="false"
                                        class="peer sr-only"
                                    />

                                    <span
                                        class="relative h-5 w-9 shrink-0 rounded-full bg-slate-300 transition-colors peer-checked:bg-emerald-500 peer-focus-visible:ring-2 peer-focus-visible:ring-primary/30 dark:bg-navy-500"
                                    >
                                        <span
                                            class="absolute left-0.5 top-0.5 size-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                        ></span>
                                    </span>
                                </label>

                                <p
                                    v-if="pointForm.errors.is_active"
                                    class="mt-1 text-xs text-error"
                                >
                                    {{ pointForm.errors.is_active }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Modal footer -->
                    <div
                        class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-4 dark:border-slate-700 dark:bg-navy-900/50 sm:flex-row sm:justify-end sm:px-6"
                    >
                        <button
                            type="button"
                            :disabled="pointForm.processing"
                            class="btn border border-slate-200 bg-white font-medium text-slate-700 hover:bg-slate-100 disabled:opacity-50 dark:border-slate-600 dark:bg-navy-700 dark:text-navy-100 dark:hover:bg-navy-600"
                            @click="closePointModal"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            :disabled="pointForm.processing"
                            class="btn bg-primary font-medium text-white hover:bg-primary-focus disabled:cursor-not-allowed disabled:opacity-60 dark:bg-accent dark:hover:bg-accent-focus"
                        >
                            {{
                                pointForm.processing
                                    ? "Saving..."
                                    : modalMode === "create"
                                      ? "Add pickup point"
                                      : "Save changes"
                            }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>

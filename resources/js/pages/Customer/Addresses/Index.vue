<script setup lang="ts">
import { Head, router, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import type { PageProps } from "@/types";
import StorefrontLayout from "@/layouts/StorefrontLayout.vue";

interface ShippingPoint {
    id: string;
    courier: string;
    region: string;
    center: string;
    street: string;
    direction_tip: string | null;
    fee: string | number;
}

interface Address {
    id: string;
    shipping_point_id: string;
    label: string | null;
    is_default: boolean;
    shipping_point: ShippingPoint | null;
}

const props = defineProps<
    PageProps & {
        addresses: Address[];
        shippingPoints: ShippingPoint[];
    }
>();

const editingId = ref<string | null>(null);

const form = useForm({
    shipping_point_id: "",
    label: "",
    is_default: false,
});

const selectedPoint = () =>
    props.shippingPoints.find((point) => point.id === form.shipping_point_id);

function startNew() {
    editingId.value = "new";

    form.reset();
    form.clearErrors();

    form.is_default = props.addresses.length === 0;
}

function startEdit(address: Address) {
    editingId.value = address.id;

    form.shipping_point_id = address.shipping_point_id;
    form.label = address.label ?? "";
    form.is_default = address.is_default;

    form.clearErrors();
}

function cancel() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
}

function submit() {
    if (editingId.value === "new") {
        form.post("/customer/addresses", {
            preserveScroll: true,
            onSuccess: () => cancel(),
        });

        return;
    }

    if (editingId.value) {
        form.patch(`/customer/addresses/${editingId.value}`, {
            preserveScroll: true,
            onSuccess: () => cancel(),
        });
    }
}

function destroy(address: Address) {
    const label =
        address.label ?? address.shipping_point?.center ?? "this address";

    if (!confirm(`Delete "${label}"?`)) {
        return;
    }

    router.delete(`/customer/addresses/${address.id}`, {
        preserveScroll: true,
    });
}

function setDefault(address: Address) {
    router.patch(
        `/customer/addresses/${address.id}/default`,
        {},
        {
            preserveScroll: true,
        },
    );
}

function formatMoney(amount: string | number) {
    return new Intl.NumberFormat("en-KE", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(amount) || 0);
}
</script>

<template>
    <Head title="My Addresses" />

    <div class="mx-auto max-w-4xl px-4 py-8">
        <!-- Header -->
        <div
            class="flex flex-col gap-4 border-b border-slate-150 pb-6 dark:border-navy-600 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold text-slate-800 dark:text-navy-50">
                    My Addresses
                </h1>

                <p class="mt-1 text-sm text-slate-400 dark:text-navy-300">
                    Manage your courier pickup points
                </p>
            </div>

            <button
                v-if="editingId === null"
                type="button"
                class="btn bg-primary font-medium text-white hover:bg-primary-focus dark:bg-accent dark:hover:bg-accent-focus"
                @click="startNew"
            >
                <span class="mr-2">+</span>
                Add address
            </button>
        </div>

        <!-- Address form -->
        <div v-if="editingId !== null" class="card mt-6 p-6 dark:bg-navy-750">
            <div class="border-b border-slate-150 pb-4 dark:border-navy-600">
                <h2
                    class="text-base font-semibold text-slate-800 dark:text-navy-50"
                >
                    {{
                        editingId === "new" ? "Add New Address" : "Edit Address"
                    }}
                </h2>

                <p class="mt-1 text-xs text-slate-400 dark:text-navy-300">
                    Select a courier pickup point.
                </p>
            </div>

            <form class="mt-5 space-y-4" @submit.prevent="submit">
                <!-- Pickup point -->
                <div>
                    <label
                        class="text-xs+ font-medium text-slate-600 dark:text-navy-200"
                    >
                        Courier pickup point
                    </label>

                    <select
                        v-model="form.shipping_point_id"
                        required
                        class="form-select mt-1.5 w-full rounded-lg bg-slate-150 px-3 py-2.5 text-slate-700 ring-primary/50 focus:ring-3 dark:bg-navy-900/90 dark:text-navy-100 dark:ring-accent/50"
                    >
                        <option value="">Select a pickup point…</option>

                        <option
                            v-for="point in shippingPoints"
                            :key="point.id"
                            :value="point.id"
                        >
                            {{ point.courier }} — {{ point.region }} —
                            {{ point.center }} (KES
                            {{ formatMoney(point.fee) }})
                        </option>
                    </select>

                    <p
                        v-if="form.errors.shipping_point_id"
                        class="mt-1 text-xs text-error"
                    >
                        {{ form.errors.shipping_point_id }}
                    </p>
                </div>

                <!-- Selected pickup point details -->
                <div
                    v-if="selectedPoint()"
                    class="rounded-lg border border-primary/20 bg-primary/5 p-4 dark:border-accent/20 dark:bg-accent/5"
                >
                    <p
                        class="text-sm font-semibold text-slate-800 dark:text-navy-50"
                    >
                        {{ selectedPoint()?.courier }} —
                        {{ selectedPoint()?.center }}
                    </p>

                    <p class="mt-1 text-sm text-slate-600 dark:text-navy-200">
                        {{ selectedPoint()?.region }}
                    </p>

                    <p class="mt-1 text-sm text-slate-500 dark:text-navy-300">
                        {{ selectedPoint()?.street }}
                    </p>

                    <p
                        v-if="selectedPoint()?.direction_tip"
                        class="mt-1 text-xs text-slate-400 dark:text-navy-300"
                    >
                        {{ selectedPoint()?.direction_tip }}
                    </p>

                    <p
                        class="mt-3 text-sm font-semibold text-slate-800 dark:text-navy-50"
                    >
                        Shipping fee: KES
                        {{ formatMoney(selectedPoint()!.fee) }}
                    </p>
                </div>

                <!-- Address label -->
                <div>
                    <label
                        class="text-xs+ font-medium text-slate-600 dark:text-navy-200"
                    >
                        Address label (optional)
                    </label>

                    <input
                        v-model="form.label"
                        placeholder="e.g. Home, Office"
                        class="form-input mt-1.5 w-full rounded-lg bg-slate-150 px-3 py-2.5 text-slate-700 dark:bg-navy-900/90 dark:text-navy-100"
                    />

                    <p v-if="form.errors.label" class="mt-1 text-xs text-error">
                        {{ form.errors.label }}
                    </p>
                </div>

                <!-- Default address -->
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <input
                        v-model="form.is_default"
                        type="checkbox"
                        class="form-checkbox size-4 rounded border-slate-400/70 text-primary dark:border-navy-500 dark:bg-navy-900 dark:text-accent"
                    />

                    <span class="text-sm text-slate-600 dark:text-navy-300">
                        Set as default address
                    </span>
                </label>

                <!-- Actions -->
                <div
                    class="flex flex-wrap gap-3 border-t border-slate-150 pt-4 dark:border-navy-600"
                >
                    <button
                        type="submit"
                        :disabled="form.processing || !form.shipping_point_id"
                        class="btn bg-primary font-medium text-white hover:bg-primary-focus disabled:opacity-50 dark:bg-accent dark:hover:bg-accent-focus"
                    >
                        {{ form.processing ? "Saving…" : "Save address" }}
                    </button>

                    <button
                        type="button"
                        class="btn border border-slate-300 font-medium text-slate-700 hover:bg-slate-100 dark:border-navy-450 dark:text-navy-100 dark:hover:bg-navy-600"
                        @click="cancel"
                    >
                        Cancel
                    </button>
                </div>
            </form>
        </div>

        <!-- Saved addresses -->
        <div class="mt-6 space-y-4">
            <div
                v-for="address in addresses"
                :key="address.id"
                class="card p-5 transition-all hover:shadow-lg dark:bg-navy-750"
                :class="
                    address.is_default
                        ? 'border-2 border-primary dark:border-accent'
                        : 'border border-slate-150 dark:border-navy-600'
                "
            >
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="min-w-0 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3
                                class="text-base font-semibold text-slate-800 dark:text-navy-50"
                            >
                                {{ address.label ?? "Saved pickup point" }}
                            </h3>

                            <span
                                v-if="address.is_default"
                                class="rounded-full bg-success/10 px-2.5 py-1 text-xs font-semibold text-success"
                            >
                                Default
                            </span>

                            <span
                                v-if="!address.shipping_point?.id"
                                class="rounded-full bg-error/10 px-2.5 py-1 text-xs font-semibold text-error"
                            >
                                Pickup point unavailable
                            </span>
                        </div>

                        <template v-if="address.shipping_point">
                            <p
                                class="text-sm font-semibold text-slate-700 dark:text-navy-100"
                            >
                                {{ address.shipping_point.courier }} —
                                {{ address.shipping_point.center }}
                            </p>

                            <p
                                class="text-sm text-slate-500 dark:text-navy-300"
                            >
                                {{ address.shipping_point.region }} —
                                {{ address.shipping_point.street }}
                            </p>

                            <p
                                v-if="address.shipping_point.direction_tip"
                                class="text-xs text-slate-400 dark:text-navy-300"
                            >
                                {{ address.shipping_point.direction_tip }}
                            </p>

                            <p
                                class="text-xs font-semibold text-slate-600 dark:text-navy-200"
                            >
                                Current fee: KES
                                {{ formatMoney(address.shipping_point.fee) }}
                            </p>
                        </template>
                    </div>

                    <!-- Address actions -->
                    <div
                        class="flex flex-wrap items-center gap-2 border-t border-slate-150 pt-3 text-xs dark:border-navy-600 sm:flex-col sm:items-end sm:border-0 sm:pt-0"
                    >
                        <button
                            type="button"
                            class="rounded-full bg-primary/10 px-3 py-1.5 font-semibold text-primary dark:bg-accent-light/15 dark:text-accent-light"
                            @click="startEdit(address)"
                        >
                            Edit
                        </button>

                        <button
                            v-if="!address.is_default"
                            type="button"
                            class="rounded-full bg-warning/10 px-3 py-1.5 font-semibold text-warning"
                            @click="setDefault(address)"
                        >
                            Set default
                        </button>

                        <button
                            type="button"
                            class="rounded-full bg-error/10 px-3 py-1.5 font-semibold text-error"
                            @click="destroy(address)"
                        >
                            Delete
                        </button>
                    </div>
                </div>
            </div>

            <!-- Empty state -->
            <div
                v-if="addresses.length === 0 && editingId === null"
                class="card px-6 py-12 text-center text-slate-400 dark:bg-navy-750 dark:text-navy-300"
            >
                <div class="mb-3 text-4xl">📍</div>

                <p
                    class="text-base font-medium text-slate-600 dark:text-navy-200"
                >
                    No saved addresses yet
                </p>

                <p class="mt-1 text-sm">
                    Add a courier pickup point to make future checkouts faster.
                </p>
            </div>
        </div>
    </div>
</template>

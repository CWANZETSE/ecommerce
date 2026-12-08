<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import type { PageProps } from "@/types";
import StorefrontLayout from "@/layouts/StorefrontLayout.vue";
import { customer_checkout_store } from "@/routes";
import PaySVG from "@/components/SVG/paySVG.vue";
import ShippingSVG from "@/components/SVG/shippingSVG.vue";

interface ShippingPoint {
    id: string;
    courier: string;
    region: string;
    center: string;
    street: string;
    direction_tip: string | null;
    fee: string | number;
}

interface CartLine {
    id: string;
    quantity: number;
    variation_id: string;
    sku: string;
    unit_price: string;
    line_total: string;
    stock_quantity: number;
    product: {
        id: string;
        name: string;
        slug: string;
        primary_image_url: string | null;
    };
    attributes: { name: string; value: string }[];
}

interface CartPayload {
    items: CartLine[];
    subtotal: string;
    discount: string;
    coupon_code: string | null;
    item_count: number;
}

interface SavedAddress {
    id: string;
    shipping_point_id: string;
    label: string | null;
    recipient_name: string;
    phone: string;
    instructions: string | null;
    is_default: boolean;
    shipping_point: (ShippingPoint & { is_active: boolean }) | null;
}

interface UserSummary {
    name: string;
    email: string;
    phone: string | null;
}

interface Props extends PageProps {
    cart: CartPayload;
    shippingPoints: ShippingPoint[];
    user: UserSummary | null;
    addresses: SavedAddress[];
}

const props = defineProps<Props>();

type AddressMode = "saved" | "new";

const addressMode = ref<AddressMode>(
    props.addresses.some((address) => address.shipping_point?.is_active)
        ? "saved"
        : "new",
);

const selectedAddressId = ref<string | null>(null);

const availableAddresses = computed(() =>
    props.addresses.filter(
        (address) => address.shipping_point?.is_active === true,
    ),
);

const selectedAddress = computed(
    () =>
        availableAddresses.value.find(
            (address) => address.id === selectedAddressId.value,
        ) ?? null,
);

const form = useForm({
    name: props.user?.name ?? "",
    email: props.user?.email ?? "",
    phone: props.user?.phone ?? "",
    shipping_point_id: "",
    instructions: "",
    save_address: false,
    address_label: "",
    idempotency_key: crypto.randomUUID(),
});

if (availableAddresses.value.length > 0) {
    const defaultAddress =
        availableAddresses.value.find((address) => address.is_default) ??
        availableAddresses.value[0];

    selectedAddressId.value = defaultAddress.id;
}

const selectedShippingPoint = computed(
    () =>
        props.shippingPoints.find(
            (point) => point.id === form.shipping_point_id,
        ) ?? null,
);

/*
|--------------------------------------------------------------------------
| Saved address selection
|--------------------------------------------------------------------------
*/

watch(
    [addressMode, selectedAddressId],
    () => {
        if (addressMode.value !== "saved" || !selectedAddress.value) {
            return;
        }

        const address = selectedAddress.value;

        form.name = props.user?.name ?? "";
        form.phone = props.user?.phone;
        form.shipping_point_id = address.shipping_point_id;
        form.instructions = address.instructions ?? "";
        form.save_address = false;
        form.address_label = address.label ?? "";
    },
    { immediate: true },
);

function switchToNew() {
    addressMode.value = "new";

    form.shipping_point_id = "";
    form.instructions = "";
    form.save_address = false;
    form.address_label = "";

    form.name = props.user?.name ?? "";
    form.phone = props.user?.phone ?? "";
}

function switchToSaved() {
    if (!availableAddresses.value.length) return;

    addressMode.value = "saved";

    if (!selectedAddressId.value) {
        selectedAddressId.value = availableAddresses.value[0].id;
    }
}

/*
|--------------------------------------------------------------------------
| Totals
|--------------------------------------------------------------------------
*/

const shippingFee = computed(() =>
    selectedShippingPoint.value ? Number(selectedShippingPoint.value.fee) : 0,
);

const grandTotal = computed(() => {
    const subtotal = Number(props.cart.subtotal);
    const discount = Number(props.cart.discount);

    return Math.max(0, subtotal - discount + shippingFee.value).toFixed(2);
});

const hasDiscount = computed(() => Number(props.cart.discount) > 0);

/*
|--------------------------------------------------------------------------
| Submit checkout
|--------------------------------------------------------------------------
*/

function submit() {
    form.post(customer_checkout_store.url(), {
        preserveScroll: true,
        onError: () => {
            // Keep the entered checkout information available for correction.
        },
    });
}

function formatMoney(amount: string | number) {
    return new Intl.NumberFormat("en-KE", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(amount) || 0);
}
</script>

<template>
    <Head title="Checkout" />

    <div class="mx-auto max-w-5xl px-4 py-8">
        <!-- Header -->
        <div
            class="flex flex-col gap-4 border-b border-slate-150 pb-6 dark:border-navy-600 md:flex-row md:items-center md:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold text-slate-800 dark:text-navy-50">
                    Checkout
                </h1>
                <p class="mt-1 text-sm text-slate-400 dark:text-navy-300">
                    Confirm your pickup point and securely pay via M-Pesa.
                </p>
            </div>

            <Link
                href="/cart"
                class="btn bg-primary/10 font-medium text-primary hover:bg-primary/20 dark:bg-accent-light/10 dark:text-accent-light dark:hover:bg-accent-light/20"
            >
                ← Back to cart
            </Link>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-5">
            <!-- Checkout form -->
            <form class="space-y-6 lg:col-span-3" @submit.prevent="submit">
                <!-- Contact and payment -->
                <section
                    class="card border border-slate-150 p-5 dark:border-navy-600 dark:bg-navy-750"
                >
                    <div
                        class="flex items-center gap-3 border-b border-slate-150 pb-4 dark:border-navy-600"
                    >
                        <div
                            class="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary dark:bg-accent-light/10 dark:text-accent-light"
                        >
                            <PaySVG />
                        </div>
                        <div>
                            <h2
                                class="text-base font-semibold text-slate-800 dark:text-navy-50"
                            >
                                Contact & Payment Details
                            </h2>
                            <p
                                class="text-xs text-slate-400 dark:text-navy-300"
                            >
                                Your details and the phone receiving the M-Pesa
                                prompt.
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label
                                class="text-xs+ font-medium text-slate-600 dark:text-navy-200"
                            >
                                Recipient full name
                            </label>
                            <input
                                v-model="form.name"
                                type="text"
                                disabled
                                maxlength="255"
                                placeholder="Enter full name"
                                class="form-input mt-1.5 w-full rounded-lg bg-slate-150 px-3 py-2.5 text-slate-700 placeholder:text-slate-400 dark:bg-navy-900/90 dark:text-navy-100 cusror-not-allowed"
                            />
                            <p
                                v-if="form.errors.name"
                                class="mt-1 text-xs text-error"
                            >
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-xs+ font-medium text-slate-600 dark:text-navy-200"
                            >
                                Email address
                            </label>
                            <input
                                v-model="form.email"
                                type="email"
                                disabled
                                maxlength="255"
                                placeholder="you@example.com"
                                class="form-input mt-1.5 w-full rounded-lg bg-slate-150 px-3 py-2.5 text-slate-700 placeholder:text-slate-400 dark:bg-navy-900/90 dark:text-navy-100 cursor-not-allowed"
                            />
                            <p
                                v-if="form.errors.email"
                                class="mt-1 text-xs text-error"
                            >
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-xs+ font-medium text-slate-600 dark:text-navy-200"
                            >
                                M-Pesa phone number
                                <span class="text-error">*</span>
                            </label>
                            <input
                                v-model="form.phone"
                                type="tel"
                                required
                                maxlength="20"
                                placeholder="0712345678"
                                class="form-input mt-1.5 w-full rounded-lg border border-slate-300 bg-transparent px-3 py-2.5 placeholder:text-slate-400/70 dark:border-navy-450 dark:text-navy-100"
                            />
                            <p
                                class="mt-1 text-xs text-slate-400 dark:text-navy-300"
                            >
                                The STK Push payment prompt will be sent to this
                                number.
                            </p>
                            <p
                                v-if="form.errors.phone"
                                class="mt-1 text-xs text-error"
                            >
                                {{ form.errors.phone }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Pickup point -->
                <section
                    class="card border border-slate-150 p-5 dark:border-navy-600 dark:bg-navy-750"
                >
                    <div
                        class="flex flex-col gap-3 border-b border-slate-150 pb-4 dark:border-navy-600 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary dark:bg-accent-light/10 dark:text-accent-light"
                            >
                                <ShippingSVG />
                            </div>
                            <div>
                                <h2
                                    class="text-base font-semibold text-slate-800 dark:text-navy-50"
                                >
                                    Courier Pickup Point
                                </h2>
                                <p
                                    class="text-xs text-slate-400 dark:text-navy-300"
                                >
                                    Choose where you will collect your order.
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="availableAddresses.length"
                            class="flex flex-wrap gap-2"
                        >
                            <button
                                type="button"
                                class="rounded-lg px-3 py-2 text-xs font-medium"
                                :class="
                                    addressMode === 'saved'
                                        ? 'bg-primary/10 text-primary dark:bg-accent-light/10 dark:text-accent-light'
                                        : 'border border-slate-300 text-slate-600 dark:border-navy-500 dark:text-navy-200'
                                "
                                @click="switchToSaved"
                            >
                                Saved addresses
                            </button>

                            <button
                                type="button"
                                class="rounded-lg px-3 py-2 text-xs font-medium"
                                :class="
                                    addressMode === 'new'
                                        ? 'bg-primary/10 text-primary dark:bg-accent-light/10 dark:text-accent-light'
                                        : 'border border-slate-300 text-slate-600 dark:border-navy-500 dark:text-navy-200'
                                "
                                @click="switchToNew"
                            >
                                New address
                            </button>
                        </div>
                    </div>

                    <!-- Saved addresses -->
                    <div
                        v-if="
                            addressMode === 'saved' && availableAddresses.length
                        "
                        class="mt-4 space-y-3"
                    >
                        <label
                            v-for="address in availableAddresses"
                            :key="address.id"
                            class="flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition-colors"
                            :class="
                                selectedAddressId === address.id
                                    ? 'border-primary bg-primary/5 dark:border-accent dark:bg-accent/10'
                                    : 'border-slate-150 hover:bg-slate-50 dark:border-navy-600 dark:hover:bg-navy-900/50'
                            "
                        >
                            <input
                                v-model="selectedAddressId"
                                type="radio"
                                :value="address.id"
                                class="mt-1 form-radio text-primary dark:text-accent"
                            />

                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p
                                        class="font-semibold text-slate-800 dark:text-navy-50"
                                    >
                                        {{ address.label ?? "Saved address" }}
                                    </p>
                                    <span
                                        v-if="address.is_default"
                                        class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary dark:bg-accent-light/10 dark:text-accent-light"
                                    >
                                        Default
                                    </span>
                                </div>

                                <p
                                    class="text-xs text-slate-500 dark:text-navy-300"
                                >
                                    Recipient:
                                    <span
                                        class="font-medium text-slate-700 dark:text-navy-100"
                                    >
                                        {{ address.recipient_name }}
                                    </span>
                                </p>

                                <p
                                    class="text-xs text-slate-500 dark:text-navy-300"
                                >
                                    {{ address.shipping_point?.courier }} —
                                    {{ address.shipping_point?.region }} —
                                    {{ address.shipping_point?.center }}
                                </p>

                                <p
                                    class="text-xs text-slate-500 dark:text-navy-300"
                                >
                                    {{ address.shipping_point?.street }}
                                </p>

                                <p
                                    class="text-xs font-semibold text-slate-700 dark:text-navy-100"
                                >
                                    Shipping fee: KES
                                    {{
                                        formatMoney(address.shipping_point!.fee)
                                    }}
                                </p>
                            </div>
                        </label>
                    </div>

                    <!-- New address / pickup point -->
                    <div v-else class="mt-4 space-y-4">
                        <div>
                            <label
                                class="text-xs+ font-medium text-slate-600 dark:text-navy-200"
                            >
                                Available pickup points
                            </label>

                            <select
                                v-model="form.shipping_point_id"
                                required
                                class="form-select mt-1.5 w-full rounded-lg bg-slate-150 px-3 py-2.5 text-slate-700 dark:bg-navy-900/90 dark:text-navy-100"
                            >
                                <option value="">
                                    Select a courier pickup point…
                                </option>
                                <option
                                    v-for="point in shippingPoints"
                                    :key="point.id"
                                    :value="point.id"
                                >
                                    {{ point.courier }} — {{ point.region }} —
                                    {{ point.center }} — KES
                                    {{ formatMoney(point.fee) }}
                                </option>
                            </select>

                            <p
                                v-if="form.errors.shipping_point_id"
                                class="mt-1 text-xs text-error"
                            >
                                {{ form.errors.shipping_point_id }}
                            </p>
                        </div>

                        <div
                            v-if="selectedShippingPoint"
                            class="rounded-lg border border-primary/20 bg-primary/5 p-4 dark:border-accent/20 dark:bg-accent/5"
                        >
                            <p
                                class="text-sm font-semibold text-slate-800 dark:text-navy-50"
                            >
                                {{ selectedShippingPoint.courier }} —
                                {{ selectedShippingPoint.center }}
                            </p>
                            <p
                                class="mt-1 text-sm text-slate-600 dark:text-navy-200"
                            >
                                {{ selectedShippingPoint.region }}
                            </p>
                            <p
                                class="mt-1 text-sm text-slate-500 dark:text-navy-300"
                            >
                                {{ selectedShippingPoint.street }}
                            </p>
                            <p
                                v-if="selectedShippingPoint.direction_tip"
                                class="mt-1 text-xs text-slate-400 dark:text-navy-300"
                            >
                                {{ selectedShippingPoint.direction_tip }}
                            </p>
                            <p
                                class="mt-3 text-sm font-semibold text-slate-800 dark:text-navy-50"
                            >
                                Shipping fee: KES
                                {{ formatMoney(selectedShippingPoint.fee) }}
                            </p>
                        </div>

                        <div>
                            <label
                                class="text-xs+ font-medium text-slate-600 dark:text-navy-200"
                            >
                                Collection instructions (optional)
                            </label>
                            <textarea
                                v-model="form.instructions"
                                rows="2"
                                maxlength="500"
                                placeholder="Additional instructions for collecting your parcel"
                                class="form-textarea mt-1.5 w-full rounded-lg bg-slate-150 p-3 text-slate-700 dark:bg-navy-900/90 dark:text-navy-100"
                            />
                            <p
                                v-if="form.errors.instructions"
                                class="mt-1 text-xs text-error"
                            >
                                {{ form.errors.instructions }}
                            </p>
                        </div>

                        <!-- Save address -->
                        <div
                            v-if="props.user"
                            class="space-y-3 rounded-lg border border-slate-150 bg-slate-100/50 p-4 dark:border-navy-600 dark:bg-navy-900/50"
                        >
                            <label
                                class="inline-flex cursor-pointer items-center gap-2"
                            >
                                <input
                                    v-model="form.save_address"
                                    type="checkbox"
                                    class="form-checkbox size-4 rounded-sm border-slate-400/70 text-primary dark:border-navy-500 dark:bg-navy-900 dark:text-accent"
                                />
                                <span
                                    class="text-sm font-medium text-slate-700 dark:text-navy-200"
                                >
                                    Save this pickup point to my account
                                </span>
                            </label>

                            <div v-if="form.save_address">
                                <input
                                    v-model="form.address_label"
                                    maxlength="50"
                                    placeholder="Address label (e.g. Home, Office)"
                                    class="form-input w-full rounded-lg bg-slate-150 px-3 py-2 text-sm text-slate-700 dark:bg-navy-900 dark:text-navy-100"
                                />
                                <p
                                    v-if="form.errors.address_label"
                                    class="mt-1 text-xs text-error"
                                >
                                    {{ form.errors.address_label }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <p
                        v-if="form.errors.instructions"
                        class="mt-2 text-xs text-error"
                    >
                        {{ form.errors.instructions }}
                    </p>
                </section>

                <!-- Submit -->
                <button
                    type="submit"
                    :disabled="
                        form.processing ||
                        !form.phone ||
                        !form.shipping_point_id
                    "
                    class="btn w-full bg-primary py-3.5 text-base font-medium text-white shadow-lg hover:bg-primary-focus disabled:cursor-not-allowed disabled:opacity-50 dark:bg-accent dark:hover:bg-accent-focus"
                >
                    {{
                        form.processing
                            ? "Placing order & sending STK Push…"
                            : !form.phone
                              ? "Enter M-Pesa phone to continue"
                              : !form.shipping_point_id
                                ? "Select a pickup point"
                                : `Pay KES ${formatMoney(grandTotal)} with M-Pesa`
                    }}
                </button>
            </form>

            <!-- Order summary -->
            <aside class="space-y-6 lg:col-span-2">
                <div
                    class="card border border-slate-150 p-5 dark:border-navy-600 dark:bg-navy-750"
                >
                    <h2
                        class="border-b border-slate-150 pb-4 text-base font-semibold text-slate-800 dark:border-navy-600 dark:text-navy-50"
                    >
                        Order Summary ({{ cart.item_count }})
                    </h2>

                    <ul
                        class="mt-4 max-h-72 divide-y divide-slate-150 overflow-y-auto pr-1 dark:divide-navy-600"
                    >
                        <li
                            v-for="line in cart.items"
                            :key="line.id"
                            class="space-y-1 py-3 first:pt-0 last:pb-0"
                        >
                            <div class="flex items-start gap-3">
                                <div
                                    class="relative size-12 shrink-0 overflow-hidden rounded-lg bg-slate-100 dark:bg-navy-900"
                                >
                                    <img
                                        v-if="line.product.primary_image_url"
                                        :src="line.product.primary_image_url"
                                        :alt="line.product.name"
                                        class="h-full w-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center text-slate-300 dark:text-navy-500"
                                    >
                                        <span class="text-xl">▧</span>
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div
                                        class="flex items-start justify-between gap-2"
                                    >
                                        <p
                                            class="text-sm font-semibold text-slate-700 dark:text-navy-100"
                                        >
                                            {{ line.product.name }}
                                            <span
                                                class="font-normal text-slate-400"
                                            >
                                                × {{ line.quantity }}
                                            </span>
                                        </p>
                                        <span
                                            class="shrink-0 text-sm font-bold text-slate-800 dark:text-navy-50"
                                        >
                                            KES
                                            {{ formatMoney(line.line_total) }}
                                        </span>
                                    </div>

                                    <p
                                        v-if="line.attributes.length"
                                        class="mt-1 text-xs text-slate-400 dark:text-navy-300"
                                    >
                                        <span
                                            v-for="(
                                                attribute, index
                                            ) in line.attributes"
                                            :key="index"
                                        >
                                            {{ attribute.name }}:
                                            {{ attribute.value }}
                                            <span
                                                v-if="
                                                    index <
                                                    line.attributes.length - 1
                                                "
                                                >,
                                            </span>
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </li>
                    </ul>

                    <dl
                        class="mt-4 space-y-3 border-t border-slate-150 pt-4 text-sm text-slate-600 dark:border-navy-600 dark:text-navy-200"
                    >
                        <div class="flex justify-between">
                            <dt class="text-slate-400 dark:text-navy-300">
                                Subtotal
                            </dt>
                            <dd
                                class="font-medium text-slate-800 dark:text-navy-50"
                            >
                                KES {{ formatMoney(cart.subtotal) }}
                            </dd>
                        </div>

                        <div
                            v-if="hasDiscount"
                            class="flex justify-between text-success"
                        >
                            <dt>
                                Discount
                                <span class="font-mono text-xs"
                                    >({{ cart.coupon_code }})</span
                                >
                            </dt>
                            <dd>− KES {{ formatMoney(cart.discount) }}</dd>
                        </div>

                        <div class="flex justify-between">
                            <dt class="text-slate-400 dark:text-navy-300">
                                Shipping fee
                            </dt>
                            <dd>
                                <span
                                    v-if="selectedShippingPoint"
                                    class="font-medium text-slate-800 dark:text-navy-50"
                                >
                                    KES {{ formatMoney(shippingFee) }}
                                </span>
                                <span
                                    v-else
                                    class="text-xs italic text-slate-400 dark:text-navy-300"
                                >
                                    Select pickup point
                                </span>
                            </dd>
                        </div>

                        <div
                            class="flex justify-between border-t border-slate-150 pt-3 text-base font-bold text-slate-800 dark:border-navy-600 dark:text-navy-50"
                        >
                            <dt>Total amount</dt>
                            <dd>KES {{ formatMoney(grandTotal) }}</dd>
                        </div>
                    </dl>
                </div>

                <div
                    class="rounded-lg border border-primary/30 bg-primary/10 px-4 py-4 text-sm text-primary dark:text-accent-light"
                >
                    By placing this order, you agree to our terms of service and
                    return policy. Payments are processed securely via M-Pesa.
                    Your order is confirmed only after successful payment
                    authorization.
                </div>
            </aside>
        </div>
    </div>
</template>

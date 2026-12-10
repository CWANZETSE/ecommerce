<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";

const props = defineProps<{
    action: string;
    heading: string;
    submitLabel?: string;
}>();

const form = useForm({
    rating: 5,
    title: "",
    comment: "",
});

function submit() {
    form.post(props.action, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <form
        class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900"
        @submit.prevent="submit"
    >
        <div>
            <h3 class="font-semibold text-slate-900 dark:text-white">
                {{ heading }}
            </h3>
            <p class="mt-1 text-xs text-slate-500">
                Your review will be submitted for approval.
            </p>
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium"> Your rating </label>

            <div class="flex gap-2">
                <button
                    v-for="star in 5"
                    :key="star"
                    type="button"
                    class="text-2xl transition"
                    :class="
                        star <= form.rating
                            ? 'text-amber-500'
                            : 'text-slate-300'
                    "
                    :aria-label="`${star} star rating`"
                    @click="form.rating = star"
                >
                    ★
                </button>
            </div>

            <p v-if="form.errors.rating" class="mt-1 text-xs text-rose-600">
                {{ form.errors.rating }}
            </p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">
                Review title (optional)
            </label>
            <input
                v-model="form.title"
                type="text"
                maxlength="255"
                placeholder="Summarise your experience"
                class="w-full rounded-lg border border-slate-200 bg-transparent px-3 py-2 text-sm outline-none focus:border-primary dark:border-slate-700"
            />
            <p v-if="form.errors.title" class="mt-1 text-xs text-rose-600">
                {{ form.errors.title }}
            </p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">
                Your comments (optional)
            </label>
            <textarea
                v-model="form.comment"
                rows="4"
                maxlength="2000"
                placeholder="Share your experience..."
                class="w-full rounded-lg border border-slate-200 bg-transparent px-3 py-2 text-sm outline-none focus:border-primary dark:border-slate-700"
            />
            <p v-if="form.errors.comment" class="mt-1 text-xs text-rose-600">
                {{ form.errors.comment }}
            </p>
        </div>

        <p v-if="form.errors.review" class="text-sm text-rose-600">
            {{ form.errors.review }}
        </p>

        <button
            type="submit"
            :disabled="form.processing"
            class="rounded-lg bg-primary px-5 py-2.5 text-sm font-medium text-white transition hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
        >
            {{
                form.processing
                    ? "Submitting..."
                    : submitLabel || "Submit review"
            }}
        </button>
    </form>
</template>

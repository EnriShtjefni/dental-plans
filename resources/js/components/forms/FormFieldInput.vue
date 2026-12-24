<script setup lang="ts">
// One question of a form, with large touch targets for the tablet.
import { computed, useId } from 'vue';
import SignaturePad from '@/components/forms/SignaturePad.vue';
import type { Translations } from '@/types/plan';
import type { FormAnswer, FormDocument, FormField } from '@/types/forms';

const props = defineProps<{
    field: FormField;
    doc: FormDocument;
    t: Translations;
    brand: string;
    /** Shown under a signature, e.g. "24 December 2026". */
    today: string;
    hint?: string | null;
    error?: string;
}>();

const answer = defineModel<FormAnswer>({ required: true });

/** The answer of the text fields and signatures. */
const text = computed({
    get: () => (typeof answer.value === 'string' ? answer.value : ''),
    set: (value: string) => (answer.value = value),
});

const id = useId();
const inputTypes = { text: 'text', tel: 'tel', date: 'date' } as const;
const inputType = computed(
    () => inputTypes[props.field.kind as keyof typeof inputTypes] ?? 'text',
);

const inputClass = computed(() => [
    'w-full rounded-xl border bg-white px-4 text-lg outline-none focus:border-slate-500 focus:ring-4 focus:ring-slate-200',
    props.error ? 'border-red-400' : 'border-slate-300',
]);
</script>

<template>
    <div :data-invalid="error ? '' : undefined">
        <div
            v-if="field.kind === 'yes_no'"
            role="radiogroup"
            :aria-labelledby="id"
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-6"
        >
            <span :id="id" class="text-lg leading-snug">{{ field.label }}</span>
            <div class="flex shrink-0 gap-2">
                <label
                    v-for="option in [
                        { value: true, label: doc.yes },
                        { value: false, label: doc.no },
                    ]"
                    :key="option.label"
                    class="relative flex h-12 w-24 cursor-pointer items-center justify-center rounded-xl border-2 text-lg font-semibold has-focus-visible:ring-4 has-focus-visible:ring-slate-300"
                    :class="
                        answer === option.value
                            ? 'border-transparent text-white'
                            : error
                              ? 'border-red-400 bg-white text-slate-700'
                              : 'border-slate-300 bg-white text-slate-700'
                    "
                    :style="
                        answer === option.value ? { background: brand } : {}
                    "
                >
                    <input
                        type="radio"
                        class="sr-only"
                        :name="id"
                        :checked="answer === option.value"
                        @change="answer = option.value"
                    />
                    {{ option.label }}
                </label>
            </div>
        </div>

        <label
            v-else-if="field.kind === 'check'"
            class="flex min-h-14 cursor-pointer items-center gap-4 rounded-xl border-2 px-4 py-3 text-lg leading-snug"
            :class="error ? 'border-red-400' : 'border-slate-200'"
        >
            <input
                type="checkbox"
                class="size-7 shrink-0"
                :style="{ accentColor: brand }"
                :checked="answer === true"
                @change="answer = ($event.target as HTMLInputElement).checked"
            />
            {{ field.label }}
        </label>

        <div v-else class="space-y-2">
            <label :for="id" class="block font-medium">{{ field.label }}</label>
            <SignaturePad
                v-if="field.kind === 'signature'"
                v-model="text"
                :label="field.label"
                :hint="t.sign_here"
                :clear-label="t.clear"
                :invalid="Boolean(error)"
            />
            <textarea
                v-else-if="field.kind === 'long_text'"
                :id="id"
                v-model="text"
                :rows="Math.max(3, text.split('\n').length + 1)"
                maxlength="5000"
                class="py-3 leading-relaxed"
                :class="inputClass"
            />
            <input
                v-else
                :id="id"
                v-model="text"
                :type="inputType"
                :maxlength="field.kind === 'tel' ? 40 : 150"
                class="h-13"
                :class="inputClass"
            />
            <p v-if="hint" class="text-sm text-slate-500">{{ hint }}</p>
            <p v-if="field.kind === 'signature'" class="text-slate-600">
                {{ doc.date }}: {{ today }}
            </p>
        </div>

        <p
            v-if="error && field.kind !== 'signature'"
            class="mt-2 font-medium text-red-600"
        >
            {{ error }}
        </p>
    </div>
</template>

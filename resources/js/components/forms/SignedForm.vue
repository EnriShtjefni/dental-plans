<script setup lang="ts">
// A signed form as a sheet of paper, on screen and in print.
import { Check, X } from '@lucide/vue';
import { computed } from 'vue';
import { formatDate } from '@/lib/format';
import { SIGNATURE_VIEW_BOX } from '@/lib/signature';
import type {
    FormAnswers,
    FormClinic,
    FormDocument,
    FormField,
} from '@/types/forms';

const props = defineProps<{
    doc: FormDocument;
    answers: FormAnswers;
    clinic: FormClinic;
    language: string;
    signedDate: string;
}>();

const brand = computed(() => props.clinic.brand_color || '#0f766e');

function written({ key, kind }: FormField): string {
    const answer = props.answers[key];

    if (typeof answer !== 'string') {
        return '—';
    }

    return kind === 'date' ? formatDate(answer, props.language) : answer;
}
</script>

<template>
    <!-- Always black on white, also in dark mode: it is printed like this. -->
    <article
        data-slot="signed-form"
        class="mx-auto w-full max-w-[210mm] rounded-xl bg-white p-6 text-[15px] leading-snug text-slate-900 ring-1 ring-slate-200 sm:p-10 print:max-w-none print:p-0 print:text-[13px] print:ring-0"
        :lang="language"
    >
        <header class="flex items-start justify-between gap-6">
            <div>
                <div class="font-semibold">{{ clinic.name }}</div>
                <h1 class="mt-1 text-2xl font-bold tracking-tight">
                    {{ doc.title }}
                </h1>
            </div>
            <img
                v-if="clinic.logo_url"
                :src="clinic.logo_url"
                :alt="clinic.name"
                class="max-h-14 max-w-40 object-contain"
            />
        </header>
        <p class="mt-3 text-slate-600">{{ doc.intro }}</p>

        <section
            v-for="(section, index) in doc.sections"
            :key="index"
            class="mt-5 print:mt-3.5"
        >
            <h2
                v-if="section.title"
                class="mb-1.5 font-bold"
                :style="{ color: brand }"
            >
                {{ section.title }}
            </h2>
            <p v-if="section.text" class="mb-2 whitespace-pre-line">
                {{ section.text }}
            </p>

            <div
                class="grid"
                :class="{
                    'gap-6 sm:grid-cols-2 print:grid-cols-2':
                        section.fields[0]?.kind === 'signature',
                }"
            >
                <template v-for="field in section.fields" :key="field.key">
                    <div
                        v-if="field.kind === 'yes_no'"
                        class="flex items-start justify-between gap-6 border-b border-slate-100 py-1.5 print:py-1"
                    >
                        <span>{{ field.label }}</span>
                        <!-- A "yes" stands out: the dentist must not miss it. -->
                        <span
                            class="shrink-0 rounded px-2 font-semibold"
                            :class="
                                answers[field.key]
                                    ? 'bg-amber-100 text-amber-900 ring-1 ring-amber-300'
                                    : 'text-slate-500'
                            "
                        >
                            {{ answers[field.key] ? doc.yes : doc.no }}
                        </span>
                    </div>

                    <div
                        v-else-if="field.kind === 'check'"
                        class="flex items-start gap-2 py-1"
                    >
                        <Check
                            v-if="answers[field.key]"
                            class="size-5 shrink-0 text-emerald-600"
                        />
                        <X v-else class="size-5 shrink-0 text-red-600" />
                        <span>{{ field.label }}</span>
                    </div>

                    <div
                        v-else-if="field.kind === 'signature'"
                        class="break-inside-avoid"
                    >
                        <div class="text-slate-600">{{ field.label }}</div>
                        <svg
                            role="img"
                            :aria-label="field.label"
                            :viewBox="SIGNATURE_VIEW_BOX"
                            class="mt-1 block w-full max-w-80 border-b border-slate-400"
                        >
                            <path
                                :d="String(answers[field.key] ?? '')"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="3"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                        <div class="mt-1.5">
                            <span class="text-slate-600">{{ doc.date }}:</span>
                            {{ formatDate(signedDate, language) }}
                        </div>
                    </div>

                    <div v-else class="py-1">
                        <span class="text-slate-600">{{ field.label }}</span>
                        <span v-if="field.kind !== 'long_text'">: </span>
                        <span
                            class="font-medium break-words whitespace-pre-line"
                            :class="{ block: field.kind === 'long_text' }"
                            >{{ written(field) }}</span
                        >
                    </div>
                </template>
            </div>
        </section>
    </article>
</template>

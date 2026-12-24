<script setup lang="ts">
// The form the patient fills in and signs on the clinic's tablet, with the
// dentist's help. No menu, large controls, and in the patient's language.
import { Head, router, useHttp } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import FormFieldInput from '@/components/forms/FormFieldInput.vue';
import FormSaved from '@/components/forms/FormSaved.vue';
import { useLeaveWarning } from '@/composables/useLeaveWarning';
import { usePatientScreen } from '@/composables/usePatientScreen';
import { itemName } from '@/lib/chart';
import { formatDate } from '@/lib/format';
import { formatTeeth } from '@/lib/teeth';
import { login } from '@/routes';
import { store } from '@/routes/forms';
import { show as showPatient } from '@/routes/patients';
import type {
    FormAnswers,
    FormClinic,
    FormDocument,
    FormType,
} from '@/types/forms';
import type { Translations } from '@/types/plan';

const props = defineProps<{
    type: FormType;
    patient: { id: number; first_name: string };
    clinic: FormClinic;
    /** The form and the texts around it, by language. */
    documents: Record<string, FormDocument>;
    texts: Record<string, Translations>;
    language: string;
    languages: Record<string, string>;
    /** What the clinic already knows, by field. */
    known: Record<string, string | null>;
    treatments: { name: Record<string, string>; teeth: number[] }[];
    today: string;
}>();

/** The treatments of the plan, one per line: "Dental implant (14–16, 24)". */
function plannedTreatment(language: string): string {
    const { upper_jaw: upper, lower_jaw: lower } = props.texts[language];
    const teeth = new Map<string, number[]>();

    for (const item of props.treatments) {
        const name = itemName(item, language);
        teeth.set(name, [...(teeth.get(name) ?? []), ...item.teeth]);
    }

    return [...teeth]
        .map(([name, treated]) =>
            treated.length
                ? `${name} (${formatTeeth(treated, { upper, lower })})`
                : name,
        )
        .join('\n');
}

function startingAnswers(): FormAnswers {
    const fields = props.documents[props.language].sections.flatMap(
        (section) => section.fields,
    );

    return Object.fromEntries(
        fields.map(({ key, kind }) => {
            if (kind === 'yes_no') {
                return [key, null];
            }

            if (kind === 'check') {
                return [key, false];
            }

            return [
                key,
                key === 'treatment'
                    ? plannedTreatment(props.language)
                    : (props.known[key] ?? ''),
            ];
        }),
    );
}

const form = useHttp<
    { language: string; answers: FormAnswers },
    { id: number }
>({
    language: props.language,
    answers: startingAnswers(),
});

const doc = computed(() => props.documents[form.language]);
const t = computed(() => props.texts[form.language]);
const brand = computed(() => props.clinic.brand_color || '#0f766e');

usePatientScreen(() => form.language);
useLeaveWarning(
    () => form.isDirty,
    () => t.value.close_confirm,
);

function changeLanguage(language: string): void {
    // The treatments follow the language, unless the dentist changed the text.
    if (form.answers.treatment === plannedTreatment(form.language)) {
        form.answers.treatment = plannedTreatment(language);
    }

    form.language = language;
    form.clearErrors();
}

const errors = computed(() => form.errors as Record<string, string>);

function answer(key: string, value: FormAnswers[string]): void {
    form.answers[key] = value;
    form.clearErrors(`answers.${key}`);
}

/** The saved form: the patient sees "thank you" instead of the form. */
const savedId = ref<number | null>(null);
/** Why the last attempt to save did not work. */
const problem = ref<'missing' | 'not_saved' | 'logged_out' | null>(null);

async function save(): Promise<void> {
    problem.value = null;

    try {
        const saved = await form.post(
            store({ patient: props.patient.id, type: props.type }).url,
            {
                onHttpException: ({ status }) => {
                    if (status === 401 || status === 419) {
                        problem.value = 'logged_out';
                    }
                },
            },
        );

        if (saved) {
            savedId.value = saved.id;

            return;
        }

        problem.value = 'missing';
        await nextTick();
        document
            .querySelector('[data-invalid]')
            ?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } catch {
        // No connection, logged out…: everything the patient wrote stays here.
        problem.value ??= 'not_saved';
    }
}

function close(): void {
    if (!form.isDirty || confirm(t.value.close_confirm)) {
        router.visit(showPatient(props.patient.id).url);
    }
}
</script>

<template>
    <Head :title="doc.title" />

    <FormSaved v-if="savedId" :form-id="savedId" :patient="patient" :t="t" />

    <div
        v-else
        class="min-h-screen bg-slate-50 pb-16 text-slate-900 antialiased"
    >
        <header class="text-white" :style="{ background: brand }">
            <div class="mx-auto max-w-3xl px-5 pt-5 pb-12">
                <div class="flex items-center gap-3">
                    <div
                        v-if="clinic.logo_url"
                        class="shrink-0 rounded-lg bg-white p-1.5 shadow-sm"
                    >
                        <img
                            :src="clinic.logo_url"
                            :alt="clinic.name"
                            class="h-9 w-auto max-w-[9rem] object-contain"
                        />
                    </div>
                    <span class="min-w-0 flex-1 truncate font-semibold">
                        {{ clinic.name }}
                    </span>
                    <select
                        :value="form.language"
                        class="h-11 rounded-lg border border-white/30 bg-white/10 px-3 text-base text-white outline-none focus-visible:ring-2 focus-visible:ring-white"
                        :aria-label="t.language"
                        @change="
                            changeLanguage(
                                ($event.target as HTMLSelectElement).value,
                            )
                        "
                    >
                        <option
                            v-for="(label, code) in languages"
                            :key="code"
                            :value="code"
                            class="text-slate-900"
                        >
                            {{ label }}
                        </option>
                    </select>
                    <button
                        type="button"
                        class="flex size-11 shrink-0 items-center justify-center rounded-lg border border-white/30 bg-white/10 outline-none focus-visible:ring-2 focus-visible:ring-white"
                        :aria-label="t.close"
                        @click="close"
                    >
                        <X class="size-5" />
                    </button>
                </div>
                <h1
                    class="mt-8 text-3xl font-semibold tracking-tight sm:text-4xl"
                >
                    {{ doc.title }}
                </h1>
                <p class="mt-3 max-w-2xl text-lg leading-relaxed text-white/90">
                    {{ doc.intro }}
                </p>
            </div>
        </header>

        <!-- autocomplete off: the browser must not suggest what the previous patient typed. -->
        <form
            class="mx-auto -mt-6 max-w-3xl space-y-6 px-3 sm:px-5"
            autocomplete="off"
            novalidate
            @submit.prevent="save"
        >
            <section
                v-for="(section, index) in doc.sections"
                :key="index"
                class="space-y-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-7"
            >
                <div v-if="section.title || section.text" class="space-y-2">
                    <h2
                        v-if="section.title"
                        class="text-xl font-semibold tracking-tight"
                        :style="{ color: brand }"
                    >
                        {{ section.title }}
                    </h2>
                    <p
                        v-if="section.text"
                        class="text-lg leading-relaxed whitespace-pre-line text-slate-700"
                    >
                        {{ section.text }}
                    </p>
                </div>
                <FormFieldInput
                    v-for="field in section.fields"
                    :key="field.key"
                    :model-value="form.answers[field.key]"
                    :field="field"
                    :doc="doc"
                    :t="t"
                    :brand="brand"
                    :today="formatDate(today, form.language)"
                    :hint="
                        field.key === 'treatment' && treatments.length
                            ? t.from_plan
                            : null
                    "
                    :error="errors[`answers.${field.key}`]"
                    @update:model-value="answer(field.key, $event)"
                />
            </section>

            <!-- When nothing is missing any more it hides but keeps its place: the page must not move under a patient who is signing. -->
            <div
                v-if="problem"
                role="alert"
                class="space-y-2 rounded-xl bg-red-50 p-4 text-lg text-red-800 ring-1 ring-red-200"
                :class="{
                    invisible: problem === 'missing' && !form.hasErrors,
                }"
            >
                <p>
                    {{ problem === 'missing' ? t.check_answers : t.not_saved }}
                </p>
                <!-- For the clinic's team, so in English like the clinic's other pages. -->
                <p v-if="problem === 'logged_out'" class="text-base" lang="en">
                    Clinic: you have been logged out.
                    <a
                        :href="login().url"
                        target="_blank"
                        class="font-semibold underline underline-offset-4"
                        >Log in again in a new tab</a
                    >, then come back here and save. Do not reload this page.
                </p>
            </div>

            <button
                type="submit"
                class="h-14 w-full rounded-xl text-lg font-semibold text-white shadow-sm transition hover:opacity-90 disabled:opacity-60"
                :style="{ background: brand }"
                :disabled="form.processing"
            >
                {{ form.processing ? t.saving : t.save }}
            </button>
        </form>
    </div>
</template>

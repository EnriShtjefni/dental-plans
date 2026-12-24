<script setup lang="ts">
// Shown to the patient after signing: the tablet goes back to the clinic.
import { Link } from '@inertiajs/vue3';
import { CheckCircle2 } from '@lucide/vue';
import { trans } from '@/lib/format';
import { show as showForm } from '@/routes/forms';
import { show as showPatient } from '@/routes/patients';
import type { Translations } from '@/types/plan';

defineProps<{
    formId: number;
    patient: { id: number; first_name: string };
    t: Translations;
}>();

const buttonClass =
    'flex h-12 items-center rounded-xl bg-white px-5 font-medium shadow-sm ring-1 ring-slate-200';
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center justify-center gap-10 bg-slate-50 p-6 text-center text-slate-900 antialiased"
    >
        <div class="max-w-xl space-y-4" role="status">
            <CheckCircle2 class="mx-auto size-20 text-emerald-600" />
            <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">
                {{ trans(t.thank_you, { name: patient.first_name }) }}
            </h1>
            <p class="text-xl leading-relaxed text-slate-600">{{ t.saved }}</p>
        </div>

        <!-- For the clinic's team, so in English like the clinic's other pages. -->
        <div class="flex flex-wrap justify-center gap-3 text-slate-700">
            <Link :href="showForm(formId)" :class="buttonClass">
                Open the signed form
            </Link>
            <Link :href="showPatient(patient.id)" :class="buttonClass">
                Back to the patient
            </Link>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ClipboardPen, Copy, FileText, Mail, Pencil, Phone, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import PatientDialog from '@/components/patients/PatientDialog.vue';
import StatusBadge from '@/components/plan/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDate, money, relativeDate } from '@/lib/format';
import { FORM_LABELS } from '@/lib/labels';
import { create as createForm, show as showForm } from '@/routes/forms';
import { destroy, index, show } from '@/routes/patients';
import { destroy as destroyPlan, duplicate, edit as editPlan, store as storePlan } from '@/routes/plans';
import type { FormRow } from '@/types/forms';
import type { Patient, PlanRow } from '@/types/plan';

const props = defineProps<{
    patient: Patient;
    plans: PlanRow[];
    forms: FormRow[];
    languages: Record<string, string>;
}>();

defineOptions({
    layout: (props: { patient: Patient }) => ({
        breadcrumbs: [
            { title: 'Patients', href: index() },
            { title: props.patient.full_name, href: show(props.patient.id) },
        ],
    }),
});

const editing = ref(false);
const creatingPlan = ref(false);

function newPlan(): void {
    creatingPlan.value = true;
    router.post(storePlan(props.patient.id).url, {}, { onFinish: () => (creatingPlan.value = false) });
}

function deletePatient(): void {
    if (confirm(`Delete ${props.patient.full_name} and all their treatment plans and signed forms? This cannot be undone.`)) {
        router.delete(destroy(props.patient.id).url);
    }
}

function deletePlan(plan: PlanRow): void {
    if (confirm('Delete this treatment plan? The link sent to the patient will stop working.')) {
        router.delete(destroyPlan(plan.id).url, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="patient.full_name" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold tracking-tight">{{ patient.full_name }}</h1>
                <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
                    <span v-if="patient.phone" class="inline-flex items-center gap-1"><Phone class="size-3.5" />{{ patient.phone }}</span>
                    <span v-if="patient.email" class="inline-flex items-center gap-1"><Mail class="size-3.5" />{{ patient.email }}</span>
                    <span>{{ languages[patient.language] }}</span>
                    <span v-if="patient.country">{{ patient.country }}</span>
                    <span v-if="patient.birth_date">Born {{ formatDate(patient.birth_date) }}</span>
                </div>
            </div>
            <div class="flex gap-2">
                <Button variant="outline" @click="editing = true"><Pencil class="size-4" />Edit</Button>
                <Button variant="ghost" class="text-destructive" @click="deletePatient"><Trash2 class="size-4" /></Button>
            </div>
        </div>

        <p v-if="patient.notes" class="max-w-2xl rounded-lg bg-muted/50 p-3 text-sm whitespace-pre-line">
            {{ patient.notes }}
        </p>

        <div class="rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
            <div class="flex items-center justify-between border-b px-4 py-3">
                <h2 class="font-medium">Treatment plans</h2>
                <Button size="sm" :disabled="creatingPlan" @click="newPlan">
                    <Plus class="size-4" />
                    New treatment plan
                </Button>
            </div>

            <div v-if="!plans.length" class="flex flex-col items-center gap-2 px-4 py-12 text-center text-sm text-muted-foreground">
                <FileText class="size-8" />
                No plans yet for this patient.
            </div>

            <div v-else class="divide-y">
                <div v-for="plan in plans" :key="plan.id" class="flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
                    <Link :href="editPlan(plan.id)" class="min-w-0 flex-1">
                        <div class="truncate font-medium">{{ plan.title || 'Treatment plan' }}</div>
                        <div class="text-xs text-muted-foreground">
                            Updated {{ relativeDate(plan.updated_at) }}
                            <template v-if="plan.accepted_at"> · accepted {{ relativeDate(plan.accepted_at) }}</template>
                            <template v-else-if="plan.last_viewed_at"> · opened {{ relativeDate(plan.last_viewed_at) }}</template>
                        </div>
                    </Link>
                    <StatusBadge :status="plan.status" :views="plan.view_count" />
                    <div class="w-24 text-right font-medium tabular-nums">{{ money(plan.total, plan.currency) }}</div>
                    <div class="flex gap-1">
                        <Button size="sm" variant="outline" as-child><Link :href="editPlan(plan.id)">Open</Link></Button>
                        <Button size="sm" variant="ghost" title="Duplicate (e.g. to offer a second option)" @click="router.post(duplicate(plan.id).url)">
                            <Copy class="size-4" />
                        </Button>
                        <Button size="sm" variant="ghost" class="text-destructive" title="Delete" @click="deletePlan(plan)">
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3">
                <h2 class="font-medium">Medical forms</h2>
                <div class="flex flex-wrap gap-2">
                    <Button v-for="(label, type) in FORM_LABELS" :key="type" size="sm" variant="outline" as-child>
                        <Link :href="createForm({ patient: patient.id, type })" title="Fill in on the tablet">
                            <Plus class="size-4" />
                            {{ label }}
                        </Link>
                    </Button>
                </div>
            </div>

            <div v-if="!forms.length" class="flex flex-col items-center gap-2 px-4 py-12 text-center text-sm text-muted-foreground">
                <ClipboardPen class="size-8" />
                No signed forms yet. Choose a form above and hand the tablet to the patient.
            </div>

            <div v-else class="divide-y">
                <Link
                    v-for="form in forms"
                    :key="form.id"
                    :href="showForm(form.id)"
                    class="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 text-sm hover:bg-muted/50"
                >
                    <span class="flex-1 font-medium">{{ FORM_LABELS[form.type] }}</span>
                    <span class="text-muted-foreground">{{ languages[form.language] }}</span>
                    <span class="text-muted-foreground tabular-nums">Signed {{ formatDate(form.signed_date) }}, {{ form.signed_time }}</span>
                </Link>
            </div>
        </div>

        <PatientDialog v-model:open="editing" :patient="patient" :languages="languages" />
    </div>
</template>

<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, Eye, FileText, Plus, Send, Users } from '@lucide/vue';
import { computed } from 'vue';
import StatusBadge from '@/components/plan/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { money, relativeDate } from '@/lib/format';
import { dashboard } from '@/routes';
import { index as patientsIndex } from '@/routes/patients';
import { edit as editPlan, index as plansIndex } from '@/routes/plans';
import type { PlanRow } from '@/types/plan';

const props = defineProps<{
    stats: {
        patients: number;
        plans_this_month: number;
        sent: number;
        viewed: number;
        accepted: number;
        accepted_value: Record<string, number>;
    };
    recentPlans: PlanRow[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const acceptedValue = computed(() =>
    Object.entries(props.stats.accepted_value)
        .map(([currency, total]) => money(total, currency))
        .join(' + '),
);

const cards = computed(() => [
    { label: 'Patients', value: props.stats.patients, icon: Users, hint: 'in your clinic' },
    { label: 'Plans this month', value: props.stats.plans_this_month, icon: FileText, hint: 'created' },
    {
        label: 'Opened by patients',
        value: `${props.stats.viewed} / ${props.stats.sent}`,
        icon: Eye,
        hint: 'opened / sent',
    },
    {
        label: 'Accepted',
        value: props.stats.accepted,
        icon: CheckCircle2,
        hint: acceptedValue.value || 'no accepted plans yet',
    },
]);
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold tracking-tight">Treatment plans</h1>
                <p class="text-sm text-muted-foreground">
                    Chart the teeth, pick the treatments, and send the plan to your patient.
                </p>
            </div>
            <Button as-child>
                <Link :href="patientsIndex({ query: { new: 1 } })">
                    <Plus class="size-4" />
                    New treatment plan
                </Link>
            </Button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                v-for="card in cards"
                :key="card.label"
                class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border"
            >
                <div class="flex items-center justify-between text-sm text-muted-foreground">
                    {{ card.label }}
                    <component :is="card.icon" class="size-4" />
                </div>
                <div class="mt-2 text-2xl font-semibold tabular-nums">{{ card.value }}</div>
                <div class="mt-1 truncate text-xs text-muted-foreground">{{ card.hint }}</div>
            </div>
        </div>

        <div class="rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
            <div class="flex items-center justify-between border-b px-4 py-3">
                <h2 class="font-medium">Recent plans</h2>
                <Link :href="plansIndex()" class="text-sm text-muted-foreground hover:text-foreground">
                    See all
                </Link>
            </div>

            <div v-if="!recentPlans.length" class="flex flex-col items-center gap-3 px-4 py-12 text-center">
                <Send class="size-8 text-muted-foreground" />
                <p class="max-w-sm text-sm text-muted-foreground">
                    No treatment plans yet. Add a patient, upload the X-ray, click the teeth
                    and send the plan by WhatsApp.
                </p>
                <Button as-child variant="outline">
                    <Link :href="patientsIndex({ query: { new: 1 } })">Add your first patient</Link>
                </Button>
            </div>

            <div v-else class="divide-y">
                <Link
                    v-for="plan in recentPlans"
                    :key="plan.id"
                    :href="editPlan(plan.id)"
                    class="flex items-center gap-4 px-4 py-3 text-sm hover:bg-muted/50"
                >
                    <div class="min-w-0 flex-1">
                        <div class="truncate font-medium">{{ plan.patient?.name }}</div>
                        <div class="truncate text-xs text-muted-foreground">
                            {{ plan.title || 'Treatment plan' }} · updated {{ relativeDate(plan.updated_at) }}
                        </div>
                    </div>
                    <StatusBadge :status="plan.status" :views="plan.view_count" />
                    <div class="w-24 text-right font-medium tabular-nums">
                        {{ money(plan.total, plan.currency) }}
                    </div>
                </Link>
            </div>
        </div>
    </div>
</template>

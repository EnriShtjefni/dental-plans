<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import StatusBadge from '@/components/plan/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { money, relativeDate } from '@/lib/format';
import { show as showPatient } from '@/routes/patients';
import { edit, index } from '@/routes/plans';
import type { Paginated, PlanRow, PlanStatus } from '@/types/plan';

defineProps<{
    plans: Paginated<PlanRow>;
    filters: { status: PlanStatus | null };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Treatment plans', href: index() }],
    },
});

const tabs: { label: string; status: PlanStatus | null }[] = [
    { label: 'All', status: null },
    { label: 'Drafts', status: 'draft' },
    { label: 'Sent', status: 'sent' },
    { label: 'Viewed', status: 'viewed' },
    { label: 'Accepted', status: 'accepted' },
];
</script>

<template>
    <Head title="Treatment plans" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">Treatment plans</h1>
            <p class="text-sm text-muted-foreground">
                To start a new plan, open the patient and click "New treatment plan".
            </p>
        </div>

        <div class="flex flex-wrap gap-1">
            <Button
                v-for="tab in tabs"
                :key="tab.label"
                size="sm"
                :variant="filters.status === tab.status ? 'default' : 'outline'"
                as-child
            >
                <Link :href="index({ query: tab.status ? { status: tab.status } : {} })" preserve-scroll>
                    {{ tab.label }}
                </Link>
            </Button>
        </div>

        <div class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
            <table class="w-full text-sm">
                <thead class="border-b bg-muted/40 text-left text-xs text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2.5 font-medium">Patient</th>
                        <th class="hidden px-4 py-2.5 font-medium md:table-cell">Plan</th>
                        <th class="px-4 py-2.5 font-medium">Status</th>
                        <th class="hidden px-4 py-2.5 font-medium sm:table-cell">Updated</th>
                        <th class="px-4 py-2.5 text-right font-medium">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-if="!plans.data.length">
                        <td colspan="5" class="px-4 py-10 text-center text-muted-foreground">No plans here.</td>
                    </tr>
                    <tr
                        v-for="plan in plans.data"
                        :key="plan.id"
                        class="cursor-pointer hover:bg-muted/50"
                        @click="router.visit(edit(plan.id).url)"
                    >
                        <td class="px-4 py-3 font-medium">
                            <Link v-if="plan.patient" :href="showPatient(plan.patient.id)" @click.stop>
                                {{ plan.patient.name }}
                            </Link>
                        </td>
                        <td class="hidden px-4 py-3 text-muted-foreground md:table-cell">
                            {{ plan.title || 'Treatment plan' }}
                        </td>
                        <td class="px-4 py-3"><StatusBadge :status="plan.status" :views="plan.view_count" /></td>
                        <td class="hidden px-4 py-3 text-muted-foreground sm:table-cell">{{ relativeDate(plan.updated_at) }}</td>
                        <td class="px-4 py-3 text-right font-medium tabular-nums">{{ money(plan.total, plan.currency) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div v-if="plans.last_page > 1" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>{{ plans.from }}–{{ plans.to }} of {{ plans.total }}</span>
            <div class="flex gap-2">
                <Button variant="outline" size="sm" :disabled="!plans.prev_page_url" @click="plans.prev_page_url && router.visit(plans.prev_page_url)">
                    <ChevronLeft class="size-4" />
                </Button>
                <Button variant="outline" size="sm" :disabled="!plans.next_page_url" @click="plans.next_page_url && router.visit(plans.next_page_url)">
                    <ChevronRight class="size-4" />
                </Button>
            </div>
        </div>
    </div>
</template>

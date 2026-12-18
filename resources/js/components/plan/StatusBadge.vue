<script setup lang="ts">
import { computed } from 'vue';
import type { PlanStatus } from '@/types/plan';

const props = defineProps<{ status: PlanStatus; views?: number }>();

const styles: Record<PlanStatus, { label: string; class: string }> = {
    draft: { label: 'Draft', class: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' },
    sent: { label: 'Sent', class: 'bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300' },
    viewed: { label: 'Viewed', class: 'bg-amber-50 text-amber-800 dark:bg-amber-950 dark:text-amber-300' },
    accepted: { label: 'Accepted', class: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' },
};

const style = computed(() => styles[props.status] ?? styles.draft);
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap"
        :class="style.class"
    >
        {{ style.label }}
        <span v-if="views && status !== 'draft'" class="opacity-70">· {{ views }}×</span>
    </span>
</template>

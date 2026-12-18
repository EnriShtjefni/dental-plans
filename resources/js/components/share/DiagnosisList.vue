<script setup lang="ts">
// Findings per tooth for the upper and lower jaw (like a dentist's chart notes).
import { computed } from 'vue';
import { diagnosisText } from '@/lib/chart';
import type { Chart, Translations } from '@/types/plan';

const props = defineProps<{
    chart: Chart;
    t: Translations;
    /** Hide teeth without findings (good on phones). */
    onlyFindings?: boolean;
}>();

const jaws = computed(() =>
    [
        { title: props.t.upper_jaw, columns: [[11, 12, 13, 14, 15, 16, 17, 18], [21, 22, 23, 24, 25, 26, 27, 28]] },
        { title: props.t.lower_jaw, columns: [[41, 42, 43, 44, 45, 46, 47, 48], [31, 32, 33, 34, 35, 36, 37, 38]] },
    ].map((jaw) => ({
        title: jaw.title,
        rows: jaw.columns.flat().map((fdi) => ({
            fdi,
            text: diagnosisText(props.chart[String(fdi)], fdi, props.t),
        })),
        columns: jaw.columns.map((column) =>
            column.map((fdi) => ({ fdi, text: diagnosisText(props.chart[String(fdi)], fdi, props.t) })),
        ),
    })),
);

const hasFindings = computed(() => jaws.value.some((jaw) => jaw.rows.some((row) => row.text)));
</script>

<template>
    <div class="space-y-5">
        <template v-if="onlyFindings">
            <div v-for="jaw in jaws" :key="jaw.title">
                <h4 class="mb-1.5 text-sm font-semibold text-slate-900">{{ jaw.title }}</h4>
                <ul class="divide-y divide-slate-100 text-sm">
                    <li v-for="row in jaw.rows.filter((r) => r.text)" :key="row.fdi" class="flex gap-3 py-1.5">
                        <span class="w-6 shrink-0 font-semibold text-slate-500 tabular-nums">{{ row.fdi }}</span>
                        <span class="text-slate-800">{{ row.text }}</span>
                    </li>
                </ul>
            </div>
            <p class="text-sm text-slate-500">
                {{ hasFindings ? '' : `${t.no_findings}.` }}
            </p>
        </template>

        <template v-else>
            <div v-for="jaw in jaws" :key="jaw.title">
                <h4 class="mb-1 rounded bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-900">{{ jaw.title }}</h4>
                <div class="grid grid-cols-2 gap-x-6">
                    <ul v-for="(column, ci) in jaw.columns" :key="ci" class="text-[0.85rem]">
                        <li v-for="row in column" :key="row.fdi" class="flex gap-2 border-b border-slate-100 py-[0.3rem]">
                            <span class="w-6 shrink-0 font-semibold text-slate-500 tabular-nums">{{ row.fdi }}.</span>
                            <span :class="row.text ? 'text-slate-800' : 'text-slate-400'">{{ row.text ?? t.no_findings }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </template>
    </div>
</template>

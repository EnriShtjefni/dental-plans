<script setup lang="ts">
// Record findings for the selected teeth: missing, caries surfaces, fillings…
import { Eraser } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { DIAGNOSIS_CONDITIONS, SURFACE_LABELS } from '@/lib/labels';
import { SURFACES, formatTeeth, isAnterior, surfaceLabel } from '@/lib/teeth';
import type { Chart, Condition, Surface } from '@/types/plan';

const props = defineProps<{
    chart: Chart;
    selected: number[];
}>();

const emit = defineEmits<{
    toggleCondition: [condition: Condition];
    toggleSurface: [kind: 'caries' | 'filling', surface: Surface];
    setNote: [note: string];
    clear: [];
}>();

const records = computed(() => props.selected.map((fdi) => props.chart[String(fdi)]));

function state(condition: Condition): 'all' | 'some' | 'none' {
    const count = records.value.filter((r) => r?.conditions.includes(condition)).length;

    if (!count) return 'none';

    return count === props.selected.length ? 'all' : 'some';
}

function surfaceState(kind: 'caries' | 'filling', surface: Surface): 'all' | 'some' | 'none' {
    const count = records.value.filter((r) => r?.[kind]?.includes(surface)).length;

    if (!count) return 'none';

    return count === props.selected.length ? 'all' : 'some';
}

const allAnterior = computed(() => props.selected.every(isAnterior));
const note = computed(() => (props.selected.length === 1 ? (records.value[0]?.note ?? '') : ''));

const chip = (value: 'all' | 'some' | 'none') =>
    value === 'all'
        ? 'border-primary bg-primary text-primary-foreground'
        : value === 'some'
          ? 'border-primary/60 bg-primary/10'
          : 'border-border hover:bg-muted';
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div class="text-sm">
                <span class="text-muted-foreground">Tooth {{ selected.length > 1 ? 'teeth' : '' }}</span>
                <span class="ml-1 font-semibold">{{ formatTeeth(selected) }}</span>
            </div>
            <Button size="sm" variant="ghost" @click="emit('clear')"><Eraser class="size-4" />Healthy</Button>
        </div>

        <div v-for="kind in ['caries', 'filling'] as const" :key="kind" class="space-y-1.5">
            <div class="text-xs font-medium text-muted-foreground">
                {{ kind === 'caries' ? 'Caries on surface' : 'Existing filling on surface' }}
            </div>
            <div class="flex flex-wrap gap-1.5">
                <button
                    v-for="surface in SURFACES"
                    :key="surface"
                    type="button"
                    class="h-8 min-w-9 rounded-md border px-2 text-sm font-semibold transition"
                    :class="[
                        chip(surfaceState(kind, surface)),
                        kind === 'caries' && surfaceState(kind, surface) === 'all' ? '!border-red-600 !bg-red-600' : '',
                    ]"
                    :title="SURFACE_LABELS[surface]"
                    @click="emit('toggleSurface', kind, surface)"
                >
                    {{ allAnterior ? surfaceLabel(surface, 11) : surface }}
                </button>
            </div>
        </div>

        <div class="space-y-1.5">
            <div class="text-xs font-medium text-muted-foreground">Findings</div>
            <div class="flex flex-wrap gap-1.5">
                <button
                    v-for="condition in DIAGNOSIS_CONDITIONS"
                    :key="condition.value"
                    type="button"
                    class="rounded-full border px-3 py-1 text-xs font-medium transition"
                    :class="chip(state(condition.value))"
                    @click="emit('toggleCondition', condition.value)"
                >
                    {{ condition.label }}
                </button>
            </div>
        </div>

        <div v-if="selected.length === 1" class="space-y-1.5">
            <div class="text-xs font-medium text-muted-foreground">Note for the patient (optional)</div>
            <Input
                :model-value="note"
                placeholder="e.g. Deep caries close to the nerve"
                @update:model-value="emit('setNote', String($event))"
            />
        </div>

        <p class="text-xs text-muted-foreground">
            Tip: Shift + click selects a range of teeth.
        </p>
    </div>
</template>

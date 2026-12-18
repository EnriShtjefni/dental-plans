<script setup lang="ts">
// Pick a treatment from the clinic's price list and add it for the selected teeth.
import { Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Input } from '@/components/ui/input';
import { money } from '@/lib/format';
import { CATEGORY_LABELS, UNIT_LABELS } from '@/lib/labels';
import { formatTeeth } from '@/lib/teeth';
import type { ProcedureOption } from '@/types/plan';

const props = defineProps<{
    procedures: ProcedureOption[];
    selected: number[];
    currency: string;
    rate: number;
}>();

const emit = defineEmits<{ add: [procedure: ProcedureOption] }>();

const query = ref('');

const groups = computed(() => {
    const q = query.value.trim().toLowerCase();
    const matches = props.procedures.filter(
        (p) => !q || Object.values(p.name).some((name) => name.toLowerCase().includes(q)),
    );
    const categories = [...new Set(matches.map((p) => p.category))];

    return categories.map((category) => ({
        category,
        items: matches.filter((p) => p.category === category),
    }));
});

function needsTeeth(procedure: ProcedureOption): boolean {
    return procedure.unit !== 'mouth' && !props.selected.length;
}
</script>

<template>
    <div class="flex h-full flex-col gap-3">
        <div class="text-sm">
            <template v-if="selected.length">
                Add a treatment for <span class="font-semibold">{{ formatTeeth(selected) }}</span>
            </template>
            <span v-else class="text-muted-foreground">
                Select teeth on the chart, then click a treatment. Treatments marked "once" need no teeth.
            </span>
        </div>

        <div class="relative">
            <Search class="absolute top-2.5 left-3 size-4 text-muted-foreground" />
            <Input v-model="query" class="pl-9" placeholder="Search treatments" />
        </div>

        <div class="-mx-1 max-h-[26rem] flex-1 space-y-3 overflow-y-auto px-1">
            <div v-for="group in groups" :key="group.category">
                <div class="mb-1 text-xs font-medium text-muted-foreground">
                    {{ CATEGORY_LABELS[group.category] ?? group.category }}
                </div>
                <div class="space-y-1">
                    <button
                        v-for="procedure in group.items"
                        :key="procedure.id"
                        type="button"
                        class="flex w-full items-center gap-3 rounded-md border px-3 py-2 text-left text-sm transition hover:border-primary hover:bg-primary/5 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-border disabled:hover:bg-transparent"
                        :disabled="needsTeeth(procedure)"
                        @click="emit('add', procedure)"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-medium">{{ procedure.name.en }}</span>
                            <span class="text-xs text-muted-foreground">{{ UNIT_LABELS[procedure.unit] }}</span>
                        </span>
                        <span class="shrink-0 tabular-nums">{{ money(Number(procedure.price) * rate, currency) }}</span>
                    </button>
                </div>
            </div>
            <p v-if="!groups.length" class="py-6 text-center text-sm text-muted-foreground">Nothing found.</p>
        </div>
    </div>
</template>

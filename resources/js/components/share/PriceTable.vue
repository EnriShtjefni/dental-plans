<script setup lang="ts">
// The treatments of one visit with prices, in the patient's language.
import { PlayCircle } from '@lucide/vue';
import { itemName } from '@/lib/chart';
import { money } from '@/lib/format';
import { formatTeeth } from '@/lib/teeth';
import type { PlanItem, Translations } from '@/types/plan';

defineProps<{
    items: PlanItem[];
    currency: string;
    language: string;
    t: Translations;
    total: number;
    compact?: boolean;
}>();
</script>

<template>
    <div class="text-[0.92em]">
        <div
            class="grid grid-cols-[1fr_auto] gap-x-4 border-b border-slate-200 pb-1.5 text-xs font-medium tracking-wide text-slate-500 uppercase sm:grid-cols-[1fr_7rem_6rem]"
        >
            <div>{{ t.treatment }}</div>
            <div class="hidden text-right sm:block">{{ t.qty }} × {{ t.unit_price }}</div>
            <div class="text-right">{{ t.price }}</div>
        </div>

        <div
            v-for="item in items"
            :key="item.id"
            class="grid grid-cols-[1fr_auto] gap-x-4 border-b border-slate-100 py-2 sm:grid-cols-[1fr_7rem_6rem]"
            :class="compact ? 'py-1.5' : ''"
        >
            <div class="min-w-0">
                <div class="font-medium text-slate-900">
                    {{ item.label || itemName(item, language) }}
                    <span v-if="item.teeth.length" class="font-normal text-slate-500">
                        ({{ formatTeeth(item.teeth, { upper: t.upper_jaw, lower: t.lower_jaw }) }})
                    </span>
                </div>
                <div v-if="item.note" class="text-xs text-slate-500">{{ item.note }}</div>
                <a
                    v-if="item.video_url"
                    :href="item.video_url"
                    target="_blank"
                    rel="noopener"
                    class="mt-0.5 inline-flex items-center gap-1 text-xs font-medium text-sky-700 hover:underline"
                >
                    <PlayCircle class="size-3.5" />{{ t.watch_video }}
                </a>
                <div class="text-xs text-slate-500 sm:hidden">
                    {{ item.quantity }} × {{ item.unit_price ? money(item.unit_price, currency, language) : t.free }}
                </div>
            </div>
            <div class="hidden text-right text-slate-600 tabular-nums sm:block">
                {{ item.quantity }} × {{ item.unit_price ? money(item.unit_price, currency, language) : t.free }}
            </div>
            <div class="text-right font-medium text-slate-900 tabular-nums">
                {{ item.unit_price ? money(item.quantity * item.unit_price, currency, language) : t.free }}
            </div>
        </div>

        <div class="flex justify-end gap-4 pt-2 font-semibold text-slate-900">
            <span class="text-slate-500">{{ t.visit_total }}</span>
            <span class="tabular-nums">{{ money(total, currency, language) }}</span>
        </div>
    </div>
</template>

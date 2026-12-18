<script setup lang="ts">
import type { Translations } from '@/types/plan';

defineProps<{ t: Translations }>();
</script>

<template>
    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#e24b4b]" />{{ t.legend_caries }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#d6d9df] ring-1 ring-[#97a0ab]" />{{ t.legend_existing }}</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#3ccf7e]" />{{ t.legend_new }}</span>
    </div>
</template>

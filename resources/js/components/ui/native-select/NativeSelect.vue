<script setup lang="ts">
// A plain <select> styled like the other inputs. Simple and reliable for forms.
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const model = defineModel<string | number | null | undefined>();

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <select
        v-model="model"
        data-slot="native-select"
        :class="
            cn(
                'h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-2.5 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm dark:bg-input/30 [&>option]:text-foreground dark:[&>option]:bg-neutral-900',
                props.class,
            )
        "
    >
        <slot />
    </select>
</template>

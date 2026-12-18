<script setup lang="ts">
// On phones the full chart would be tiny, so it keeps a readable width and
// scrolls sideways (starting in the middle). On larger screens it just fits.
import { onMounted, ref } from 'vue';

const scroller = ref<HTMLElement | null>(null);

onMounted(() => {
    const el = scroller.value;

    if (el && el.scrollWidth > el.clientWidth) {
        el.scrollLeft = (el.scrollWidth - el.clientWidth) / 2;
    }
});
</script>

<template>
    <div ref="scroller" class="-mx-5 overflow-x-auto px-5 sm:mx-0 sm:overflow-visible sm:px-0">
        <div class="min-w-[620px] sm:min-w-0">
            <slot />
        </div>
    </div>
</template>

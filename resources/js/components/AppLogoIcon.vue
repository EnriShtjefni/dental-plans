<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <!-- A simple tooth. -->
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 42"
        :class="className"
        v-bind="$attrs"
    >
        <path
            fill="currentColor"
            d="M11.5 2C6 2 2 6.4 2 12.4c0 5.1 2.2 8.4 3.7 12.3 1.3 3.5 1.7 7.9 2.6 11.6.6 2.6 1.9 3.9 3.5 3.9 2.3 0 3-2.5 3.6-5.9.8-4.3 1.6-8.8 4.6-8.8s3.8 4.5 4.6 8.8c.6 3.4 1.3 5.9 3.6 5.9 1.6 0 2.9-1.3 3.5-3.9.9-3.7 1.3-8.1 2.6-11.6 1.5-3.9 3.7-7.2 3.7-12.3C38 6.4 34 2 28.5 2c-3.3 0-5.3 1.6-8.5 1.6S14.8 2 11.5 2Z"
        />
    </svg>
</template>

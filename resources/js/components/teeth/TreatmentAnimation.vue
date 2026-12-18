<script setup lang="ts">
// "Your plan in motion": plays the treatment step by step on the patient's
// own tooth chart (built from the diagnosis and the plan items).
import {
    Hourglass,
    Pause,
    Play,
    RotateCcw,
    SkipBack,
    SkipForward,
} from '@lucide/vue';
import { useResizeObserver } from '@vueuse/core';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { buildSteps } from '@/lib/chart';
import type { AnimationStep } from '@/lib/chart';
import { trans } from '@/lib/format';
import { archOf, slotIndex } from '@/lib/teeth';
import type { Chart, PlanVisit, Translations } from '@/types/plan';
import { SLOT, VIEW_H, VIEW_W, slotX } from './geometry';
import ToothChart from './ToothChart.vue';

const props = withDefaults(
    defineProps<{
        chart: Chart;
        visits: PlanVisit[];
        t: Translations;
        language: string;
        brandColor?: string;
    }>(),
    { brandColor: '#0f766e' },
);

const steps = computed(() => buildSteps(props.chart, props.visits, props.t, props.language));
const index = ref(0);
const playing = ref(false);
const started = ref(false);
const speed = ref(1);
const tick = ref(0);

const step = computed(() => steps.value[Math.min(index.value, steps.value.length - 1)]);
const atEnd = computed(() => index.value >= steps.value.length - 1);

const badge = computed(() =>
    step.value.visitNumber ? trans(props.t.visit, { number: step.value.visitNumber }) : '',
);

let timer: number | undefined;

function schedule(): void {
    window.clearTimeout(timer);

    if (!playing.value) return;

    timer = window.setTimeout(() => {
        if (atEnd.value) {
            playing.value = false;

            return;
        }

        index.value++;
        tick.value++;
        schedule();
    }, step.value.duration / speed.value);
}

function play(): void {
    started.value = true;

    if (atEnd.value) {
        index.value = 0;
        tick.value++;
    }

    playing.value = true;
    schedule();
}

function pause(): void {
    playing.value = false;
    window.clearTimeout(timer);
}

function go(target: number): void {
    started.value = true;
    index.value = Math.max(0, Math.min(target, steps.value.length - 1));
    tick.value++;
    schedule();
}

function restart(): void {
    index.value = 0;
    tick.value++;
    play();
}

function toggleSpeed(): void {
    speed.value = speed.value === 1 ? 1.5 : speed.value === 1.5 ? 2 : 1;
}

// The editor changes the plan while the preview is open.
watch(steps, () => {
    index.value = Math.min(index.value, steps.value.length - 1);
});

// --- Zoom on phones --------------------------------------------------------------
// On a narrow screen the whole mouth is too small to follow, so the view zooms
// in on the jaw being treated in each step (same aspect ratio, so nothing jumps).

interface Box {
    x: number;
    y: number;
    w: number;
    h: number;
}

const FULL: Box = { x: 0, y: 0, w: VIEW_W, h: VIEW_H };
const wrapper = ref<HTMLElement | null>(null);
const narrow = ref(false);
const box = reactive<Box>({ ...FULL });
let frame = 0;

useResizeObserver(wrapper, (entries) => {
    narrow.value = (entries[0]?.contentRect.width ?? 1000) < 600;
});

function targetBox(current: AnimationStep): Box {
    const arches = new Set(current.focus.map(archOf));

    if (!narrow.value || current.kind !== 'item' || arches.size !== 1) {
        return FULL;
    }

    const xs = current.focus.map((fdi) => slotX(slotIndex(fdi)));
    const span = Math.max(...xs) - Math.min(...xs) + SLOT * 3;
    const w = Math.min(VIEW_W, Math.max(VIEW_W / 2, span));
    const h = (w * VIEW_H) / VIEW_W;
    const centre = (Math.max(...xs) + Math.min(...xs)) / 2;
    const x = Math.min(Math.max(centre - w / 2, 0), VIEW_W - w);
    const y = arches.has('upper') ? 0 : VIEW_H - h;

    return { x, y, w, h };
}

function zoomTo(target: Box): void {
    cancelAnimationFrame(frame);

    const from = { ...box };
    const start = performance.now();
    const duration = 650;

    const tickFrame = (now: number) => {
        const t = Math.min(1, (now - start) / duration);
        const eased = t < 0.5 ? 2 * t * t : 1 - (-2 * t + 2) ** 2 / 2;

        box.x = from.x + (target.x - from.x) * eased;
        box.y = from.y + (target.y - from.y) * eased;
        box.w = from.w + (target.w - from.w) * eased;
        box.h = from.h + (target.h - from.h) * eased;

        if (t < 1) frame = requestAnimationFrame(tickFrame);
    };

    frame = requestAnimationFrame(tickFrame);
}

watch([step, narrow], () => zoomTo(targetBox(step.value)));

const viewBox = computed(() => `${box.x.toFixed(1)} ${box.y.toFixed(1)} ${box.w.toFixed(1)} ${box.h.toFixed(1)}`);

onBeforeUnmount(() => {
    window.clearTimeout(timer);
    cancelAnimationFrame(frame);
});

defineExpose({ play, pause });
</script>

<template>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-900 shadow-sm">
        <div class="flex min-h-[4.25rem] items-start justify-between gap-3 px-4 pt-4 sm:px-6">
            <div class="min-w-0">
                <div class="h-4 text-xs font-semibold tracking-wide uppercase" :style="{ color: brandColor }">
                    {{ badge }}
                </div>
                <Transition name="caption" mode="out-in">
                    <div :key="step.key">
                        <h3 class="text-base leading-snug font-semibold sm:text-lg">
                            {{ step.title }}
                        </h3>
                        <p v-if="step.subtitle" class="text-sm text-slate-500">
                            {{ step.subtitle }}
                        </p>
                    </div>
                </Transition>
            </div>
            <div class="shrink-0 pt-0.5 text-xs text-slate-400 tabular-nums">
                {{ index + 1 }} / {{ steps.length }}
            </div>
        </div>

        <div ref="wrapper" class="relative px-1 sm:px-3">
            <ToothChart
                :state="step.state"
                variant="realistic"
                animated
                :view-box="viewBox"
                :focus="step.focus"
                :tool="step.tool"
                :step-key="`${step.key}-${tick}`"
            />

            <Transition name="caption">
                <div
                    v-if="step.kind === 'healing'"
                    class="pointer-events-none absolute inset-0 flex items-center justify-center"
                >
                    <div class="flex items-center gap-2 rounded-full bg-white/95 px-4 py-2 text-sm font-medium shadow-md ring-1 ring-slate-200">
                        <Hourglass class="size-4 animate-pulse" :style="{ color: brandColor }" />
                        {{ step.title }}
                    </div>
                </div>
            </Transition>

            <button
                v-if="!started"
                type="button"
                class="absolute inset-0 flex items-center justify-center bg-white/30 transition hover:bg-white/10"
                :aria-label="t.play"
                @click="play"
            >
                <span
                    class="flex size-16 items-center justify-center rounded-full text-white shadow-xl ring-8 ring-white/60 sm:size-20"
                    :style="{ background: brandColor }"
                >
                    <Play class="ml-1 size-7 fill-current sm:size-8" />
                </span>
            </button>
        </div>

        <div class="flex gap-1 px-4 pt-2 sm:px-6">
            <button
                v-for="(s, i) in steps"
                :key="s.key"
                type="button"
                class="h-1.5 flex-1 rounded-full transition-colors"
                :style="{ background: i <= index ? brandColor : '#e2e8f0' }"
                :title="s.title"
                :aria-label="s.title"
                @click="go(i)"
            />
        </div>

        <div class="flex items-center justify-between gap-2 px-3 py-3 sm:px-5">
            <div class="flex items-center gap-1">
                <button type="button" class="control" :aria-label="t.replay" :title="t.replay" @click="restart">
                    <RotateCcw class="size-4" />
                </button>
                <button type="button" class="control" :aria-label="t.previous" :title="t.previous" :disabled="index === 0" @click="go(index - 1)">
                    <SkipBack class="size-4" />
                </button>
                <button
                    type="button"
                    class="flex h-10 items-center gap-2 rounded-full px-4 text-sm font-semibold text-white shadow-sm"
                    :style="{ background: brandColor }"
                    @click="playing ? pause() : play()"
                >
                    <Pause v-if="playing" class="size-4 fill-current" />
                    <Play v-else class="size-4 fill-current" />
                    {{ playing ? t.pause : atEnd && started ? t.replay : t.play }}
                </button>
                <button type="button" class="control" :aria-label="t.next" :title="t.next" :disabled="atEnd" @click="go(index + 1)">
                    <SkipForward class="size-4" />
                </button>
            </div>
            <button type="button" class="control w-auto px-3 text-xs font-semibold tabular-nums" :title="t.speed" @click="toggleSpeed">
                {{ speed }}×
            </button>
        </div>
    </div>
</template>

<style scoped>
.control {
    display: inline-flex;
    height: 2.25rem;
    min-width: 2.25rem;
    align-items: center;
    justify-content: center;
    border-radius: 9999px;
    color: #475569;
    transition: background-color 0.15s ease;
}
.control:hover:not(:disabled) {
    background: #f1f5f9;
}
.control:disabled {
    opacity: 0.35;
}

.caption-enter-active,
.caption-leave-active {
    transition:
        opacity 0.25s ease,
        transform 0.25s ease;
}
.caption-enter-from {
    opacity: 0;
    transform: translateY(4px);
}
.caption-leave-to {
    opacity: 0;
    transform: translateY(-4px);
}
</style>

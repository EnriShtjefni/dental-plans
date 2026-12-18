<script setup lang="ts">
// The 32-tooth chart (FDI numbering). Used for the clickable chart in the
// editor, the static charts on the patient page / PDF, and the animation.
import { computed, onBeforeUnmount, ref, useId, watch } from 'vue';
import { emptyTooth, has, isGone } from '@/lib/chart';
import type { MouthState, ToolKind, ToothState } from '@/lib/chart';
import { LOWER, UPPER, archOf, slotIndex } from '@/lib/teeth';
import ToothLayer from './ToothLayer.vue';
import {
    COLORS,
    DIVIDER_Y,
    LABEL_LOWER_Y,
    LABEL_UPPER_Y,
    LOWER_CEJ,
    SLOT,
    UPPER_CEJ,
    VIEW_H,
    VIEW_W,
    dimsFor,
    GUM_TOP,
    gumPaths,
    slotX,
} from './geometry';

const props = withDefaults(
    defineProps<{
        state: MouthState;
        variant?: 'chart' | 'realistic';
        animated?: boolean;
        selectable?: boolean;
        selected?: number[];
        focus?: number[];
        circled?: number[];
        tool?: ToolKind | null;
        /** Changes on every animation step, to restart the tool animation. */
        stepKey?: string | number;
        showLabels?: boolean;
        /** Show only part of the chart (e.g. zoomed on the treated teeth). */
        viewBox?: string;
    }>(),
    {
        variant: 'chart',
        animated: false,
        selectable: false,
        selected: () => [],
        focus: () => [],
        circled: () => [],
        tool: null,
        stepKey: 0,
        showLabels: true,
        viewBox: undefined,
    },
);

const emit = defineEmits<{ toggle: [fdi: number, event: MouseEvent] }>();

const uid = `tc${useId().replace(/[^a-zA-Z0-9]/g, '')}`;

const rows = [
    { arch: 'upper' as const, teeth: UPPER, transform: `translate(0 ${UPPER_CEJ})` },
    { arch: 'lower' as const, teeth: LOWER, transform: `translate(0 ${LOWER_CEJ}) scale(1 -1)` },
];

const toothAt = (fdi: number): ToothState => props.state.teeth[fdi] ?? emptyTooth();

const gums = computed(() => ({
    upper: gumPaths(UPPER.map((fdi) => !isGone(toothAt(fdi)))),
    lower: gumPaths(LOWER.map((fdi) => !isGone(toothAt(fdi)))),
}));

/** Bridges: join neighbours of the same bridge, or a pontic and a crowned neighbour. */
function connects(a: number, b: number): boolean {
    const ta = toothAt(a);
    const tb = toothAt(b);

    if (isGone(ta) || isGone(tb)) return false;
    if (ta.group && ta.group === tb.group) return true;

    const crowned = (t: ToothState) => has(t, 'crown') || has(t, 'pontic');

    return (has(ta, 'pontic') && crowned(tb)) || (has(tb, 'pontic') && crowned(ta));
}

const connectRight = computed(() => {
    const map: Record<number, boolean> = {};

    for (const row of [UPPER, LOWER]) {
        row.forEach((fdi, i) => {
            map[fdi] = i < row.length - 1 && connects(fdi, row[i + 1]);
        });
    }

    return map;
});

const focusSet = computed(() => new Set(props.focus));
const selectedSet = computed(() => new Set(props.selected));
const circledSet = computed(() => new Set(props.circled));

/** Time between teeth when a procedure is done on several teeth. */
const stagger = computed(() =>
    props.focus.length > 1 ? Math.min(360, 1500 / props.focus.length) : 0,
);

function delayFor(fdi: number): number {
    if (!props.animated) return 0;

    const index = props.focus.indexOf(fdi);

    return index === -1 ? 150 : 380 + index * stagger.value;
}

// --- Tools (drill, sparkles, whitening light) --------------------------------

const toolIndex = ref(0);
const toolVisible = ref(false);
let timers: number[] = [];

function clearTimers(): void {
    timers.forEach((timer) => window.clearTimeout(timer));
    timers = [];
}

function startTool(): void {
    clearTimers();
    toolIndex.value = 0;
    toolVisible.value = false;

    if (!props.animated || !props.tool || !props.focus.length || typeof window === 'undefined') {
        return;
    }

    const count = props.focus.length;

    if (props.tool === 'drill') {
        timers.push(window.setTimeout(() => (toolVisible.value = true), 40));

        for (let i = 1; i < count; i++) {
            timers.push(window.setTimeout(() => (toolIndex.value = i), 380 + i * stagger.value - 260));
        }

        timers.push(window.setTimeout(() => (toolVisible.value = false), 380 + count * stagger.value + 380));
    } else {
        toolVisible.value = true;
        timers.push(window.setTimeout(() => (toolVisible.value = false), 2800));
    }
}

watch(() => [props.stepKey, props.tool], startTool, { immediate: true });
onBeforeUnmount(clearTimers);

function crownTip(fdi: number): { x: number; y: number; upper: boolean } {
    const upper = archOf(fdi) === 'upper';
    const h = dimsFor(fdi).h;

    return {
        x: slotX(slotIndex(fdi)),
        y: upper ? UPPER_CEJ + h + 2 : LOWER_CEJ - h - 2,
        upper,
    };
}

const drill = computed(() => {
    const fdi = props.focus[Math.min(toolIndex.value, props.focus.length - 1)];

    return fdi ? crownTip(fdi) : null;
});

const sparkles = computed(() => {
    const teeth = props.focus;
    const step = Math.max(1, Math.ceil(teeth.length / 12));

    return teeth
        .filter((_, i) => i % step === 0)
        .map((fdi, i) => {
            const upper = archOf(fdi) === 'upper';
            const h = dimsFor(fdi).h;

            return {
                key: `${fdi}`,
                x: slotX(slotIndex(fdi)) + (i % 2 ? 8 : -8),
                y: upper ? UPPER_CEJ + h * 0.45 : LOWER_CEJ - h * 0.45,
                delay: i * 140,
            };
        });
});

function labelY(fdi: number): number {
    return archOf(fdi) === 'upper' ? LABEL_UPPER_Y : LABEL_LOWER_Y;
}

function hitBox(fdi: number) {
    const upper = archOf(fdi) === 'upper';

    return {
        x: slotX(slotIndex(fdi)) - SLOT / 2 + 1,
        y: upper ? UPPER_CEJ - 100 : LABEL_LOWER_Y - 15,
        width: SLOT - 2,
        height: upper ? LABEL_UPPER_Y + 15 - (UPPER_CEJ - 100) : LOWER_CEJ + 100 - (LABEL_LOWER_Y - 15),
    };
}
</script>

<template>
    <svg
        :viewBox="viewBox ?? `0 0 ${VIEW_W} ${VIEW_H}`"
        class="block h-auto w-full select-none"
        role="img"
        font-family="inherit"
    >
        <defs>
            <!-- Gum fades out towards the roots, so roots and implants stay visible. -->
            <linearGradient :id="`${uid}-gum`" gradientUnits="userSpaceOnUse" x1="0" :y1="GUM_TOP" x2="0" y2="10">
                <stop offset="0" :stop-color="COLORS.gum" stop-opacity="0" />
                <stop offset="0.55" :stop-color="COLORS.gum" :stop-opacity="variant === 'chart' ? 0.35 : 0.5" />
                <stop offset="1" :stop-color="COLORS.gum" :stop-opacity="variant === 'chart' ? 0.7 : 0.9" />
            </linearGradient>
            <linearGradient :id="`${uid}-light`" x1="0" x2="1" y1="0" y2="0">
                <stop offset="0" stop-color="#93c5fd" stop-opacity="0" />
                <stop offset="0.5" stop-color="#bfdbfe" stop-opacity="0.85" />
                <stop offset="1" stop-color="#93c5fd" stop-opacity="0" />
            </linearGradient>
        </defs>

        <rect :width="VIEW_W" :height="VIEW_H" rx="22" :fill="COLORS.background" />

        <g v-for="row in rows" :key="row.arch" :transform="row.transform">
            <rect x="34" y="-150" width="932" height="146" rx="26" :fill="COLORS.bone" />

            <g v-for="(fdi, i) in row.teeth" :key="`root-${fdi}`" :transform="`translate(${slotX(i)} 0)`">
                <ToothLayer
                    layer="root"
                    :fdi="fdi"
                    :tooth="toothAt(fdi)"
                    :uid="uid"
                    :variant="variant"
                    :animated="animated"
                    :delay="delayFor(fdi)"
                />
            </g>

            <path :d="gums[row.arch].area" :fill="`url(#${uid}-gum)`" />
            <path :d="gums[row.arch].margin" fill="none" :stroke="COLORS.gumEdge" stroke-width="1.3" stroke-linejoin="round" />

            <g v-for="(fdi, i) in row.teeth" :key="`crown-${fdi}`" :transform="`translate(${slotX(i)} 0)`">
                <ToothLayer
                    layer="crown"
                    :fdi="fdi"
                    :tooth="toothAt(fdi)"
                    :uid="uid"
                    :variant="variant"
                    :animated="animated"
                    :whitened="state.whitened"
                    :focused="animated && focusSet.has(fdi)"
                    :connect-right="connectRight[fdi]"
                    :delay="delayFor(fdi)"
                />
            </g>
        </g>

        <!-- Tooth numbers -->
        <g v-if="showLabels">
            <line x1="40" :y1="DIVIDER_Y" x2="960" :y2="DIVIDER_Y" stroke="#d5dbe3" stroke-width="1.2" />
            <line x1="500" :y1="DIVIDER_Y - 34" x2="500" :y2="DIVIDER_Y + 34" stroke="#d5dbe3" stroke-width="1.2" />
            <g v-for="fdi in [...UPPER, ...LOWER]" :key="`label-${fdi}`">
                <circle
                    v-if="selectedSet.has(fdi) || circledSet.has(fdi)"
                    :cx="slotX(slotIndex(fdi))"
                    :cy="labelY(fdi)"
                    r="13.5"
                    :fill="selectedSet.has(fdi) ? COLORS.selection : '#ffffff'"
                    :stroke="selectedSet.has(fdi) ? COLORS.selection : '#7b8794'"
                    stroke-width="1.3"
                />
                <text
                    :x="slotX(slotIndex(fdi))"
                    :y="labelY(fdi) + 5"
                    text-anchor="middle"
                    font-size="15"
                    :font-weight="selectedSet.has(fdi) || circledSet.has(fdi) ? 700 : 500"
                    :fill="selectedSet.has(fdi) ? '#ffffff' : isGone(toothAt(fdi)) ? '#a3acb8' : '#475569'"
                >
                    {{ fdi }}
                </text>
            </g>
        </g>

        <!-- Selection (editor) -->
        <g v-if="selectable">
            <rect
                v-for="fdi in selected"
                :key="`sel-${fdi}`"
                v-bind="hitBox(fdi)"
                rx="12"
                fill="rgba(37,99,235,0.08)"
                :stroke="COLORS.selection"
                stroke-width="2"
                pointer-events="none"
            />
            <rect
                v-for="fdi in [...UPPER, ...LOWER]"
                :key="`hit-${fdi}`"
                v-bind="hitBox(fdi)"
                rx="12"
                class="tooth-hit"
                @click="emit('toggle', fdi, $event)"
            >
                <title>{{ fdi }}</title>
            </rect>
        </g>

        <!-- Drill -->
        <Transition name="tool">
            <g
                v-if="animated && tool === 'drill' && toolVisible && drill"
                class="tool-move"
                :style="{ transform: `translate(${drill.x}px, ${drill.y}px)` }"
            >
                <g :transform="drill.upper ? undefined : 'scale(1 -1)'">
                    <g class="tool-buzz">
                        <path d="M -1.6 -2 L 1.6 -2 L 1.2 11 L -1.2 11 Z" fill="#b8c1cc" />
                        <circle cx="0" cy="-2" r="2.6" fill="#dfe5eb" stroke="#8d98a6" stroke-width="0.8" />
                        <rect x="-8" y="10" width="16" height="18" rx="6" fill="#eef2f6" stroke="#8d98a6" stroke-width="1.5" />
                        <path d="M -4 26 L 6 26 L 34 118 L 22 122 Z" fill="#e3e8ee" stroke="#8d98a6" stroke-width="1.5" stroke-linejoin="round" />
                        <path d="M 22 122 L 34 118 L 41 142 L 29 146 Z" fill="#cdd5de" stroke="#8d98a6" stroke-width="1.5" stroke-linejoin="round" />
                    </g>
                </g>
            </g>
        </Transition>

        <!-- Cleaning / final sparkle -->
        <g v-if="animated && tool === 'sparkle' && toolVisible">
            <g v-for="spark in sparkles" :key="`spark-${spark.key}-${stepKey}`" :transform="`translate(${spark.x} ${spark.y})`">
                <path
                    class="sparkle"
                    :style="{ animationDelay: `${spark.delay}ms` }"
                    d="M 0 -10 L 2.4 -2.4 L 10 0 L 2.4 2.4 L 0 10 L -2.4 2.4 L -10 0 L -2.4 -2.4 Z"
                    fill="#ffffff"
                    stroke="#f5c542"
                    stroke-width="1.2"
                />
            </g>
        </g>

        <!-- Whitening light -->
        <g v-if="animated && tool === 'light' && toolVisible" pointer-events="none">
            <rect class="light-sweep" x="-240" :y="UPPER_CEJ - 6" width="220" height="74" :fill="`url(#${uid}-light)`" />
            <rect class="light-sweep" x="-240" :y="LOWER_CEJ - 68" width="220" height="74" :fill="`url(#${uid}-light)`" />
        </g>
    </svg>
</template>

<style scoped>
.tooth-hit {
    fill: transparent;
    cursor: pointer;
}
.tooth-hit:hover {
    fill: rgba(37, 99, 235, 0.06);
}

.tool-move {
    transition: transform 0.28s ease;
}

.tool-buzz {
    animation: buzz 0.12s linear infinite;
}

@keyframes buzz {
    0% {
        transform: translate(0, 0);
    }
    25% {
        transform: translate(0.8px, -0.6px);
    }
    50% {
        transform: translate(-0.8px, 0.6px);
    }
    75% {
        transform: translate(0.6px, 0.8px);
    }
    100% {
        transform: translate(0, 0);
    }
}

.tool-enter-active,
.tool-leave-active {
    transition: opacity 0.25s ease;
}
.tool-enter-from,
.tool-leave-to {
    opacity: 0;
}

.sparkle {
    transform-box: fill-box;
    transform-origin: center;
    animation: sparkle 1.3s ease-in-out both;
}

@keyframes sparkle {
    0% {
        transform: scale(0) rotate(0deg);
        opacity: 0;
    }
    40% {
        transform: scale(1.15) rotate(25deg);
        opacity: 1;
    }
    100% {
        transform: scale(0) rotate(60deg);
        opacity: 0;
    }
}

.light-sweep {
    animation: sweep 2.4s ease-in-out both;
}

@keyframes sweep {
    from {
        transform: translateX(0);
    }
    to {
        transform: translateX(1260px);
    }
}
</style>

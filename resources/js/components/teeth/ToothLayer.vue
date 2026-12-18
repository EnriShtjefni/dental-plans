<script setup lang="ts">
// Draws one tooth. The chart draws every tooth twice: first the "root" layer
// (bone grafts, roots, implants), then the gum, then the "crown" layer
// (crowns, fillings, caries…), so the gum sits between roots and crowns.
import { computed } from 'vue';
import type { ToothState } from '@/lib/chart';
import { archOf, toothType } from '@/lib/teeth';
import type { Condition } from '@/types/plan';
import {
    ABUTMENT_PATH,
    COLORS,
    IMPLANT_PATH,
    IMPLANT_THREADS,
    SLOT,
    apexes,
    canalPaths,
    cariesShape,
    crownPath,
    dimsFor,
    fillingPath,
    postPath,
    rootPath,
    stumpPath,
    veneerPath,
} from './geometry';

const props = withDefaults(
    defineProps<{
        fdi: number;
        tooth: ToothState;
        layer: 'root' | 'crown';
        uid: string;
        variant?: 'chart' | 'realistic';
        animated?: boolean;
        whitened?: boolean;
        focused?: boolean;
        connectRight?: boolean;
        /** Delay (ms) before this tooth's changes appear, so the drill gets there first. */
        delay?: number;
    }>(),
    {
        variant: 'chart',
        animated: false,
        whitened: false,
        focused: false,
        connectRight: false,
        delay: 0,
    },
);

const SINUS_GRANULES = [
    [-18, -104, 2.2], [-6, -96, 1.8], [6, -106, 2], [17, -95, 2.3], [-12, -90, 1.6], [12, -99, 1.5],
];
const GRAFT_GRANULES = [
    [-14, -36, 2.2], [-4, -24, 2], [8, -38, 1.8], [15, -20, 2.3], [-15, -16, 1.7], [3, -12, 1.6],
];

const d = computed(() => dimsFor(props.fdi));
const type = computed(() => toothType(props.fdi));
const isChart = computed(() => props.variant === 'chart');
const isUpper = computed(() => archOf(props.fdi) === 'upper');

const is = (condition: Condition) => props.tooth.conditions.includes(condition);
const isNew = (condition: Condition) => props.tooth.planned.includes(condition);

const gone = computed(() => is('missing'));
const implant = computed(() => is('implant'));
const prosthetic = computed(() => is('denture') || is('hybrid'));
const hasRoot = computed(() => !gone.value && !implant.value && !is('pontic') && !prosthetic.value);

type CrownKind = 'none' | 'natural' | 'crown' | 'temp' | 'stump' | 'prosthetic';

const crownKind = computed<CrownKind>(() => {
    if (gone.value) return 'none';
    if (prosthetic.value) return 'prosthetic';
    if (is('crown')) return 'crown';
    if (is('temp_crown')) return 'temp';
    if (implant.value) return 'none';
    if (is('pontic')) return 'crown';
    if (is('radix')) return 'stump';

    return 'natural';
});

const crownIsNew = computed(() =>
    (['crown', 'temp_crown', 'pontic', 'hybrid', 'denture'] as Condition[]).some(isNew),
);

const worn = computed(() => crownKind.value === 'natural' && is('worn'));
const crownD = computed(() =>
    crownKind.value === 'stump' ? stumpPath(d.value) : crownPath(d.value, type.value, worn.value),
);

const crownFill = computed(() => {
    switch (crownKind.value) {
        case 'natural':
            return props.whitened || isChart.value ? COLORS.white : COLORS.enamel;
        case 'stump':
            return '#eadcbf';
        case 'temp':
            return isChart.value ? (crownIsNew.value ? COLORS.plannedSoft : COLORS.existing) : '#f2e9d3';
        default:
            return isChart.value ? (crownIsNew.value ? COLORS.planned : COLORS.existing) : '#fefefc';
    }
});

const crownStroke = computed(() => {
    if (crownKind.value === 'natural' || crownKind.value === 'stump') return COLORS.enamelStroke;
    if (isChart.value) return crownIsNew.value ? COLORS.plannedStroke : COLORS.existingStroke;

    return '#b4bdc8';
});

const metalFill = (condition: Condition) =>
    isChart.value ? (isNew(condition) ? COLORS.planned : COLORS.existing) : COLORS.titanium;
const metalStroke = (condition: Condition) =>
    isChart.value ? (isNew(condition) ? COLORS.plannedStroke : COLORS.existingStroke) : COLORS.titaniumStroke;

const canalColor = computed(() => {
    if (isNew('root_canal')) return isChart.value ? COLORS.plannedStroke : COLORS.canal;

    return COLORS.canalExisting;
});

const graftFill = (condition: Condition) =>
    isChart.value && isNew(condition) ? COLORS.plannedSoft : COLORS.graft;
const graftDot = (condition: Condition) =>
    isChart.value && isNew(condition) ? COLORS.plannedStroke : COLORS.graftDot;

const showSurfaces = computed(() => ['natural', 'crown', 'temp'].includes(crownKind.value));

const fillings = computed(() =>
    props.tooth.filling.map((surface) => {
        const fresh = props.tooth.plannedFilling.includes(surface);
        let fill: string = COLORS.amalgam;

        if (fresh) {
            fill = isChart.value ? COLORS.planned : '#fffaf0';
        } else if (is('inlay')) {
            fill = '#cfd8e3';
        }

        return {
            key: `fill-${surface}`,
            d: fillingPath(surface, d.value, props.fdi),
            fill,
            stroke: fresh && !isChart.value ? '#d9c9a6' : 'none',
        };
    }),
);

const caries = computed(() =>
    props.tooth.caries.map((surface) => ({
        key: `caries-${surface}`,
        dashed: surface === 'L',
        ...cariesShape(surface, d.value, props.fdi),
    })),
);

const gloss = computed(() => {
    const hw = d.value.w / 2;
    const h = d.value.h;

    return `M ${-hw * 0.55} ${h * 0.22} Q ${-hw * 0.72} ${h * 0.48} ${-hw * 0.52} ${h * 0.72}`;
});

const fracture = computed(() => {
    const hw = d.value.w / 2;
    const h = d.value.h;

    return `M ${-hw * 0.25} ${h * 0.98} L ${-hw * 0.02} ${h * 0.72} L ${hw * 0.16} ${h * 0.8} L ${hw * 0.32} ${h * 0.5}`;
});

const clipId = computed(() => `${props.uid}-clip-${props.fdi}`);
const styleVars = computed(() => ({ '--d': `${props.animated ? props.delay : 0}ms` }));

/** Transition names are only used while animating; static charts change instantly. */
const tn = (name: string) => (props.animated ? name : 'static');
const crownTransition = computed(() => tn(gone.value ? 'pull' : 'crown'));
</script>

<template>
    <!-- Root layer: bone work, roots and implants (covered by the gum). -->
    <g v-if="layer === 'root'" :style="styleVars">
        <Transition :name="tn('grow')" :css="animated">
            <g v-if="is('sinus_lift') && isUpper">
                <rect :x="-SLOT / 2" y="-116" :width="SLOT" height="30" rx="9" :fill="graftFill('sinus_lift')" />
                <circle
                    v-for="([x, y, r], i) in SINUS_GRANULES"
                    :key="i"
                    :cx="x"
                    :cy="y"
                    :r="r"
                    :fill="graftDot('sinus_lift')"
                />
            </g>
        </Transition>

        <Transition :name="tn('grow')" :css="animated">
            <g v-if="is('bone_graft')">
                <rect :x="-SLOT / 2 + 5" y="-46" :width="SLOT - 10" height="38" rx="11" :fill="graftFill('bone_graft')" />
                <circle
                    v-for="([x, y, r], i) in GRAFT_GRANULES"
                    :key="i"
                    :cx="x"
                    :cy="y"
                    :r="r"
                    :fill="graftDot('bone_graft')"
                />
            </g>
        </Transition>

        <Transition :name="tn('pull')" :css="animated">
            <g v-if="hasRoot">
                <path :d="rootPath(d)" :fill="COLORS.root" :stroke="COLORS.rootStroke" stroke-width="1.2" />
                <Transition :name="tn('fade')" :css="animated">
                    <g v-if="is('root_canal')">
                        <path
                            v-for="(canal, i) in canalPaths(d)"
                            :key="i"
                            :d="canal"
                            :stroke="canalColor"
                            stroke-width="3"
                            stroke-linecap="round"
                            fill="none"
                        />
                    </g>
                </Transition>
                <Transition :name="tn('pop')" :css="animated">
                    <path v-if="is('post')" :d="postPath(d)" :fill="metalFill('post')" :stroke="metalStroke('post')" stroke-width="0.8" />
                </Transition>
                <Transition :name="tn('fade')" :css="animated">
                    <g v-if="is('cyst')">
                        <circle
                            v-for="(apex, i) in apexes(d)"
                            :key="i"
                            :cx="apex.x"
                            :cy="apex.y"
                            r="9"
                            fill="rgba(226,75,75,0.22)"
                            :stroke="COLORS.caries"
                            stroke-width="1.6"
                        />
                    </g>
                </Transition>
            </g>
        </Transition>

        <Transition :name="tn('implant')" :css="animated">
            <g v-if="implant">
                <path :d="IMPLANT_PATH" :fill="metalFill('implant')" :stroke="metalStroke('implant')" stroke-width="1.2" />
                <path :d="IMPLANT_THREADS" :stroke="metalStroke('implant')" stroke-width="1.4" fill="none" />
            </g>
        </Transition>
    </g>

    <!-- Crown layer: everything above the gum. -->
    <g v-else :style="styleVars">
        <Transition :name="tn('fade')" :css="animated">
            <rect
                v-if="focused"
                class="focus-glow"
                :x="-SLOT / 2 + 3"
                y="-106"
                :width="SLOT - 6"
                :height="d.h + 120"
                rx="20"
                :fill="COLORS.planned"
                fill-opacity="0.16"
            />
        </Transition>

        <Transition :name="tn('crown')" :css="animated">
            <rect
                v-if="prosthetic"
                :x="-SLOT / 2 - 0.6"
                y="-18"
                :width="SLOT + 1.2"
                height="27"
                :fill="COLORS.flange"
            />
        </Transition>

        <Transition :name="tn('pop')" :css="animated">
            <path
                v-if="implant && (is('abutment') || crownKind !== 'none')"
                :d="ABUTMENT_PATH"
                :fill="metalFill(is('abutment') ? 'abutment' : 'implant')"
                :stroke="metalStroke(is('abutment') ? 'abutment' : 'implant')"
                stroke-width="1.1"
            />
        </Transition>

        <Transition :name="tn('fade')" :css="animated">
            <rect
                v-if="connectRight"
                x="0"
                :y="d.h * 0.3"
                :width="SLOT"
                :height="d.h * 0.26"
                rx="3"
                :fill="crownFill"
                :stroke="crownStroke"
                stroke-width="1"
            />
        </Transition>

        <Transition :name="crownTransition" :css="animated">
            <g v-if="crownKind !== 'none'" :key="`${crownKind}-${worn}`">
                <path
                    class="crown-shape"
                    :d="crownD"
                    :style="{ fill: crownFill }"
                    :stroke="crownStroke"
                    stroke-width="1.4"
                    stroke-linejoin="round"
                    :stroke-dasharray="crownKind === 'temp' ? '3 2' : undefined"
                />
                <path
                    v-if="!isChart && crownKind !== 'stump'"
                    :d="gloss"
                    stroke="#ffffff"
                    stroke-opacity="0.7"
                    stroke-width="3"
                    stroke-linecap="round"
                    fill="none"
                />
            </g>
        </Transition>

        <clipPath :id="clipId">
            <path :d="crownD" />
        </clipPath>

        <g v-if="showSurfaces" :clip-path="`url(#${clipId})`">
            <TransitionGroup :name="tn('pop')" :css="animated" tag="g">
                <path
                    v-for="filling in fillings"
                    :key="filling.key"
                    :d="filling.d"
                    :fill="filling.fill"
                    :stroke="filling.stroke"
                    stroke-width="1"
                />
            </TransitionGroup>
            <TransitionGroup :name="tn('fade')" :css="animated" tag="g">
                <ellipse
                    v-for="spot in caries"
                    :key="spot.key"
                    :cx="spot.cx"
                    :cy="spot.cy"
                    :rx="spot.rx"
                    :ry="spot.ry"
                    :fill="COLORS.caries"
                    :fill-opacity="spot.dashed ? 0.45 : 0.9"
                    :stroke="COLORS.cariesStroke"
                    stroke-width="1"
                    :stroke-dasharray="spot.dashed ? '2 2' : undefined"
                />
            </TransitionGroup>
        </g>

        <Transition :name="tn('crown')" :css="animated">
            <path
                v-if="is('veneer') && crownKind === 'natural'"
                :d="veneerPath(d, type)"
                :fill="isChart ? (isNew('veneer') ? COLORS.plannedSoft : '#eceff3') : '#ffffff'"
                :stroke="isChart ? (isNew('veneer') ? COLORS.plannedStroke : COLORS.existingStroke) : '#cbd5e1'"
                stroke-width="1.3"
                transform="translate(0 4)"
            />
        </Transition>

        <path
            v-if="is('fracture') && crownKind !== 'none'"
            :d="fracture"
            fill="none"
            :stroke="COLORS.cariesStroke"
            stroke-width="1.8"
            stroke-linejoin="round"
        />

        <g v-if="is('mobile') && crownKind !== 'none'" fill="none" :stroke="COLORS.label" stroke-width="1.5" stroke-linecap="round">
            <path :d="`M ${-d.w / 2 - 5} ${d.h * 0.35} q -4 ${d.h * 0.15} 0 ${d.h * 0.3}`" />
            <path :d="`M ${d.w / 2 + 5} ${d.h * 0.35} q 4 ${d.h * 0.15} 0 ${d.h * 0.3}`" />
        </g>

        <Transition :name="tn('fade')" :css="animated">
            <g v-if="isChart && gone && tooth.extracted" :stroke="COLORS.plannedStroke" stroke-width="3" stroke-linecap="round">
                <path d="M -7 18 L 7 32 M 7 18 L -7 32" />
            </g>
        </Transition>
    </g>
</template>

<style scoped>
.crown-shape {
    transition: fill 1.2s ease;
}

.focus-glow {
    animation: glow 1.6s ease-in-out infinite;
}

@keyframes glow {
    0%,
    100% {
        fill-opacity: 0.08;
    }
    50% {
        fill-opacity: 0.24;
    }
}

/* New crowns, veneers and prostheses slide in from the biting side. */
.crown-enter-active {
    transition:
        transform 0.75s cubic-bezier(0.2, 0.8, 0.25, 1) var(--d),
        opacity 0.45s ease var(--d);
}
.crown-enter-from {
    transform: translateY(34px);
    opacity: 0;
}
.crown-leave-active {
    transition: opacity 0.35s ease var(--d);
}
.crown-leave-to {
    opacity: 0;
}

/* Extraction: the tooth wiggles, then comes out. */
.pull-leave-active {
    animation: tooth-pull 1.05s ease-in var(--d) forwards;
}
.pull-enter-active {
    transition: opacity 0.5s ease var(--d);
}
.pull-enter-from {
    opacity: 0;
}

@keyframes tooth-pull {
    0% {
        transform: translate(0, 0);
        opacity: 1;
    }
    10% {
        transform: translate(-2.5px, 0);
    }
    20% {
        transform: translate(2.5px, 0);
    }
    30% {
        transform: translate(-2.5px, 0);
    }
    40% {
        transform: translate(2px, 3px);
    }
    100% {
        transform: translate(0, 95px);
        opacity: 0;
    }
}

/* Implant: screwed into the bone in small steps. */
.implant-enter-active {
    animation: implant-in 1.25s cubic-bezier(0.25, 0.75, 0.3, 1) var(--d) both;
}
.implant-leave-active {
    transition: opacity 0.4s ease;
}
.implant-leave-to {
    opacity: 0;
}

@keyframes implant-in {
    0% {
        transform: translateY(80px);
        opacity: 0;
    }
    20% {
        opacity: 1;
    }
    40% {
        transform: translate(-1px, 46px);
    }
    60% {
        transform: translate(1px, 24px);
    }
    80% {
        transform: translate(-1px, 8px);
    }
    100% {
        transform: translate(0, 0);
        opacity: 1;
    }
}

.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.55s ease var(--d);
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.pop-enter-active {
    transition:
        transform 0.5s cubic-bezier(0.3, 1.6, 0.5, 1) var(--d),
        opacity 0.35s ease var(--d);
    transform-box: fill-box;
    transform-origin: center;
}
.pop-enter-from {
    transform: scale(0.2);
    opacity: 0;
}
.pop-leave-active {
    transition: opacity 0.4s ease var(--d);
}
.pop-leave-to {
    opacity: 0;
}

.grow-enter-active {
    transition:
        transform 0.8s cubic-bezier(0.2, 0.8, 0.3, 1) var(--d),
        opacity 0.6s ease var(--d);
    transform-box: fill-box;
    transform-origin: center;
}
.grow-enter-from {
    transform: scaleY(0.1);
    opacity: 0;
}
.grow-leave-active {
    transition: opacity 0.4s ease;
}
.grow-leave-to {
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .focus-glow {
        animation: none;
    }
}
</style>

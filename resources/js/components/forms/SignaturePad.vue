<script setup lang="ts">
// A box to sign in with a finger, pen or mouse. The value is an SVG path.
import { Eraser } from '@lucide/vue';
import { ref, useTemplateRef } from 'vue';
import {
    SIGNATURE_HEIGHT,
    SIGNATURE_VIEW_BOX,
    SIGNATURE_WIDTH,
} from '@/lib/signature';

defineProps<{
    label: string;
    hint: string;
    clearLabel: string;
    invalid?: boolean;
}>();

const signature = defineModel<string>({ required: true });

const pad = useTemplateRef<SVGSVGElement>('pad');

/** The line being drawn; it joins the signature when the finger lifts. */
const line = ref('');
let pointer: number | null = null;
let last = { x: 0, y: 0 };

const round = (n: number) => Math.round(n * 10) / 10;

function position(event: PointerEvent): { x: number; y: number } {
    const box = pad.value!.getBoundingClientRect();
    const inside = (n: number) => Math.min(Math.max(n, 0), 1);

    return {
        x: round(
            inside((event.clientX - box.left) / box.width) * SIGNATURE_WIDTH,
        ),
        y: round(
            inside((event.clientY - box.top) / box.height) * SIGNATURE_HEIGHT,
        ),
    };
}

function start(event: PointerEvent): void {
    // One finger at a time: a resting palm or second finger draws nothing.
    if (pointer !== null || event.button !== 0) {
        return;
    }

    pointer = event.pointerId;
    pad.value!.setPointerCapture(pointer);
    last = position(event);
    line.value = `M${last.x} ${last.y}L${last.x} ${last.y}`;
}

function draw(event: PointerEvent): void {
    if (event.pointerId !== pointer) {
        return;
    }

    // Every point since the last frame, where the browser offers them (https only).
    const events = event.getCoalescedEvents?.() ?? [];

    for (const point of events.length ? events : [event]) {
        const next = position(point);

        if (Math.hypot(next.x - last.x, next.y - last.y) < 1.5) {
            continue;
        }

        // Curves between the midpoints keep the line smooth when the finger moves fast.
        line.value += `Q${last.x} ${last.y} ${round((last.x + next.x) / 2)} ${round((last.y + next.y) / 2)}`;
        last = next;
    }
}

function end(event: PointerEvent): void {
    if (event.pointerId !== pointer) {
        return;
    }

    pointer = null;
    signature.value += `${line.value}L${last.x} ${last.y}`;
    line.value = '';
}
</script>

<template>
    <div
        class="relative overflow-hidden rounded-xl border-2 border-dashed bg-white"
        :class="invalid ? 'border-red-400' : 'border-slate-300'"
    >
        <!-- Also the error message. Inside the box, so that nothing moves when it goes. -->
        <p
            v-if="!line && (invalid || !signature)"
            class="pointer-events-none absolute inset-x-0 top-1/4 px-4 text-center"
            :class="invalid ? 'font-medium text-red-600' : 'text-slate-400'"
        >
            {{ hint }}
        </p>
        <svg
            ref="pad"
            role="img"
            :aria-label="label"
            :viewBox="SIGNATURE_VIEW_BOX"
            class="block w-full cursor-crosshair touch-none text-slate-900 select-none"
            @pointerdown="start"
            @pointermove="draw"
            @pointerup="end"
            @pointercancel="end"
        >
            <line
                x1="40"
                x2="560"
                y1="160"
                y2="160"
                stroke="#cbd5e1"
                stroke-width="1.5"
            />
            <path
                :d="signature + line"
                fill="none"
                stroke="currentColor"
                stroke-width="3"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
        </svg>
        <button
            v-if="signature"
            type="button"
            class="absolute top-2 right-2 inline-flex h-11 items-center gap-2 rounded-lg bg-slate-100 px-4 font-medium text-slate-700 hover:bg-slate-200"
            @click="signature = ''"
        >
            <Eraser class="size-4" />{{ clearLabel }}
        </button>
    </div>
</template>

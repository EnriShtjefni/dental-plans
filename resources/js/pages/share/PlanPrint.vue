<script setup lang="ts">
// A4 layout that headless Chrome prints to PDF (App\Services\PlanPdf).
// Uses the same charts and texts as the patient page.
import { Head } from '@inertiajs/vue3';
import { BadgeCheck, CalendarClock, Hourglass, Info, Play, ShieldCheck } from '@lucide/vue';
import { computed, nextTick, onMounted } from 'vue';
import ChartLegend from '@/components/share/ChartLegend.vue';
import DiagnosisList from '@/components/share/DiagnosisList.vue';
import PriceTable from '@/components/share/PriceTable.vue';
import ToothChart from '@/components/teeth/ToothChart.vue';
import {
    baselineState,
    itemName,
    statesAfterVisits,
    teethTreatedIn,
    teethWithFindings,
} from '@/lib/chart';
import { duration, formatDate, money, trans } from '@/lib/format';
import type { PresentedPlan, Visual } from '@/types/plan';

const props = defineProps<PresentedPlan & { animationUrl: string; qrSvg: string }>();

const t = computed(() => props.t);
const lang = computed(() => props.plan.language);
const brand = computed(() => props.clinic.brand_color || '#0f766e');
const today = computed(() => formatDate(props.plan.updated_at, lang.value));

const baseline = computed(() => baselineState(props.plan.chart));
const visitStates = computed(() => statesAfterVisits(props.plan.chart, props.plan.visits));
const finalState = computed(() => visitStates.value[visitStates.value.length - 1] ?? baseline.value);
const visits = computed(() => props.plan.visits.filter((visit) => visit.items.length));

const visitTotal = (items: { quantity: number; unit_price: number }[]) =>
    Math.round(items.reduce((sum, item) => sum + item.quantity * item.unit_price, 0) * 100) / 100;

const explanations = computed(() => {
    const seen = new Map<Visual, string>();

    for (const item of props.plan.visits.flatMap((visit) => visit.items)) {
        if (item.visual !== 'none' && !seen.has(item.visual) && t.value.explanations?.[item.visual]) {
            seen.set(item.visual, item.label || itemName(item, lang.value));
        }
    }

    return [...seen.entries()].map(([visual, title]) => ({ visual, title, text: t.value.explanations[visual] as string }));
});

onMounted(async () => {
    document.documentElement.classList.remove('dark');
    document.documentElement.lang = lang.value;

    // Tell headless Chrome when fonts and images are ready.
    await document.fonts?.ready;
    await Promise.all(
        [...document.images].map((image) =>
            image.complete
                ? Promise.resolve()
                : new Promise((resolve) => {
                      image.onload = resolve;
                      image.onerror = resolve;
                  }),
        ),
    );
    await nextTick();
    (window as unknown as { __planReady?: boolean }).__planReady = true;
});
</script>

<template>
    <Head :title="`${patient.full_name} - ${t.your_treatment_plan}`" />

    <div class="print-root text-slate-900 antialiased" :style="{ '--brand': brand }">
        <!-- 1. Cover -->
        <section class="sheet cover">
            <div class="cover-top" :style="{ background: brand }">
                <div class="text-sm font-medium tracking-[0.25em] text-white/80 uppercase">{{ clinic.name }}</div>
                <h1 class="mt-auto text-[44px] leading-[1.05] font-semibold text-white">{{ t.your_treatment_plan }}</h1>
                <div class="mt-6 text-lg text-white/90">{{ t.prepared_for }} <b>{{ patient.name }}</b></div>
                <div class="mt-1 text-white/75">{{ today }}</div>
            </div>
            <div class="flex flex-1 items-end justify-between gap-8 px-[16mm] pb-[16mm]">
                <div class="space-y-1 text-sm text-slate-600">
                    <div class="text-base font-semibold text-slate-900">{{ clinic.name }}</div>
                    <div v-if="clinic.address">{{ clinic.address }}</div>
                    <div v-if="clinic.phone">{{ clinic.phone }}</div>
                    <div v-if="clinic.email">{{ clinic.email }}</div>
                    <div v-if="clinic.website">{{ clinic.website }}</div>
                </div>
                <img v-if="clinic.logo_url" :src="clinic.logo_url" :alt="clinic.name" class="max-h-[30mm] max-w-[60mm] object-contain" />
            </div>
        </section>

        <!-- 2. Welcome -->
        <section class="sheet">
            <div class="kicker">{{ clinic.name }}</div>
            <h2 class="title">{{ t.welcome }}</h2>
            <p class="mt-8 text-lg font-semibold" :style="{ color: brand }">{{ trans(t.dear, { name: patient.name }) }}</p>
            <p class="mt-4 text-[15px] leading-relaxed whitespace-pre-line text-slate-700">{{ clinic.texts.welcome }}</p>
            <div v-if="plan.patient_note" class="mt-8 rounded-xl bg-slate-50 p-5">
                <div class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ t.personal_note }}</div>
                <p class="mt-2 leading-relaxed whitespace-pre-line text-slate-800">{{ plan.patient_note }}</p>
            </div>
            <div v-if="dentist" class="mt-10 flex items-center gap-3">
                <BadgeCheck class="size-6" :style="{ color: brand }" />
                <div>
                    <div class="font-semibold">{{ dentist.name }}</div>
                    <div class="text-sm text-slate-500">
                        {{ t.your_dentist }}<template v-if="dentist.license_number"> · {{ trans(t.license_number, { number: dentist.license_number }) }}</template>
                    </div>
                </div>
            </div>
            <div class="sheet-footer"><span>{{ clinic.name }}</span><span>{{ patient.full_name }}</span></div>
        </section>

        <!-- 3. Current situation -->
        <section class="sheet">
            <div class="kicker">{{ t.your_treatment_plan }}</div>
            <h2 class="title">{{ t.current_situation }}</h2>
            <figure v-if="plan.xray_url" class="mt-6">
                <img :src="plan.xray_url" :alt="t.xray" class="max-h-[88mm] w-full rounded-lg bg-black object-contain" />
                <figcaption class="mt-1 text-xs text-slate-500">
                    {{ t.xray }}<template v-if="plan.xray_taken_at"> · {{ trans(t.xray_taken, { date: formatDate(plan.xray_taken_at, lang) }) }}</template>
                </figcaption>
            </figure>
            <div class="mt-6"><ToothChart :state="baseline" :circled="teethWithFindings(plan.chart)" /></div>
            <div class="mt-2"><ChartLegend :t="t" /></div>
            <div class="sheet-footer"><span>{{ clinic.name }}</span><span>{{ patient.full_name }}</span></div>
        </section>

        <!-- 4. Diagnosis -->
        <section class="sheet">
            <div class="kicker">{{ t.current_situation }}</div>
            <h2 class="title">{{ t.diagnosis }}</h2>
            <div class="mt-6"><DiagnosisList :chart="plan.chart" :t="t" /></div>
            <div class="sheet-footer"><span>{{ clinic.name }}</span><span>{{ patient.full_name }}</span></div>
        </section>

        <!-- 5. One page per visit -->
        <section v-for="visit in visits" :key="visit.id" class="sheet">
            <div class="kicker">{{ t.your_treatment }}</div>
            <h2 class="title">
                {{ trans(t.visit, { number: plan.visits.indexOf(visit) + 1 }) }}<template v-if="visit.title"><span class="text-slate-400"> · </span>{{ visit.title }}</template>
            </h2>
            <div v-if="visit.stay_days" class="mt-2 flex items-center gap-1.5 text-sm text-slate-500">
                <CalendarClock class="size-4" />{{ trans(t.stay, { duration: duration(visit.stay_days, 'days', t) }) }}
            </div>
            <div class="mt-5">
                <ToothChart :state="visitStates[plan.visits.indexOf(visit)]" :circled="teethTreatedIn(visit.items)" />
            </div>
            <div class="mt-5">
                <PriceTable :items="visit.items" :currency="plan.currency" :language="lang" :t="t" :total="visitTotal(visit.items)" compact />
            </div>
            <p v-if="visit.notes" class="mt-3 text-sm whitespace-pre-line text-slate-600">{{ visit.notes }}</p>
            <div
                v-if="visit.wait_value && plan.visits.indexOf(visit) < plan.visits.length - 1"
                class="mt-4 flex items-center gap-2 rounded-lg bg-slate-50 px-4 py-2.5 text-sm text-slate-700"
            >
                <Hourglass class="size-4" :style="{ color: brand }" />
                {{ trans(t.healing, { duration: duration(visit.wait_value, visit.wait_unit, t) }) }}
            </div>
            <div class="sheet-footer"><span>{{ clinic.name }}</span><span>{{ patient.full_name }}</span></div>
        </section>

        <!-- 6. Summary -->
        <section class="sheet">
            <div class="kicker">{{ t.your_treatment }}</div>
            <h2 class="title">{{ t.summary }}</h2>
            <dl class="mt-8 space-y-3 text-[15px]">
                <div v-for="visit in visits" :key="visit.id" class="flex justify-between border-b border-slate-100 pb-3">
                    <dt>{{ trans(t.visit, { number: plan.visits.indexOf(visit) + 1 }) }}<template v-if="visit.title"> · {{ visit.title }}</template></dt>
                    <dd class="tabular-nums">{{ money(visitTotal(visit.items), plan.currency, lang) }}</dd>
                </div>
                <div v-if="plan.discount" class="flex justify-between text-slate-600">
                    <dt>{{ t.subtotal }}</dt>
                    <dd class="tabular-nums">{{ money(plan.subtotal, plan.currency, lang) }}</dd>
                </div>
                <div v-if="plan.discount" class="flex justify-between text-slate-600">
                    <dt>{{ t.discount }}</dt>
                    <dd class="tabular-nums">−{{ money(plan.discount, plan.currency, lang) }}</dd>
                </div>
                <div class="flex items-baseline justify-between rounded-xl px-5 py-4 text-white" :style="{ background: brand }">
                    <dt class="text-lg font-semibold">{{ t.total }}</dt>
                    <dd class="text-3xl font-bold tabular-nums">{{ money(plan.total, plan.currency, lang) }}</dd>
                </div>
            </dl>
            <p v-if="plan.valid_until" class="mt-3 text-sm text-slate-500">{{ t.valid_until }}: {{ formatDate(plan.valid_until, lang) }}</p>
            <div v-if="plan.is_preliminary" class="mt-8 flex gap-3 rounded-xl bg-amber-50 p-5 text-sm text-amber-900 ring-1 ring-amber-200">
                <Info class="mt-0.5 size-4 shrink-0" />
                <div>
                    <div class="font-semibold">{{ t.preliminary_title }}</div>
                    <p class="mt-1 leading-relaxed">{{ t.preliminary_text }}</p>
                </div>
            </div>
            <div v-if="clinic.texts.payment" class="mt-8">
                <h3 class="font-semibold">{{ t.payment }}</h3>
                <p class="mt-1 text-sm leading-relaxed whitespace-pre-line text-slate-700">{{ clinic.texts.payment }}</p>
            </div>
            <div class="sheet-footer"><span>{{ clinic.name }}</span><span>{{ patient.full_name }}</span></div>
        </section>

        <!-- 7. Plan in motion (link to the animation) -->
        <section class="sheet">
            <div class="kicker">{{ t.your_treatment_plan }}</div>
            <h2 class="title">{{ t.plan_in_motion }}</h2>
            <p class="mt-4 max-w-[150mm] text-[15px] leading-relaxed text-slate-700">{{ t.plan_in_motion_text }}</p>

            <a :href="animationUrl" class="motion-card mt-8 block">
                <ToothChart :state="finalState" variant="realistic" />
                <div class="motion-overlay">
                    <span class="play" :style="{ background: brand }"><Play class="ml-1 size-10 fill-current" /></span>
                    <span class="mt-4 rounded-full bg-white/95 px-5 py-2 text-base font-semibold text-slate-900 shadow">{{ t.watch_animation }}</span>
                </div>
            </a>

            <div class="mt-8 flex items-center gap-6">
                <a :href="animationUrl" class="qr shrink-0" v-html="qrSvg" />
                <div>
                    <p class="text-[15px] leading-relaxed text-slate-700">{{ t.scan_to_watch }}</p>
                    <a :href="animationUrl" class="mt-2 block text-xs break-all text-slate-500">{{ animationUrl }}</a>
                </div>
            </div>
            <div class="sheet-footer"><span>{{ clinic.name }}</span><span>{{ patient.full_name }}</span></div>
        </section>

        <!-- 8. About the treatments, warranty, about us -->
        <section class="sheet">
            <div class="kicker">{{ clinic.name }}</div>
            <h2 class="title">{{ explanations.length ? t.about_treatments : t.warranty }}</h2>
            <dl v-if="explanations.length" class="mt-6 space-y-4">
                <div v-for="entry in explanations" :key="entry.visual">
                    <dt class="font-semibold">{{ entry.title }}</dt>
                    <dd class="text-sm leading-relaxed text-slate-600">{{ entry.text }}</dd>
                </div>
            </dl>
            <div class="mt-8 rounded-xl bg-slate-50 p-5">
                <h3 class="flex items-center gap-2 font-semibold"><ShieldCheck class="size-5" :style="{ color: brand }" />{{ t.warranty }}</h3>
                <p class="mt-1 text-sm leading-relaxed whitespace-pre-line text-slate-700">{{ clinic.texts.warranty }}</p>
            </div>
            <div v-if="clinic.texts.about" class="mt-6">
                <h3 class="font-semibold">{{ t.about_us }}</h3>
                <p class="mt-1 text-sm leading-relaxed whitespace-pre-line text-slate-700">{{ clinic.texts.about }}</p>
            </div>
            <div class="sheet-footer"><span>{{ clinic.name }}</span><span>{{ patient.full_name }}</span></div>
        </section>

        <!-- 9. Back cover -->
        <section class="sheet back" :style="{ background: brand }">
            <div class="mt-auto space-y-1 text-white">
                <img v-if="clinic.logo_url" :src="clinic.logo_url" :alt="clinic.name" class="mb-6 max-h-[24mm] max-w-[60mm] rounded-lg bg-white object-contain p-2" />
                <div class="text-2xl font-semibold">{{ clinic.name }}</div>
                <div v-if="clinic.address" class="text-white/85">{{ clinic.address }}</div>
                <div class="text-white/85">
                    <span v-if="clinic.phone">{{ clinic.phone }}</span>
                    <span v-if="clinic.phone && clinic.email"> · </span>
                    <span v-if="clinic.email">{{ clinic.email }}</span>
                </div>
                <div v-if="clinic.website" class="text-white/85">{{ clinic.website }}</div>
                <div class="pt-8 text-sm text-white/70">{{ t.confidential }}</div>
            </div>
        </section>
    </div>
</template>

<style scoped>
@page {
    size: A4;
    margin: 0;
}

.print-root {
    background: #e5e7eb;
    padding: 10mm 0;
    font-size: 14px;
}

.sheet {
    position: relative;
    display: flex;
    flex-direction: column;
    box-sizing: border-box;
    width: 210mm;
    min-height: 296.5mm;
    margin: 0 auto 10mm;
    padding: 18mm 16mm 22mm;
    background: #ffffff;
    box-shadow: 0 4px 24px rgba(15, 23, 42, 0.12);
    break-after: page;
    page-break-after: always;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.sheet:last-child {
    break-after: auto;
    page-break-after: auto;
}

.cover {
    padding: 0;
}

.cover-top {
    display: flex;
    flex-direction: column;
    height: 175mm;
    padding: 18mm 16mm 16mm;
}

.back {
    padding: 22mm 16mm;
}

.kicker {
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    color: var(--brand);
}

.title {
    margin-top: 2px;
    font-size: 34px;
    font-weight: 650;
    line-height: 1.1;
    letter-spacing: -0.01em;
}

.title::after {
    content: '';
    display: block;
    width: 18mm;
    height: 3px;
    margin-top: 10px;
    border-radius: 3px;
    background: var(--brand);
}

.sheet-footer {
    position: absolute;
    right: 16mm;
    bottom: 10mm;
    left: 16mm;
    display: flex;
    justify-content: space-between;
    border-top: 1px solid #e2e8f0;
    padding-top: 3mm;
    font-size: 10px;
    color: #94a3b8;
}

.motion-card {
    position: relative;
    overflow: hidden;
    border-radius: 18px;
    box-shadow: 0 0 0 1px #e2e8f0;
}

.motion-overlay {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: rgba(15, 23, 42, 0.18);
}

.play {
    display: flex;
    width: 26mm;
    height: 26mm;
    align-items: center;
    justify-content: center;
    border-radius: 9999px;
    color: #ffffff;
    box-shadow:
        0 0 0 8px rgba(255, 255, 255, 0.65),
        0 10px 30px rgba(15, 23, 42, 0.3);
}

.qr :deep(svg) {
    display: block;
    width: 38mm;
    height: 38mm;
}

@media print {
    .print-root {
        padding: 0;
        background: #ffffff;
    }

    .sheet {
        margin: 0;
        box-shadow: none;
    }
}
</style>

<script setup lang="ts">
// The page the patient opens from WhatsApp / email (no login, mobile first).
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    BadgeCheck,
    CalendarClock,
    CheckCircle2,
    FileDown,
    Hourglass,
    Info,
    Mail,
    MessageCircle,
    Phone,
    ShieldCheck,
} from '@lucide/vue';
import { computed, onMounted } from 'vue';
import ChartLegend from '@/components/share/ChartLegend.vue';
import ChartScroller from '@/components/share/ChartScroller.vue';
import DiagnosisList from '@/components/share/DiagnosisList.vue';
import PriceTable from '@/components/share/PriceTable.vue';
import ToothChart from '@/components/teeth/ToothChart.vue';
import TreatmentAnimation from '@/components/teeth/TreatmentAnimation.vue';
import {
    baselineState,
    itemName,
    statesAfterVisits,
    teethTreatedIn,
    teethWithFindings,
} from '@/lib/chart';
import { duration, formatDate, money, trans } from '@/lib/format';
import { accept, show } from '@/routes/share';
import type { PresentedPlan, Visual } from '@/types/plan';

const props = defineProps<PresentedPlan & { token: string; pdfUrl: string }>();

const t = computed(() => props.t);
const lang = computed(() => props.plan.language);
const brand = computed(() => props.clinic.brand_color || '#0f766e');

const baseline = computed(() => baselineState(props.plan.chart));
const visitStates = computed(() => statesAfterVisits(props.plan.chart, props.plan.visits));
const visits = computed(() => props.plan.visits.filter((visit) => visit.items.length));

const visitTotal = (items: { quantity: number; unit_price: number }[]) =>
    Math.round(items.reduce((sum, item) => sum + item.quantity * item.unit_price, 0) * 100) / 100;

/** One explanation per kind of treatment in the plan. */
const explanations = computed(() => {
    const seen = new Map<Visual, string>();

    for (const item of props.plan.visits.flatMap((visit) => visit.items)) {
        if (item.visual !== 'none' && !seen.has(item.visual) && t.value.explanations?.[item.visual]) {
            seen.set(item.visual, item.label || itemName(item, lang.value));
        }
    }

    return [...seen.entries()].map(([visual, title]) => ({
        visual,
        title,
        text: t.value.explanations[visual] as string,
    }));
});

const digits = (value: string | null) => (value ?? '').replace(/\D/g, '').replace(/^00/, '');

const whatsappUrl = computed(() =>
    props.clinic.whatsapp
        ? `https://wa.me/${digits(props.clinic.whatsapp)}?text=${encodeURIComponent(t.value.whatsapp_message)}`
        : null,
);

const acceptForm = useForm({ name: props.patient.full_name, agree: false });

function submitAccept(): void {
    acceptForm.post(accept(props.token).url, { preserveScroll: true });
}

function changeLanguage(code: string): void {
    router.get(show(props.token, { query: { lang: code } }).url, {}, { preserveScroll: true });
}

onMounted(() => {
    // Patient pages are always light, whatever the device setting.
    document.documentElement.classList.remove('dark');
    document.documentElement.lang = lang.value;

    if (window.location.hash === '#animation') {
        document.getElementById('animation')?.scrollIntoView();
    }
});
</script>

<template>
    <Head :title="`${t.your_treatment_plan} – ${clinic.name}`">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <div class="min-h-screen bg-slate-50 pb-16 text-slate-900 antialiased">
        <!-- Header -->
        <header class="text-white" :style="{ background: brand }">
            <div class="mx-auto max-w-3xl px-5 pt-5 pb-10">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <div v-if="clinic.logo_url" class="rounded-lg bg-white p-1.5 shadow-sm">
                            <img :src="clinic.logo_url" :alt="clinic.name" class="h-9 w-auto max-w-[9rem] object-contain" />
                        </div>
                        <span class="truncate font-semibold">{{ clinic.name }}</span>
                    </div>
                    <select
                        :value="lang"
                        class="rounded-md border border-white/30 bg-white/10 px-2 py-1 text-sm text-white outline-none"
                        :aria-label="t.language"
                        @change="changeLanguage(($event.target as HTMLSelectElement).value)"
                    >
                        <option v-for="(label, code) in languages" :key="code" :value="code" class="text-slate-900">{{ label }}</option>
                    </select>
                </div>
                <h1 class="mt-8 text-3xl font-semibold tracking-tight sm:text-4xl">{{ t.your_treatment_plan }}</h1>
                <p class="mt-2 text-white/85">
                    {{ patient.name }} · {{ formatDate(plan.updated_at, lang) }}
                </p>
            </div>
        </header>

        <main class="mx-auto -mt-6 max-w-3xl space-y-6 px-3 sm:px-5">
            <!-- Welcome -->
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-7">
                <p class="font-semibold" :style="{ color: brand }">{{ trans(t.dear, { name: patient.name }) }}</p>
                <p class="mt-3 leading-relaxed whitespace-pre-line text-slate-700">{{ clinic.texts.welcome }}</p>
                <div v-if="plan.patient_note" class="mt-4 rounded-xl bg-slate-50 p-4">
                    <div class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ t.personal_note }}</div>
                    <p class="mt-1 leading-relaxed whitespace-pre-line text-slate-800">{{ plan.patient_note }}</p>
                </div>
                <div v-if="dentist" class="mt-5 flex items-center gap-3 border-t border-slate-100 pt-4">
                    <BadgeCheck class="size-5 shrink-0" :style="{ color: brand }" />
                    <div class="text-sm">
                        <div class="font-semibold">{{ dentist.name }}</div>
                        <div class="text-slate-500">
                            {{ t.your_dentist }}<template v-if="dentist.license_number"> · {{ trans(t.license_number, { number: dentist.license_number }) }}</template>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Animation -->
            <section id="animation" class="scroll-mt-4 space-y-3">
                <div class="px-1">
                    <h2 class="text-xl font-semibold tracking-tight">{{ t.plan_in_motion }}</h2>
                    <p class="text-sm text-slate-600">{{ t.plan_in_motion_text }}</p>
                </div>
                <TreatmentAnimation :chart="plan.chart" :visits="plan.visits" :t="t" :language="lang" :brand-color="brand" />
            </section>

            <!-- Current situation -->
            <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-7">
                <h2 class="text-xl font-semibold tracking-tight">{{ t.current_situation }}</h2>
                <figure v-if="plan.xray_url" class="space-y-1.5">
                    <a :href="plan.xray_url" target="_blank" rel="noopener">
                        <img :src="plan.xray_url" :alt="t.xray" class="w-full rounded-xl bg-black object-contain" />
                    </a>
                    <figcaption class="text-xs text-slate-500">
                        {{ t.xray }}<template v-if="plan.xray_taken_at"> · {{ trans(t.xray_taken, { date: formatDate(plan.xray_taken_at, lang) }) }}</template>
                    </figcaption>
                </figure>
                <ChartScroller>
                    <ToothChart :state="baseline" :circled="teethWithFindings(plan.chart)" />
                </ChartScroller>
                <ChartLegend :t="t" />
                <div class="border-t border-slate-100 pt-4">
                    <h3 class="mb-3 font-semibold">{{ t.diagnosis }}</h3>
                    <DiagnosisList :chart="plan.chart" :t="t" only-findings />
                </div>
            </section>

            <!-- Treatment, visit by visit -->
            <section class="space-y-4">
                <h2 class="px-1 text-xl font-semibold tracking-tight">{{ t.your_treatment }}</h2>

                <article
                    v-for="visit in visits"
                    :key="visit.id"
                    class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-7"
                >
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h3 class="text-lg font-semibold">
                            <span :style="{ color: brand }">{{ trans(t.visit, { number: plan.visits.indexOf(visit) + 1 }) }}</span>
                            <template v-if="visit.title"> · {{ visit.title }}</template>
                        </h3>
                        <span v-if="visit.stay_days" class="inline-flex items-center gap-1 text-sm text-slate-500">
                            <CalendarClock class="size-4" />
                            {{ trans(t.stay, { duration: duration(visit.stay_days, 'days', t) }) }}
                        </span>
                    </div>
                    <ChartScroller>
                        <ToothChart
                            :state="visitStates[plan.visits.indexOf(visit)]"
                            :circled="teethTreatedIn(visit.items)"
                        />
                    </ChartScroller>
                    <PriceTable
                        :items="visit.items"
                        :currency="plan.currency"
                        :language="lang"
                        :t="t"
                        :total="visitTotal(visit.items)"
                    />
                    <p v-if="visit.notes" class="text-sm whitespace-pre-line text-slate-600">{{ visit.notes }}</p>
                    <div
                        v-if="visit.wait_value && plan.visits.indexOf(visit) < plan.visits.length - 1"
                        class="flex items-center gap-2 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700"
                    >
                        <Hourglass class="size-4 shrink-0" :style="{ color: brand }" />
                        {{ trans(t.healing, { duration: duration(visit.wait_value, visit.wait_unit, t) }) }}
                    </div>
                </article>
            </section>

            <!-- Summary -->
            <section class="space-y-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-7">
                <h2 class="text-xl font-semibold tracking-tight">{{ t.summary }}</h2>
                <dl class="space-y-2">
                    <div v-for="visit in visits" :key="visit.id" class="flex justify-between text-slate-600">
                        <dt>{{ trans(t.visit, { number: plan.visits.indexOf(visit) + 1 }) }}<template v-if="visit.title"> · {{ visit.title }}</template></dt>
                        <dd class="tabular-nums">{{ money(visitTotal(visit.items), plan.currency, lang) }}</dd>
                    </div>
                    <div v-if="plan.discount" class="flex justify-between border-t border-slate-100 pt-2 text-slate-600">
                        <dt>{{ t.discount }}</dt>
                        <dd class="tabular-nums">−{{ money(plan.discount, plan.currency, lang) }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between border-t border-slate-200 pt-3">
                        <dt class="text-lg font-semibold">{{ t.total }}</dt>
                        <dd class="text-2xl font-bold tabular-nums" :style="{ color: brand }">{{ money(plan.total, plan.currency, lang) }}</dd>
                    </div>
                </dl>
                <p v-if="plan.valid_until" class="text-sm text-slate-500">{{ t.valid_until }}: {{ formatDate(plan.valid_until, lang) }}</p>
                <div v-if="plan.is_preliminary" class="flex gap-3 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
                    <Info class="mt-0.5 size-4 shrink-0" />
                    <div>
                        <div class="font-semibold">{{ t.preliminary_title }}</div>
                        <p class="mt-0.5 leading-relaxed">{{ t.preliminary_text }}</p>
                    </div>
                </div>
            </section>

            <!-- About the treatments -->
            <section v-if="explanations.length" class="space-y-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-7">
                <h2 class="text-xl font-semibold tracking-tight">{{ t.about_treatments }}</h2>
                <dl class="space-y-3">
                    <div v-for="entry in explanations" :key="entry.visual">
                        <dt class="font-semibold">{{ entry.title }}</dt>
                        <dd class="text-sm leading-relaxed text-slate-600">{{ entry.text }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Warranty, payment, about the clinic -->
            <section class="space-y-5 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-7">
                <div>
                    <h2 class="flex items-center gap-2 text-lg font-semibold"><ShieldCheck class="size-5" :style="{ color: brand }" />{{ t.warranty }}</h2>
                    <p class="mt-1 leading-relaxed whitespace-pre-line text-slate-700">{{ clinic.texts.warranty }}</p>
                </div>
                <div v-if="clinic.texts.payment">
                    <h2 class="text-lg font-semibold">{{ t.payment }}</h2>
                    <p class="mt-1 leading-relaxed whitespace-pre-line text-slate-700">{{ clinic.texts.payment }}</p>
                </div>
                <div v-if="clinic.texts.about">
                    <h2 class="text-lg font-semibold">{{ t.about_us }}</h2>
                    <p class="mt-1 leading-relaxed whitespace-pre-line text-slate-700">{{ clinic.texts.about }}</p>
                </div>
            </section>

            <!-- Accept -->
            <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-7">
                <div v-if="plan.accepted_at" class="flex items-start gap-3">
                    <CheckCircle2 class="size-7 shrink-0 text-emerald-600" />
                    <div>
                        <h2 class="text-lg font-semibold">{{ t.accepted_title }}</h2>
                        <p class="text-slate-600">{{ trans(t.accepted_text, { name: plan.accepted_name ?? patient.name }) }}</p>
                    </div>
                </div>
                <form v-else class="space-y-4" @submit.prevent="submitAccept">
                    <div>
                        <h2 class="text-lg font-semibold">{{ t.accept_title }}</h2>
                        <p class="text-slate-600">{{ t.accept_text }}</p>
                    </div>
                    <label class="block space-y-1.5">
                        <span class="text-sm font-medium">{{ t.accept_name }}</span>
                        <input
                            v-model="acceptForm.name"
                            required
                            class="h-11 w-full rounded-lg border border-slate-300 px-3 outline-none focus:border-slate-500 focus:ring-2 focus:ring-slate-200"
                        />
                    </label>
                    <label class="flex items-start gap-3 text-sm">
                        <input v-model="acceptForm.agree" type="checkbox" required class="mt-0.5 size-5 rounded" :style="{ accentColor: brand }" />
                        <span>{{ t.accept_checkbox }}</span>
                    </label>
                    <p v-if="acceptForm.errors.name || acceptForm.errors.agree" class="text-sm text-red-600">
                        {{ acceptForm.errors.name || acceptForm.errors.agree }}
                    </p>
                    <button
                        type="submit"
                        class="h-12 w-full rounded-xl font-semibold text-white shadow-sm transition hover:opacity-90 disabled:opacity-60"
                        :style="{ background: brand }"
                        :disabled="acceptForm.processing"
                    >
                        {{ t.accept_button }}
                    </button>
                </form>
            </section>

            <!-- Contact -->
            <section class="space-y-3">
                <h2 class="px-1 font-semibold">{{ t.questions }}</h2>
                <div class="grid gap-2 sm:grid-cols-2">
                    <a
                        v-if="whatsappUrl"
                        :href="whatsappUrl"
                        target="_blank"
                        rel="noopener"
                        class="flex h-12 items-center justify-center gap-2 rounded-xl bg-[#25D366] font-semibold text-white shadow-sm"
                    >
                        <MessageCircle class="size-5" />{{ t.whatsapp }}
                    </a>
                    <a
                        v-if="clinic.phone"
                        :href="`tel:${clinic.phone}`"
                        class="flex h-12 items-center justify-center gap-2 rounded-xl bg-white font-semibold shadow-sm ring-1 ring-slate-200"
                    >
                        <Phone class="size-5" />{{ t.call }}
                    </a>
                    <a
                        v-if="clinic.email"
                        :href="`mailto:${clinic.email}`"
                        class="flex h-12 items-center justify-center gap-2 rounded-xl bg-white font-semibold shadow-sm ring-1 ring-slate-200"
                    >
                        <Mail class="size-5" />{{ t.email }}
                    </a>
                    <a
                        :href="pdfUrl"
                        target="_blank"
                        rel="noopener"
                        class="flex h-12 items-center justify-center gap-2 rounded-xl bg-white font-semibold shadow-sm ring-1 ring-slate-200"
                    >
                        <FileDown class="size-5" />{{ t.download_pdf }}
                    </a>
                </div>
            </section>

            <footer class="space-y-1 px-1 pt-4 text-center text-xs text-slate-500">
                <div class="font-medium text-slate-700">{{ clinic.name }}</div>
                <div v-if="clinic.address">{{ clinic.address }}</div>
                <div v-if="clinic.website">
                    <a :href="clinic.website" target="_blank" rel="noopener" class="hover:underline">{{ clinic.website }}</a>
                </div>
                <div class="pt-2">{{ t.confidential }}</div>
            </footer>
        </main>
    </div>
</template>

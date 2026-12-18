<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { FileDown, MessageCircle, MousePointerClick } from '@lucide/vue';
import TreatmentAnimation from '@/components/teeth/TreatmentAnimation.vue';
import { dashboard, login, register } from '@/routes';
import type { Chart, PlanVisit, Translations } from '@/types/plan';

defineProps<{ t: Translations }>();

// A small example plan to show what patients receive.
const demoChart: Chart = {
    '16': { conditions: ['missing'] },
    '36': { conditions: ['missing'] },
    '25': { conditions: ['radix'] },
    '46': { conditions: ['caries'], caries: ['O', 'M'] },
    '11': { conditions: ['worn'] },
    '21': { conditions: ['worn'] },
};

const item = (id: string, name: string, visual: PlanVisit['items'][number]['visual'], teeth: number[]) => ({
    id,
    procedure_id: null,
    name: { en: name },
    category: null,
    unit: 'tooth' as const,
    visual,
    teeth,
    surfaces: [],
    quantity: teeth.length,
    unit_price: 0,
    note: null,
});

const demoVisits: PlanVisit[] = [
    {
        id: 'v1',
        title: null,
        stay_days: 5,
        wait_value: 3,
        wait_unit: 'months',
        notes: null,
        items: [
            item('i1', 'Tooth extraction', 'extraction', [25]),
            item('i2', 'Dental implant', 'implant', [16, 25, 36]),
            item('i3', 'Composite filling', 'filling', [46]),
        ],
    },
    {
        id: 'v2',
        title: null,
        stay_days: 6,
        wait_value: null,
        wait_unit: 'months',
        notes: null,
        items: [
            item('i4', 'Zirconia crown on implant', 'crown', [16, 25, 36]),
            item('i5', 'Porcelain veneer', 'veneer', [11, 21]),
        ],
    },
];
</script>

<template>
    <Head title="Treatment plans your patients understand" />

    <div class="min-h-screen bg-slate-50 text-slate-900">
        <header class="mx-auto flex max-w-6xl items-center justify-between px-5 py-5">
            <span class="font-semibold">{{ $page.props.name }}</span>
            <nav class="flex gap-2 text-sm">
                <Link v-if="$page.props.auth.user" :href="dashboard()" class="rounded-md bg-slate-900 px-4 py-2 font-medium text-white">Dashboard</Link>
                <template v-else>
                    <Link :href="login()" class="rounded-md px-4 py-2 font-medium hover:bg-slate-200">Log in</Link>
                    <Link :href="register()" class="rounded-md bg-slate-900 px-4 py-2 font-medium text-white">Create account</Link>
                </template>
            </nav>
        </header>

        <main class="mx-auto grid max-w-6xl items-center gap-10 px-5 pt-6 pb-20 lg:grid-cols-[1fr_1.2fr]">
            <div class="space-y-6">
                <h1 class="text-4xl font-semibold tracking-tight sm:text-5xl">
                    Treatment plans your patients understand.
                </h1>
                <p class="text-lg text-slate-600">
                    Upload the X-ray, click the teeth, pick the treatments. Your patient gets a
                    personal plan in their language — with prices, visits and an animation of
                    what will happen to their teeth.
                </p>
                <ul class="space-y-3 text-slate-700">
                    <li class="flex gap-3"><MousePointerClick class="size-5 shrink-0 text-teal-700" />Chart and plan in a few minutes</li>
                    <li class="flex gap-3"><MessageCircle class="size-5 shrink-0 text-teal-700" />Send by WhatsApp and see when it is opened</li>
                    <li class="flex gap-3"><FileDown class="size-5 shrink-0 text-teal-700" />Branded PDF in English, Italian, German, French or Albanian</li>
                </ul>
                <Link
                    v-if="!$page.props.auth.user"
                    :href="register()"
                    class="inline-flex rounded-lg bg-teal-700 px-6 py-3 font-semibold text-white shadow-sm hover:bg-teal-800"
                >
                    Start free
                </Link>
            </div>

            <TreatmentAnimation :chart="demoChart" :visits="demoVisits" :t="t" language="en" brand-color="#0f766e" />
        </main>
    </div>
</template>

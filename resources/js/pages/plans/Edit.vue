<script setup lang="ts">
// The treatment-plan editor. Everything is saved automatically.
import { Head, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    Check,
    Clapperboard,
    Copy,
    ExternalLink,
    FileDown,
    Loader2,
    Plus,
    Send,
    Trash2,
    Video,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import DiagnosisPanel from '@/components/plan/editor/DiagnosisPanel.vue';
import ProcedurePicker from '@/components/plan/editor/ProcedurePicker.vue';
import SendDialog from '@/components/plan/editor/SendDialog.vue';
import XrayCard from '@/components/plan/editor/XrayCard.vue';
import StatusBadge from '@/components/plan/StatusBadge.vue';
import ToothChart from '@/components/teeth/ToothChart.vue';
import TreatmentAnimation from '@/components/teeth/TreatmentAnimation.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import {
    baselineState,
    itemName,
    statesAfterVisits,
    teethTreatedIn,
    teethWithFindings,
} from '@/lib/chart';
import { money } from '@/lib/format';
import { firstError, sendJson } from '@/lib/http';
import { LOWER, SURFACES, UPPER, archOf, archTeeth, formatTeeth, sortTeeth } from '@/lib/teeth';
import { uuid } from '@/lib/uuid';
import { index as patientsIndex, show as showPatient } from '@/routes/patients';
import { destroy, duplicate, edit, pdf, update } from '@/routes/plans';
import type {
    Chart,
    Condition,
    PlanItem,
    PlanStatus,
    PlanVisit,
    PresentedPlan,
    ProcedureOption,
    Surface,
    ToothRecord,
    Translations,
} from '@/types/plan';

type Props = PresentedPlan & {
    procedures: ProcedureOption[];
    dentists: { id: number; name: string }[];
    currencies: Record<string, string>;
    clinicCurrency: string;
    rates: Record<string, number>;
    translations: Record<string, Translations>;
    shareUrl: string;
};

const props = defineProps<Props>();

defineOptions({
    layout: (page: Props) => ({
        breadcrumbs: [
            { title: 'Patients', href: patientsIndex() },
            { title: page.patient.full_name, href: showPatient(page.patient.id) },
            { title: page.plan.title || 'Treatment plan', href: edit(page.plan.id) },
        ],
    }),
});

const round2 = (n: number) => Math.round(n * 100) / 100;
const JAWS = { upper: 'Upper jaw', lower: 'Lower jaw' };

// --- Editable plan (the whole thing is autosaved) ---------------------------

const plan = reactive({
    title: props.plan.title ?? '',
    language: props.plan.plan_language,
    currency: props.plan.currency,
    dentist_id: props.plan.dentist_id,
    valid_until: props.plan.valid_until ?? '',
    xray_taken_at: props.plan.xray_taken_at ?? '',
    is_preliminary: props.plan.is_preliminary,
    patient_note: props.plan.patient_note ?? '',
    discount_type: props.plan.discount_type,
    discount_value: props.plan.discount_value,
    chart: JSON.parse(JSON.stringify(props.plan.chart ?? {})) as Chart,
    visits: JSON.parse(JSON.stringify(props.plan.visits)) as PlanVisit[],
});

const xrayUrl = ref<string | null>(props.plan.xray_url);
const status = ref<PlanStatus>(props.plan.status);

type SaveState = 'saved' | 'dirty' | 'saving' | 'error';
const saveState = ref<SaveState>('saved');
const saveError = ref('');
let saveTimer: number | undefined;
let saving: Promise<void> | null = null;
let again = false;

function payload() {
    const num = (value: unknown) => (value === '' || value === null || value === undefined ? null : Number(value));

    return {
        ...plan,
        title: plan.title || null,
        valid_until: plan.valid_until || null,
        xray_taken_at: plan.xray_taken_at || null,
        dentist_id: plan.dentist_id || null,
        discount_value: Number(plan.discount_value) || 0,
        visits: plan.visits.map((visit) => ({
            ...visit,
            stay_days: num(visit.stay_days),
            wait_value: num(visit.wait_value),
            items: visit.items.map((item) => ({
                ...item,
                quantity: Math.max(1, Math.round(Number(item.quantity) || 1)),
                unit_price: Math.max(0, Number(item.unit_price) || 0),
            })),
        })),
    };
}

async function save(): Promise<void> {
    if (saving) {
        again = true;

        return saving;
    }

    saveState.value = 'saving';

    saving = sendJson('PUT', update(props.plan.id).url, payload())
        .then(() => {
            saveState.value = again ? 'dirty' : 'saved';
            saveError.value = '';
        })
        .catch((error) => {
            saveState.value = 'error';
            saveError.value = firstError(error);
        })
        .finally(() => {
            saving = null;

            if (again) {
                again = false;
                void save();
            }
        });

    return saving;
}

async function flush(): Promise<void> {
    window.clearTimeout(saveTimer);

    if (saveState.value !== 'saved') {
        await save();
    }

    if (saving) await saving;
}

watch(
    plan,
    () => {
        saveState.value = 'dirty';
        window.clearTimeout(saveTimer);
        saveTimer = window.setTimeout(save, 800);
    },
    { deep: true },
);

function warnBeforeLeaving(event: BeforeUnloadEvent): void {
    if (saveState.value === 'dirty' || saveState.value === 'saving') {
        event.preventDefault();
    }
}

onMounted(() => window.addEventListener('beforeunload', warnBeforeLeaving));

onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', warnBeforeLeaving);
    window.clearTimeout(saveTimer);

    // Leaving the page inside the app: send the last changes anyway.
    if (saveState.value === 'dirty') {
        void sendJson('PUT', update(props.plan.id).url, payload(), { keepalive: true }).catch(() => {});
    }
});

// --- Chart, selection and diagnosis -------------------------------------------

const mode = ref<'diagnosis' | 'treatment'>(
    Object.keys(props.plan.chart ?? {}).length ? 'treatment' : 'diagnosis',
);
const selected = ref<number[]>([]);
const viewAfter = ref<number>(-1);
let anchor: number | null = null;

const visitStates = computed(() => statesAfterVisits(plan.chart, plan.visits));
const baseline = computed(() => baselineState(plan.chart));

const chartState = computed(() => {
    if (mode.value === 'diagnosis') return baseline.value;

    const states = visitStates.value;

    return (viewAfter.value >= 0 ? states[viewAfter.value] : states[states.length - 1]) ?? baseline.value;
});

const circled = computed(() => {
    if (mode.value === 'diagnosis') return teethWithFindings(plan.chart);

    const items = viewAfter.value >= 0
        ? (plan.visits[viewAfter.value]?.items ?? [])
        : plan.visits.flatMap((visit) => visit.items);

    return teethTreatedIn(items);
});

function onToothClick(fdi: number, event: MouseEvent): void {
    if (event.shiftKey && anchor !== null && archOf(anchor) === archOf(fdi)) {
        const row = archTeeth(archOf(fdi));
        const [from, to] = [row.indexOf(anchor), row.indexOf(fdi)].sort((a, b) => a - b);
        selected.value = sortTeeth([...selected.value, ...row.slice(from, to + 1)]);

        return;
    }

    selected.value = selected.value.includes(fdi)
        ? selected.value.filter((tooth) => tooth !== fdi)
        : sortTeeth([...selected.value, fdi]);
    anchor = fdi;
}

function selectJaw(teeth: number[]): void {
    selected.value = [...teeth];
}

function recordFor(fdi: number): ToothRecord {
    return (plan.chart[String(fdi)] ??= { conditions: [] });
}

function tidy(fdi: number): void {
    const record = plan.chart[String(fdi)];

    if (record && !record.conditions.length && !record.caries?.length && !record.filling?.length && !record.note) {
        delete plan.chart[String(fdi)];
    }
}

function toggleCondition(condition: Condition): void {
    const teeth = selected.value;
    const allHave = teeth.every((fdi) => plan.chart[String(fdi)]?.conditions.includes(condition));

    for (const fdi of teeth) {
        const record = recordFor(fdi);

        if (allHave) {
            record.conditions = record.conditions.filter((c) => c !== condition);
        } else if (condition === 'missing') {
            record.conditions = ['missing'];
            record.caries = [];
            record.filling = [];
        } else {
            record.conditions = [...record.conditions.filter((c) => c !== 'missing' && c !== condition), condition];
        }

        tidy(fdi);
    }
}

function toggleSurface(kind: 'caries' | 'filling', surface: Surface): void {
    const teeth = selected.value;
    const allHave = teeth.every((fdi) => plan.chart[String(fdi)]?.[kind]?.includes(surface));

    for (const fdi of teeth) {
        const record = recordFor(fdi);
        const surfaces = new Set(record[kind] ?? []);

        if (allHave) surfaces.delete(surface);
        else surfaces.add(surface);

        record[kind] = SURFACES.filter((s) => surfaces.has(s));
        record.conditions = record.conditions.filter((c) => c !== kind && c !== 'missing');

        if (record[kind]?.length) record.conditions.push(kind);

        tidy(fdi);
    }
}

function setNote(note: string): void {
    const fdi = selected.value[0];

    if (fdi === undefined) return;

    recordFor(fdi).note = note || null;
    tidy(fdi);
}

function clearTeeth(): void {
    for (const fdi of selected.value) delete plan.chart[String(fdi)];
}

// --- Visits and items -----------------------------------------------------------

const targetVisitId = ref(plan.visits[plan.visits.length - 1]?.id);

const rate = (currency: string) => props.rates[currency] ?? 1;

function addProcedure(procedure: ProcedureOption): void {
    const visit = plan.visits.find((v) => v.id === targetVisitId.value) ?? plan.visits[plan.visits.length - 1];
    let teeth = sortTeeth(selected.value);
    let quantity = 1;

    if (procedure.unit === 'tooth') {
        quantity = Math.max(1, teeth.length);
    } else if (procedure.unit === 'arch') {
        const arches = [...new Set(teeth.map(archOf))];
        teeth = arches.flatMap((arch) => archTeeth(arch));
        quantity = Math.max(1, arches.length);
    } else if (procedure.unit === 'mouth') {
        teeth = [];
    }

    const item: PlanItem = {
        id: uuid(),
        procedure_id: procedure.id,
        name: { ...procedure.name },
        category: procedure.category,
        unit: procedure.unit,
        visual: procedure.visual,
        teeth,
        surfaces: [],
        quantity,
        unit_price: round2(Number(procedure.price) * rate(plan.currency)),
        note: null,
        video_url: procedure.video_url,
    };

    visit.items.push(item);
    selected.value = [];
    toast.success(`Added to ${visit.title || `visit ${plan.visits.indexOf(visit) + 1}`}`);
}

function addVisit(): void {
    const visit: PlanVisit = {
        id: uuid(),
        title: null,
        stay_days: null,
        wait_value: null,
        wait_unit: 'months',
        notes: null,
        items: [],
    };

    plan.visits.push(visit);
    targetVisitId.value = visit.id;
}

function removeVisit(visit: PlanVisit): void {
    if (plan.visits.length === 1) return;
    if (visit.items.length && !confirm('Delete this visit and its treatments?')) return;

    plan.visits.splice(plan.visits.indexOf(visit), 1);

    if (targetVisitId.value === visit.id) {
        targetVisitId.value = plan.visits[plan.visits.length - 1].id;
    }
}

function removeItem(visit: PlanVisit, item: PlanItem): void {
    visit.items.splice(visit.items.indexOf(item), 1);
}

function moveItem(from: PlanVisit, item: PlanItem, toId: string): void {
    const to = plan.visits.find((v) => v.id === toId);

    if (!to || to === from) return;

    from.items.splice(from.items.indexOf(item), 1);
    to.items.push(item);
}

const visitTotal = (visit: PlanVisit) =>
    round2(visit.items.reduce((sum, item) => sum + (Number(item.quantity) || 0) * (Number(item.unit_price) || 0), 0));

const subtotal = computed(() => round2(plan.visits.reduce((sum, visit) => sum + visitTotal(visit), 0)));

const discount = computed(() => {
    const value = Number(plan.discount_value) || 0;
    const amount = plan.discount_type === 'percent' ? (subtotal.value * Math.min(value, 100)) / 100 : value;

    return round2(Math.min(Math.max(amount, 0), subtotal.value));
});

const total = computed(() => round2(subtotal.value - discount.value));

// Changing the currency converts all prices with the clinic's exchange rates.
watch(
    () => plan.currency,
    (next, previous) => {
        const factor = rate(next) / rate(previous);

        if (!Number.isFinite(factor) || factor === 1) return;

        for (const visit of plan.visits) {
            for (const item of visit.items) item.unit_price = round2(item.unit_price * factor);
        }

        if (plan.discount_type === 'amount') {
            plan.discount_value = round2(Number(plan.discount_value) * factor);
        }
    },
);

// --- Actions -------------------------------------------------------------------

const sendOpen = ref(false);
const previewOpen = ref(false);
const t = computed(() => props.translations[plan.language] ?? props.t);

async function openInNewTab(url: string): Promise<void> {
    const tab = window.open('', '_blank');
    await flush();

    if (tab) tab.location.href = url;
    else window.location.href = url;
}

async function openSend(): Promise<void> {
    await flush();
    sendOpen.value = true;
}

function onSent(): void {
    if (status.value === 'draft') status.value = 'sent';
}

async function duplicatePlan(): Promise<void> {
    await flush();
    router.post(duplicate(props.plan.id).url);
}

function deletePlan(): void {
    if (confirm('Delete this treatment plan? The link sent to the patient will stop working.')) {
        saveState.value = 'saved';
        router.delete(destroy(props.plan.id).url);
    }
}
</script>

<template>
    <Head :title="`${patient.full_name} – treatment plan`" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <!-- Header -->
        <div class="flex flex-wrap items-center gap-3">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="truncate text-xl font-semibold tracking-tight">{{ patient.full_name }}</h1>
                    <StatusBadge :status="status" :views="props.plan.view_count" />
                </div>
                <input
                    v-model="plan.title"
                    class="mt-0.5 w-full max-w-md rounded bg-transparent text-sm text-muted-foreground outline-none placeholder:text-muted-foreground/70 focus:text-foreground"
                    placeholder="Plan title (optional), e.g. Option A – implants"
                />
            </div>

            <div class="flex items-center gap-1.5 text-xs text-muted-foreground" :title="saveError">
                <Loader2 v-if="saveState === 'saving'" class="size-3.5 animate-spin" />
                <AlertCircle v-else-if="saveState === 'error'" class="size-3.5 text-destructive" />
                <Check v-else-if="saveState === 'saved'" class="size-3.5 text-emerald-600" />
                <span :class="{ 'text-destructive': saveState === 'error' }">
                    {{
                        saveState === 'saving'
                            ? 'Saving…'
                            : saveState === 'error'
                              ? `Not saved: ${saveError}`
                              : saveState === 'dirty'
                                ? 'Unsaved changes'
                                : 'All changes saved'
                    }}
                </span>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button variant="outline" size="sm" @click="openInNewTab(shareUrl)">
                    <ExternalLink class="size-4" />Preview
                </Button>
                <Button variant="outline" size="sm" @click="openInNewTab(pdf(props.plan.id).url)">
                    <FileDown class="size-4" />PDF
                </Button>
                <Button size="sm" @click="openSend"><Send class="size-4" />Send to patient</Button>
                <Button variant="ghost" size="sm" title="Duplicate (to offer a second option)" @click="duplicatePlan">
                    <Copy class="size-4" />
                </Button>
                <Button variant="ghost" size="sm" class="text-destructive" title="Delete plan" @click="deletePlan">
                    <Trash2 class="size-4" />
                </Button>
            </div>
        </div>

        <!-- With an X-ray the side column is wider and grows with the screen, so the X-ray is easier to read. -->
        <div
            class="grid gap-4"
            :class="xrayUrl ? '2xl:grid-cols-[minmax(0,1fr)_clamp(26rem,32%,34rem)]' : '2xl:grid-cols-[minmax(0,1fr)_22rem]'"
        >
            <div class="min-w-0 space-y-4">
                <!-- Chart -->
                <section class="rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
                    <div class="flex flex-wrap items-center gap-2 border-b px-4 py-2.5">
                        <div class="inline-flex rounded-lg bg-muted p-1 text-sm">
                            <button
                                type="button"
                                class="rounded-md px-3 py-1 font-medium transition"
                                :class="mode === 'diagnosis' ? 'bg-background shadow-sm' : 'text-muted-foreground'"
                                @click="mode = 'diagnosis'"
                            >
                                1. Diagnosis
                            </button>
                            <button
                                type="button"
                                class="rounded-md px-3 py-1 font-medium transition"
                                :class="mode === 'treatment' ? 'bg-background shadow-sm' : 'text-muted-foreground'"
                                @click="mode = 'treatment'"
                            >
                                2. Treatment
                            </button>
                        </div>

                        <div class="flex items-center gap-1 text-xs">
                            <span class="text-muted-foreground">Select:</span>
                            <Button size="sm" variant="ghost" class="h-7 px-2" @click="selectJaw(UPPER)">Upper jaw</Button>
                            <Button size="sm" variant="ghost" class="h-7 px-2" @click="selectJaw(LOWER)">Lower jaw</Button>
                            <Button v-if="selected.length" size="sm" variant="ghost" class="h-7 px-2" @click="selected = []">
                                <X class="size-3.5" />Clear
                            </Button>
                        </div>

                        <NativeSelect v-if="mode === 'treatment'" v-model="viewAfter" class="ml-auto h-8 w-48">
                            <option :value="-1">Show: final result</option>
                            <option v-for="(visit, i) in plan.visits" :key="visit.id" :value="i">
                                Show: after {{ visit.title || `visit ${i + 1}` }}
                            </option>
                        </NativeSelect>
                    </div>

                    <div class="grid gap-4 p-4 lg:grid-cols-[minmax(0,1fr)_19rem]">
                        <div class="min-w-0">
                            <ToothChart
                                :state="chartState"
                                variant="chart"
                                selectable
                                :selected="selected"
                                :circled="circled"
                                @toggle="onToothClick"
                            />
                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#e24b4b]" />Caries</span>
                                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#5d6674]" />Existing filling</span>
                                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#d6d9df] ring-1 ring-[#97a0ab]" />Existing crown / implant</span>
                                <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-[#3ccf7e]" />Planned treatment</span>
                            </div>
                        </div>

                        <div>
                            <template v-if="mode === 'diagnosis'">
                                <DiagnosisPanel
                                    v-if="selected.length"
                                    :chart="plan.chart"
                                    :selected="selected"
                                    @toggle-condition="toggleCondition"
                                    @toggle-surface="toggleSurface"
                                    @set-note="setNote"
                                    @clear="clearTeeth"
                                />
                                <div v-else class="space-y-2 text-sm text-muted-foreground">
                                    <p class="font-medium text-foreground">Record what you see on the X-ray.</p>
                                    <p>Click a tooth (or several) and mark caries surfaces, existing fillings, crowns, missing teeth…</p>
                                    <p>Then switch to <b>2. Treatment</b> to add the treatments.</p>
                                </div>
                            </template>

                            <template v-else>
                                <div class="mb-3 grid gap-1.5">
                                    <Label class="text-xs text-muted-foreground">Add treatments to</Label>
                                    <NativeSelect v-model="targetVisitId" class="h-8">
                                        <option v-for="(visit, i) in plan.visits" :key="visit.id" :value="visit.id">
                                            {{ visit.title || `Visit ${i + 1}` }}
                                        </option>
                                    </NativeSelect>
                                </div>
                                <ProcedurePicker
                                    :procedures="procedures"
                                    :selected="selected"
                                    :currency="plan.currency"
                                    :rate="rate(plan.currency)"
                                    @add="addProcedure"
                                />
                            </template>
                        </div>
                    </div>
                </section>

                <!-- Visits -->
                <section
                    v-for="(visit, vi) in plan.visits"
                    :key="visit.id"
                    class="rounded-xl border bg-card transition"
                    :class="targetVisitId === visit.id && mode === 'treatment' ? 'border-primary/60 ring-1 ring-primary/30' : 'border-sidebar-border/70 dark:border-sidebar-border'"
                >
                    <div class="flex flex-wrap items-end gap-3 border-b px-4 py-3">
                        <div class="grid min-w-40 flex-1 gap-1">
                            <Label class="text-xs text-muted-foreground">Visit {{ vi + 1 }}</Label>
                            <Input v-model="visit.title" class="h-8 font-medium" :placeholder="`Visit ${vi + 1}`" />
                        </div>
                        <div class="grid w-28 gap-1">
                            <Label class="text-xs text-muted-foreground">Days at clinic</Label>
                            <Input v-model="visit.stay_days" type="number" min="0" class="h-8" placeholder="e.g. 5" />
                        </div>
                        <div class="grid gap-1">
                            <Label class="text-xs text-muted-foreground">Healing time after</Label>
                            <div class="flex gap-1">
                                <Input v-model="visit.wait_value" type="number" min="0" class="h-8 w-16" placeholder="—" />
                                <NativeSelect v-model="visit.wait_unit" class="h-8 w-24">
                                    <option value="days">days</option>
                                    <option value="weeks">weeks</option>
                                    <option value="months">months</option>
                                </NativeSelect>
                            </div>
                        </div>
                        <Button
                            v-if="mode === 'treatment' && targetVisitId !== visit.id"
                            size="sm"
                            variant="outline"
                            class="h-8"
                            @click="targetVisitId = visit.id"
                        >
                            Add treatments here
                        </Button>
                        <Button
                            v-if="plan.visits.length > 1"
                            size="sm"
                            variant="ghost"
                            class="h-8 text-destructive"
                            title="Delete visit"
                            @click="removeVisit(visit)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>

                    <div v-if="!visit.items.length" class="px-4 py-6 text-center text-sm text-muted-foreground">
                        No treatments yet. Select teeth on the chart and pick a treatment
                        <template v-if="mode === 'diagnosis'"> (in <b>2. Treatment</b>)</template>.
                    </div>

                    <div v-else class="divide-y">
                        <div v-for="item in visit.items" :key="item.id" class="flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-2.5 text-sm">
                            <div class="min-w-48 flex-1">
                                <div class="flex items-center gap-1.5 font-medium">
                                    {{ itemName(item, 'en') }}
                                    <span v-if="item.teeth.length" class="font-normal text-muted-foreground">({{ formatTeeth(item.teeth, JAWS) }})</span>
                                    <Video v-if="item.video_url" class="size-3.5 text-muted-foreground" />
                                </div>
                                <input
                                    v-model="item.note"
                                    class="w-full bg-transparent text-xs text-muted-foreground outline-none placeholder:text-muted-foreground/60 focus:text-foreground"
                                    placeholder="Add a note for the patient (optional)"
                                />
                            </div>
                            <div class="flex items-center gap-1">
                                <Input v-model="item.quantity" type="number" min="1" class="h-8 w-16 text-right tabular-nums" title="Quantity" />
                                <span class="text-muted-foreground">×</span>
                                <Input v-model="item.unit_price" type="number" min="0" step="0.01" class="h-8 w-24 text-right tabular-nums" title="Unit price" />
                            </div>
                            <div class="w-24 text-right font-medium tabular-nums">
                                {{ money((Number(item.quantity) || 0) * (Number(item.unit_price) || 0), plan.currency) }}
                            </div>
                            <NativeSelect
                                v-if="plan.visits.length > 1"
                                :model-value="visit.id"
                                class="h-8 w-28"
                                title="Move to another visit"
                                @update:model-value="moveItem(visit, item, String($event))"
                            >
                                <option v-for="(v, i) in plan.visits" :key="v.id" :value="v.id">{{ v.title || `Visit ${i + 1}` }}</option>
                            </NativeSelect>
                            <Button size="sm" variant="ghost" class="h-8 text-muted-foreground hover:text-destructive" title="Remove" @click="removeItem(visit, item)">
                                <X class="size-4" />
                            </Button>
                        </div>
                    </div>

                    <div class="flex justify-end border-t px-4 py-2 text-sm">
                        <span class="text-muted-foreground">Visit total:</span>
                        <span class="ml-2 w-24 text-right font-semibold tabular-nums">{{ money(visitTotal(visit), plan.currency) }}</span>
                    </div>
                </section>

                <Button variant="outline" @click="addVisit"><Plus class="size-4" />Add visit</Button>
            </div>

            <!-- Side column -->
            <div class="space-y-4">
                <section class="space-y-3 rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <h2 class="font-medium">Panoramic X-ray</h2>
                    <XrayCard v-model:url="xrayUrl" v-model:taken-at="plan.xray_taken_at" :plan-id="props.plan.id" />
                </section>

                <section class="space-y-3 rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <h2 class="font-medium">Price</h2>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="grid gap-1">
                            <Label class="text-xs text-muted-foreground">Currency</Label>
                            <NativeSelect v-model="plan.currency" class="h-8">
                                <option v-for="(symbol, code) in currencies" :key="code" :value="code">{{ code }}</option>
                            </NativeSelect>
                        </div>
                        <div class="grid gap-1">
                            <Label class="text-xs text-muted-foreground">Discount</Label>
                            <div class="flex gap-1">
                                <Input v-model="plan.discount_value" type="number" min="0" class="h-8" />
                                <NativeSelect v-model="plan.discount_type" class="h-8 w-16">
                                    <option value="amount">{{ currencies[plan.currency] }}</option>
                                    <option value="percent">%</option>
                                </NativeSelect>
                            </div>
                        </div>
                    </div>
                    <dl class="space-y-1 border-t pt-3 text-sm">
                        <div class="flex justify-between"><dt class="text-muted-foreground">Subtotal</dt><dd class="tabular-nums">{{ money(subtotal, plan.currency) }}</dd></div>
                        <div v-if="discount" class="flex justify-between"><dt class="text-muted-foreground">Discount</dt><dd class="tabular-nums">−{{ money(discount, plan.currency) }}</dd></div>
                        <div class="flex justify-between text-base font-semibold"><dt>Total</dt><dd class="tabular-nums">{{ money(total, plan.currency) }}</dd></div>
                    </dl>
                    <p v-if="plan.currency !== clinicCurrency" class="text-xs text-muted-foreground">
                        Converted from {{ clinicCurrency }} with your rate (1 {{ clinicCurrency }} = {{ rate(plan.currency) }} {{ plan.currency }}).
                    </p>
                </section>

                <section class="space-y-3 rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <h2 class="font-medium">For the patient</h2>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="grid gap-1">
                            <Label class="text-xs text-muted-foreground">Language</Label>
                            <NativeSelect v-model="plan.language" class="h-8">
                                <option v-for="(label, code) in languages" :key="code" :value="code">{{ label }}</option>
                            </NativeSelect>
                        </div>
                        <div class="grid gap-1">
                            <Label class="text-xs text-muted-foreground">Offer valid until</Label>
                            <Input v-model="plan.valid_until" type="date" class="h-8" />
                        </div>
                    </div>
                    <div class="grid gap-1">
                        <Label class="text-xs text-muted-foreground">Dentist (shown on the plan)</Label>
                        <NativeSelect v-model="plan.dentist_id" class="h-8">
                            <option :value="null">—</option>
                            <option v-for="dentist in dentists" :key="dentist.id" :value="dentist.id">{{ dentist.name }}</option>
                        </NativeSelect>
                    </div>
                    <div class="grid gap-1">
                        <Label class="text-xs text-muted-foreground">Personal message (in the patient's language)</Label>
                        <Textarea v-model="plan.patient_note" rows="3" placeholder="e.g. As discussed on WhatsApp, we suggest…" />
                    </div>
                    <label class="flex items-start gap-2 text-sm">
                        <input v-model="plan.is_preliminary" type="checkbox" class="mt-0.5 size-4 accent-primary" />
                        <span>
                            Preliminary plan
                            <span class="block text-xs text-muted-foreground">
                                Tells the patient that the final plan and price are confirmed after the exam at the clinic.
                            </span>
                        </span>
                    </label>
                </section>

                <section class="space-y-3 rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <h2 class="font-medium">Animation</h2>
                    <p class="text-sm text-muted-foreground">
                        The patient sees their treatment played step by step, made from this chart and these visits.
                    </p>
                    <Button variant="outline" class="w-full" @click="previewOpen = true">
                        <Clapperboard class="size-4" />Preview the animation
                    </Button>
                </section>
            </div>
        </div>

        <SendDialog
            v-model:open="sendOpen"
            :plan-id="props.plan.id"
            :share-url="shareUrl"
            :pdf-url="pdf(props.plan.id).url"
            :patient="patient"
            :clinic-name="clinic.name"
            :t="t"
            @sent="onSent"
        />

        <Dialog v-model:open="previewOpen">
            <DialogContent class="sm:max-w-4xl">
                <DialogHeader>
                    <DialogTitle>{{ t.plan_in_motion }}</DialogTitle>
                    <DialogDescription>{{ t.plan_in_motion_text }}</DialogDescription>
                </DialogHeader>
                <TreatmentAnimation
                    v-if="previewOpen"
                    :chart="plan.chart"
                    :visits="plan.visits"
                    :t="t"
                    :language="plan.language"
                    :brand-color="clinic.brand_color"
                />
            </DialogContent>
        </Dialog>
    </div>
</template>

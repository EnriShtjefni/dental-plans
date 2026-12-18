// The tooth-state model behind the chart and the animation.
//
// The diagnosis (what the dentist recorded) is turned into a "mouth state".
// Each plan item changes that state the way the real procedure would
// (an extraction removes the tooth, an implant adds a screw, a bridge joins
// crowns…). Applying the items visit by visit gives the picture after every
// visit and the steps of the animation.

import type {
    Chart,
    Condition,
    PlanItem,
    PlanVisit,
    Surface,
    ToothRecord,
    Translations,
    Visual,
} from '@/types/plan';
import { duration, trans } from './format';
import {
    ALL_TEETH,
    archOf,
    archTeeth,
    formatTeeth,
    sortTeeth,
    surfaceLabel,
    type Arch,
} from './teeth';

export interface ToothState {
    conditions: Condition[];
    caries: Surface[];
    filling: Surface[];
    /** Conditions added by the treatment plan (drawn as new work). */
    planned: Condition[];
    plannedFilling: Surface[];
    /** The tooth was removed by the treatment plan. */
    extracted: boolean;
    /** Teeth of the same bridge / full-arch prosthesis share a group. */
    group: string | null;
}

export interface MouthState {
    teeth: Record<number, ToothState>;
    whitened: boolean;
}

export type ToolKind = 'drill' | 'sparkle' | 'light';

export interface AnimationStep {
    key: string;
    kind: 'intro' | 'visit' | 'item' | 'healing' | 'final';
    visitNumber: number | null;
    title: string;
    subtitle: string;
    state: MouthState;
    focus: number[];
    tool: ToolKind | null;
    visual: Visual | null;
    duration: number;
}

/** Implant positions for full-arch solutions. */
export const ALL_ON_POSITIONS: Record<'all_on_4' | 'all_on_6', Record<Arch, number[]>> = {
    all_on_4: { upper: [15, 12, 22, 25], lower: [45, 42, 32, 35] },
    all_on_6: { upper: [16, 14, 12, 22, 24, 26], lower: [46, 44, 42, 32, 34, 36] },
};

/** Order used when listing the findings of a tooth. */
export const CONDITION_ORDER: Condition[] = [
    'missing', 'radix', 'implant', 'abutment', 'pontic', 'crown', 'temp_crown', 'veneer',
    'inlay', 'filling', 'caries', 'root_canal', 'post', 'cyst', 'worn', 'fracture',
    'mobile', 'denture', 'hybrid', 'bone_graft', 'sinus_lift',
];

/** Conditions that live in the bone and survive an extraction. */
const BONE_CONDITIONS: Condition[] = ['bone_graft', 'sinus_lift'];

const TOOL_BY_VISUAL: Partial<Record<Visual, ToolKind>> = {
    filling: 'drill',
    inlay: 'drill',
    root_canal: 'drill',
    post: 'drill',
    crown: 'drill',
    temp_crown: 'drill',
    bridge: 'drill',
    veneer: 'drill',
    implant: 'drill',
    sinus_lift: 'drill',
    bone_graft: 'drill',
    all_on_4: 'drill',
    all_on_6: 'drill',
    cleaning: 'sparkle',
    whitening: 'light',
};

const DURATION_BY_VISUAL: Partial<Record<Visual, number>> = {
    extraction: 2600,
    implant: 3000,
    all_on_4: 3600,
    all_on_6: 3600,
    bridge: 3000,
    whitening: 3000,
};

export function emptyTooth(): ToothState {
    return {
        conditions: [],
        caries: [],
        filling: [],
        planned: [],
        plannedFilling: [],
        extracted: false,
        group: null,
    };
}

export function has(tooth: ToothState | undefined, condition: Condition): boolean {
    return !!tooth?.conditions.includes(condition);
}

/** No tooth, implant or prosthetic tooth in this position. */
export function isGone(tooth: ToothState | undefined): boolean {
    return has(tooth, 'missing');
}

export function presentTeeth(state: MouthState): number[] {
    return ALL_TEETH.filter((fdi) => !isGone(state.teeth[fdi]));
}

export function baselineState(chart: Chart): MouthState {
    const teeth: Record<number, ToothState> = {};

    for (const fdi of ALL_TEETH) {
        const record = chart[String(fdi)];
        const tooth = emptyTooth();

        if (record) {
            tooth.conditions = [...record.conditions];
            tooth.caries = [...(record.caries ?? [])];
            tooth.filling = [...(record.filling ?? [])];

            // A replaced tooth is not "missing" any more.
            if (['pontic', 'implant', 'denture', 'hybrid'].some((c) => tooth.conditions.includes(c as Condition))) {
                tooth.conditions = tooth.conditions.filter((c) => c !== 'missing');
            }
        }

        teeth[fdi] = tooth;
    }

    return { teeth, whitened: false };
}

function cloneState(state: MouthState): MouthState {
    const teeth: Record<number, ToothState> = {};

    for (const [fdi, tooth] of Object.entries(state.teeth)) {
        teeth[Number(fdi)] = {
            ...tooth,
            conditions: [...tooth.conditions],
            caries: [...tooth.caries],
            filling: [...tooth.filling],
            planned: [...tooth.planned],
            plannedFilling: [...tooth.plannedFilling],
        };
    }

    return { teeth, whitened: state.whitened };
}

function add(tooth: ToothState, ...conditions: Condition[]): void {
    for (const condition of conditions) {
        if (!tooth.conditions.includes(condition)) tooth.conditions.push(condition);
        if (!tooth.planned.includes(condition)) tooth.planned.push(condition);
    }
}

function remove(tooth: ToothState, ...conditions: Condition[]): void {
    tooth.conditions = tooth.conditions.filter((c) => !conditions.includes(c));
    tooth.planned = tooth.planned.filter((c) => !conditions.includes(c));
}

function extract(tooth: ToothState): void {
    const wasPresent = !isGone(tooth);
    const bone = tooth.conditions.filter((c) => BONE_CONDITIONS.includes(c));
    const plannedBone = tooth.planned.filter((c) => BONE_CONDITIONS.includes(c));

    Object.assign(tooth, emptyTooth(), {
        conditions: ['missing', ...bone],
        planned: plannedBone,
        extracted: wasPresent || tooth.extracted,
    });
}

/** Put a crown on a tooth, an implant or a gap (which becomes a pontic). */
function placeCrown(tooth: ToothState, kind: 'crown' | 'temp_crown'): void {
    if (isGone(tooth)) {
        remove(tooth, 'missing');
        add(tooth, 'pontic');
    }

    remove(tooth, 'caries', 'filling', 'inlay', 'worn', 'fracture', 'veneer', 'radix');
    tooth.caries = [];
    tooth.filling = [];
    tooth.plannedFilling = [];

    if (has(tooth, 'implant')) add(tooth, 'abutment');
    if (kind === 'crown') remove(tooth, 'temp_crown');

    add(tooth, kind);
}

/** Apply one plan item to the mouth and return the new state. */
export function applyItem(state: MouthState, item: PlanItem): MouthState {
    const next = cloneState(state);
    const get = (fdi: number): ToothState => (next.teeth[fdi] ??= emptyTooth());
    const teeth = sortTeeth(item.teeth);
    const arches = [...new Set(teeth.map(archOf))];

    switch (item.visual) {
        case 'extraction':
            teeth.forEach((fdi) => extract(get(fdi)));
            break;

        case 'implant':
            for (const fdi of teeth) {
                const tooth = get(fdi);

                if (!isGone(tooth) && !has(tooth, 'implant')) extract(tooth);

                remove(tooth, 'missing');
                add(tooth, 'implant');
                tooth.group = null;
            }
            break;

        case 'abutment':
            for (const fdi of teeth) {
                const tooth = get(fdi);
                remove(tooth, 'missing');
                add(tooth, 'implant', 'abutment');
            }
            break;

        case 'crown':
        case 'temp_crown':
            teeth.forEach((fdi) => placeCrown(get(fdi), item.visual as 'crown' | 'temp_crown'));
            break;

        case 'bridge':
            for (const fdi of teeth) {
                const tooth = get(fdi);
                placeCrown(tooth, 'crown');
                tooth.group = item.id;
            }
            break;

        case 'veneer':
            for (const fdi of teeth) {
                const tooth = get(fdi);
                add(tooth, 'veneer');
                tooth.caries = tooth.caries.filter((s) => s !== 'B');
            }
            break;

        case 'filling':
        case 'inlay':
            for (const fdi of teeth) {
                const tooth = get(fdi);
                const surfaces: Surface[] = item.surfaces.length
                    ? item.surfaces
                    : tooth.caries.length
                      ? [...tooth.caries]
                      : ['O'];

                for (const surface of surfaces) {
                    if (!tooth.filling.includes(surface)) tooth.filling.push(surface);
                    if (!tooth.plannedFilling.includes(surface)) tooth.plannedFilling.push(surface);
                }

                tooth.caries = tooth.caries.filter((s) => !surfaces.includes(s));

                if (!tooth.caries.length) remove(tooth, 'caries');

                add(tooth, item.visual === 'inlay' ? 'inlay' : 'filling');
            }
            break;

        case 'root_canal':
            for (const fdi of teeth) {
                const tooth = get(fdi);
                add(tooth, 'root_canal');
                remove(tooth, 'cyst');
            }
            break;

        case 'post':
            teeth.forEach((fdi) => add(get(fdi), 'post'));
            break;

        case 'sinus_lift':
            teeth.filter((fdi) => archOf(fdi) === 'upper').forEach((fdi) => add(get(fdi), 'sinus_lift'));
            break;

        case 'bone_graft':
            teeth.forEach((fdi) => add(get(fdi), 'bone_graft'));
            break;

        case 'whitening':
            next.whitened = true;
            break;

        case 'denture':
            for (const fdi of teeth) {
                const tooth = get(fdi);

                if (isGone(tooth) && fdi % 10 !== 8) {
                    remove(tooth, 'missing');
                    add(tooth, 'denture');
                    tooth.group = item.id;
                }
            }
            break;

        case 'all_on_4':
        case 'all_on_6':
            for (const arch of arches) {
                const positions = ALL_ON_POSITIONS[item.visual][arch];

                for (const fdi of archTeeth(arch)) {
                    const tooth = get(fdi);
                    extract(tooth);

                    if (positions.includes(fdi)) {
                        remove(tooth, 'missing');
                        add(tooth, 'implant', 'abutment');
                    }

                    if (fdi % 10 <= 6) {
                        if (isGone(tooth)) {
                            remove(tooth, 'missing');
                            add(tooth, 'pontic');
                        }

                        add(tooth, 'hybrid');
                        tooth.group = item.id;
                    }
                }
            }
            break;

        case 'hybrid_bridge':
            for (const arch of arches) {
                for (const fdi of archTeeth(arch).filter((t) => t % 10 <= 6)) {
                    const tooth = get(fdi);

                    if (isGone(tooth)) {
                        remove(tooth, 'missing');
                        add(tooth, 'pontic');
                    }

                    remove(tooth, 'caries', 'filling', 'crown', 'temp_crown', 'veneer');
                    add(tooth, 'hybrid');
                    tooth.group = item.id;
                }
            }
            break;

        default:
            break;
    }

    return next;
}

export function applyVisit(state: MouthState, visit: PlanVisit): MouthState {
    return visit.items.reduce((current, item) => applyItem(current, item), state);
}

/** The mouth after each visit (index 0 = after the first visit). */
export function statesAfterVisits(chart: Chart, visits: PlanVisit[]): MouthState[] {
    const states: MouthState[] = [];
    let state = baselineState(chart);

    for (const visit of visits) {
        state = applyVisit(state, visit);
        states.push(state);
    }

    return states;
}

export function teethTreatedIn(items: PlanItem[]): number[] {
    return sortTeeth(items.filter((item) => item.visual !== 'none').flatMap((item) => item.teeth));
}

export function teethWithFindings(chart: Chart): number[] {
    return ALL_TEETH.filter((fdi) => (chart[String(fdi)]?.conditions.length ?? 0) > 0);
}

export function itemName(item: Pick<PlanItem, 'name'>, language: string): string {
    return item.name[language] || item.name.en || Object.values(item.name)[0] || '';
}

/** "Caries – M, O, D, Root canal treated" for the diagnosis list. */
export function diagnosisText(record: ToothRecord | undefined, fdi: number, t: Translations): string | null {
    if (!record || !record.conditions.length) return null;

    const ordered = [...record.conditions].sort(
        (a, b) => CONDITION_ORDER.indexOf(a) - CONDITION_ORDER.indexOf(b),
    );

    const parts = ordered.map((condition) => {
        const label: string = t.conditions?.[condition] ?? condition;
        const surfaces = condition === 'caries' ? record.caries : condition === 'filling' ? record.filling : undefined;

        return surfaces?.length
            ? `${label} – ${surfaces.map((s) => surfaceLabel(s, fdi)).join(', ')}`
            : label;
    });

    if (record.note) parts.push(record.note);

    return parts.join(', ');
}

/** The steps of the "Your plan in motion" animation. */
export function buildSteps(chart: Chart, visits: PlanVisit[], t: Translations, language: string): AnimationStep[] {
    const jawNames = { upper: t.upper_jaw, lower: t.lower_jaw };
    const steps: AnimationStep[] = [];
    let state = baselineState(chart);

    steps.push({
        key: 'intro',
        kind: 'intro',
        visitNumber: null,
        title: t.anim_today,
        subtitle: '',
        state,
        focus: [],
        tool: null,
        visual: null,
        duration: 2200,
    });

    const visibleVisits = visits.filter((visit) => visit.items.some((item) => item.visual !== 'none'));

    visibleVisits.forEach((visit, index) => {
        const number = visits.indexOf(visit) + 1;

        steps.push({
            key: `visit-${visit.id}`,
            kind: 'visit',
            visitNumber: number,
            title: visit.title || trans(t.visit, { number }),
            subtitle: visit.stay_days ? trans(t.stay, { duration: duration(visit.stay_days, 'days', t) }) : '',
            state,
            focus: [],
            tool: null,
            visual: null,
            duration: 1700,
        });

        for (const item of visit.items.filter((i) => i.visual !== 'none')) {
            state = applyItem(state, item);

            steps.push({
                key: `item-${item.id}`,
                kind: 'item',
                visitNumber: number,
                title: itemName(item, language),
                subtitle: formatTeeth(item.teeth, jawNames),
                state,
                focus: item.teeth.length ? sortTeeth(item.teeth) : presentTeeth(state),
                tool: TOOL_BY_VISUAL[item.visual] ?? null,
                visual: item.visual,
                duration: DURATION_BY_VISUAL[item.visual] ?? 2600,
            });
        }

        if (visit.wait_value && index < visibleVisits.length - 1) {
            steps.push({
                key: `healing-${visit.id}`,
                kind: 'healing',
                visitNumber: number,
                title: trans(t.anim_healing, { duration: duration(visit.wait_value, visit.wait_unit, t) }),
                subtitle: '',
                state,
                focus: [],
                tool: null,
                visual: null,
                duration: 2000,
            });
        }
    });

    steps.push({
        key: 'final',
        kind: 'final',
        visitNumber: null,
        title: t.anim_new_smile,
        subtitle: '',
        state,
        focus: teethTreatedIn(visits.flatMap((visit) => visit.items)),
        tool: 'sparkle',
        visual: null,
        duration: 3400,
    });

    return steps;
}

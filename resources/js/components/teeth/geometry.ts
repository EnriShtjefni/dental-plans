// Shapes and layout of the 2D tooth chart (front view, like a dental chart:
// upper teeth on top with roots up, lower teeth below with roots down).
//
// Every tooth is drawn in its own local coordinates: x = 0 is the middle of the
// tooth, y = 0 is the gum line (where crown and root meet), the crown grows
// towards +y and the roots towards -y. Lower teeth are the same drawings
// mirrored vertically, so one set of shapes serves both jaws.

import type { Surface } from '@/types/plan';
import {
    archOf,
    mesialIsRight,
    toothType,
    type ToothType,
} from '@/lib/teeth';

export const VIEW_W = 1000;
export const VIEW_H = 540;
export const SLOT = 56;
export const FIRST_X = 80;
export const UPPER_CEJ = 178;
export const LOWER_CEJ = 382;
export const LABEL_UPPER_Y = 262;
export const LABEL_LOWER_Y = 302;
export const DIVIDER_Y = 282;

export function slotX(index: number): number {
    return FIRST_X + index * SLOT;
}

export interface ToothDims {
    /** Width of the crown at the gum line. */
    cw: number;
    /** Widest width of the crown. */
    w: number;
    /** Crown height. */
    h: number;
    /** Root length. */
    rh: number;
    roots: 1 | 2;
    /** Height (as a fraction of h) where the biting edge starts. */
    corner: number;
}

const UPPER_DIMS: Record<ToothType, ToothDims> = {
    central: { cw: 33, w: 46, h: 58, rh: 72, roots: 1, corner: 0.97 },
    lateral: { cw: 27, w: 38, h: 50, rh: 66, roots: 1, corner: 0.95 },
    canine: { cw: 31, w: 42, h: 57, rh: 88, roots: 1, corner: 0.8 },
    premolar: { cw: 31, w: 42, h: 47, rh: 70, roots: 1, corner: 0.85 },
    molar: { cw: 44, w: 53, h: 43, rh: 64, roots: 2, corner: 0.86 },
};

const LOWER_DIMS: Record<ToothType, ToothDims> = {
    central: { cw: 22, w: 30, h: 46, rh: 62, roots: 1, corner: 0.96 },
    lateral: { cw: 23, w: 32, h: 47, rh: 64, roots: 1, corner: 0.96 },
    canine: { cw: 29, w: 38, h: 54, rh: 80, roots: 1, corner: 0.8 },
    premolar: { cw: 30, w: 41, h: 46, rh: 72, roots: 1, corner: 0.85 },
    molar: { cw: 45, w: 54, h: 41, rh: 62, roots: 2, corner: 0.86 },
};

export function dimsFor(fdi: number): ToothDims {
    const base = (archOf(fdi) === 'upper' ? UPPER_DIMS : LOWER_DIMS)[toothType(fdi)];

    // Wisdom teeth are a little smaller.
    if (fdi % 10 === 8) {
        return { ...base, cw: base.cw * 0.92, w: base.w * 0.92, h: base.h * 0.93, rh: base.rh * 0.9 };
    }

    return base;
}

const f = (n: number) => Math.round(n * 10) / 10;

/** Outline of the crown. A worn tooth is shorter with a flat edge. */
export function crownPath(d: ToothDims, type: ToothType, worn = false): string {
    const hw = d.w / 2;
    const hc = d.cw / 2;
    const h = worn ? d.h * 0.84 : d.h;
    const cy = h * (worn ? 0.97 : d.corner);
    const maxY = h * 0.55;

    let edge: string;

    if (worn || type === 'central' || type === 'lateral') {
        edge = `Q 0 ${f(h * 1.015)} ${f(hw - 4)} ${f(cy)}`;
    } else if (type === 'canine') {
        edge = `C ${f(-hw * 0.45)} ${f(h * 0.9)} ${f(-hw * 0.18)} ${f(h)} 0 ${f(h)} C ${f(hw * 0.18)} ${f(h)} ${f(hw * 0.45)} ${f(h * 0.9)} ${f(hw - 4)} ${f(cy)}`;
    } else if (type === 'premolar') {
        edge = `Q 0 ${f(h * 1.1)} ${f(hw - 4)} ${f(cy)}`;
    } else {
        edge = `Q ${f(-hw * 0.5)} ${f(h * 1.07)} 0 ${f(h * 0.94)} Q ${f(hw * 0.5)} ${f(h * 1.07)} ${f(hw - 4)} ${f(cy)}`;
    }

    return [
        `M ${f(-hc)} 0`,
        `C ${f(-hc - 1)} ${f(h * 0.2)} ${f(-hw)} ${f(h * 0.3)} ${f(-hw)} ${f(maxY)}`,
        `C ${f(-hw)} ${f(h * 0.75)} ${f(-hw + 1)} ${f(cy)} ${f(-hw + 4)} ${f(cy)}`,
        edge,
        `C ${f(hw - 1)} ${f(cy)} ${f(hw)} ${f(h * 0.75)} ${f(hw)} ${f(maxY)}`,
        `C ${f(hw)} ${f(h * 0.3)} ${f(hc + 1)} ${f(h * 0.2)} ${f(hc)} 0`,
        `Q 0 -5 ${f(-hc)} 0`,
        'Z',
    ].join(' ');
}

/** A smaller copy of the crown, used as the veneer shell on the front face. */
export function veneerPath(d: ToothDims, type: ToothType): string {
    return crownPath({ ...d, w: d.w * 0.82, cw: d.cw * 0.8, h: d.h * 0.9 }, type);
}

export function rootPath(d: ToothDims): string {
    const rh = d.rh;

    if (d.roots === 1) {
        const a = d.cw * 0.46;

        return `M ${f(-a)} 2 C ${f(-a)} ${f(-rh * 0.45)} ${f(-a * 0.42)} ${f(-rh * 0.93)} 0 ${f(-rh)} C ${f(a * 0.42)} ${f(-rh * 0.93)} ${f(a)} ${f(-rh * 0.45)} ${f(a)} 2 Z`;
    }

    const b = d.cw / 2 - 1;

    return [
        `M ${f(-b)} 2`,
        `C ${f(-b - 2)} ${f(-rh * 0.45)} ${f(-b * 0.95)} ${f(-rh * 0.9)} ${f(-b * 0.62)} ${f(-rh)}`,
        `C ${f(-b * 0.36)} ${f(-rh * 0.99)} ${f(-b * 0.2)} ${f(-rh * 0.6)} ${f(-b * 0.12)} ${f(-rh * 0.34)}`,
        `Q 0 ${f(-rh * 0.22)} ${f(b * 0.12)} ${f(-rh * 0.34)}`,
        `C ${f(b * 0.2)} ${f(-rh * 0.6)} ${f(b * 0.36)} ${f(-rh * 0.99)} ${f(b * 0.62)} ${f(-rh)}`,
        `C ${f(b * 0.95)} ${f(-rh * 0.9)} ${f(b + 2)} ${f(-rh * 0.45)} ${f(b)} 2`,
        'Z',
    ].join(' ');
}

/** Lines along the root canals (shown after a root canal treatment). */
export function canalPaths(d: ToothDims): string[] {
    const rh = d.rh;

    if (d.roots === 1) {
        return [`M 0 ${f(d.h * 0.2)} L 0 ${f(-rh + 7)}`];
    }

    const b = d.cw / 2 - 1;

    return [
        `M ${f(-b * 0.15)} ${f(d.h * 0.18)} Q ${f(-b * 0.45)} ${f(-rh * 0.45)} ${f(-b * 0.6)} ${f(-rh + 6)}`,
        `M ${f(b * 0.15)} ${f(d.h * 0.18)} Q ${f(b * 0.45)} ${f(-rh * 0.45)} ${f(b * 0.6)} ${f(-rh + 6)}`,
    ];
}

export function postPath(d: ToothDims): string {
    const len = d.rh * 0.5;
    const x = d.roots === 2 ? -(d.cw / 2 - 1) * 0.3 : 0;

    return `M ${f(x - 2.4)} ${f(d.h * 0.3)} L ${f(x + 2.4)} ${f(d.h * 0.3)} L ${f(x + 1.6)} ${f(-len)} L ${f(x - 1.6)} ${f(-len)} Z`;
}

export function apexes(d: ToothDims): { x: number; y: number }[] {
    if (d.roots === 1) return [{ x: 0, y: -d.rh - 3 }];

    const b = d.cw / 2 - 1;

    return [
        { x: f(-b * 0.62), y: -d.rh - 3 },
        { x: f(b * 0.62), y: -d.rh - 3 },
    ];
}

/** What is left of a broken tooth (root remnant). */
export function stumpPath(d: ToothDims): string {
    const hc = d.cw / 2;

    return `M ${f(-hc)} 0 L ${f(-hc + 2)} 7 L ${f(-hc * 0.4)} 10 L 0 5 L ${f(hc * 0.45)} 11 L ${f(hc - 2)} 6 L ${f(hc)} 0 Q 0 -5 ${f(-hc)} 0 Z`;
}

export const IMPLANT_LENGTH = 58;

export const IMPLANT_PATH = `M -7.5 -4 L 7.5 -4 L 7 ${-IMPLANT_LENGTH * 0.8} Q 6 ${-IMPLANT_LENGTH + 2} 0 ${-IMPLANT_LENGTH} Q -6 ${-IMPLANT_LENGTH + 2} -7 ${-IMPLANT_LENGTH * 0.8} Z`;

export const IMPLANT_THREADS = (() => {
    const lines: string[] = [];

    for (let y = -11; y > -IMPLANT_LENGTH + 6; y -= 6.5) {
        lines.push(`M -7.5 ${f(y)} L 7.5 ${f(y - 2.5)}`);
    }

    return lines.join(' ');
})();

export const ABUTMENT_PATH = 'M -6 -4 L 6 -4 L 4.5 14 L -4.5 14 Z';

/** Where a surface sits on the front view of the crown. */
export interface SurfaceEllipse {
    cx: number;
    cy: number;
    rx: number;
    ry: number;
}

export function cariesShape(surface: Surface, d: ToothDims, fdi: number): SurfaceEllipse {
    const hw = d.w / 2;
    const h = d.h;
    const mesialSign = mesialIsRight(fdi) ? 1 : -1;

    switch (surface) {
        case 'O':
            return { cx: 0, cy: h * 0.86, rx: d.w * 0.2, ry: h * 0.09 };
        case 'M':
            return { cx: mesialSign * hw * 0.64, cy: h * 0.58, rx: d.w * 0.11, ry: h * 0.15 };
        case 'D':
            return { cx: -mesialSign * hw * 0.64, cy: h * 0.58, rx: d.w * 0.11, ry: h * 0.15 };
        case 'B':
            return { cx: 0, cy: h * 0.45, rx: d.w * 0.15, ry: h * 0.13 };
        case 'L':
        default:
            return { cx: 0, cy: h * 0.45, rx: d.w * 0.1, ry: h * 0.09 };
    }
}

/** Filling patches (clipped to the crown outline when drawn). */
export function fillingPath(surface: Surface, d: ToothDims, fdi: number): string {
    const hw = d.w / 2;
    const h = d.h;
    const mesialSign = mesialIsRight(fdi) ? 1 : -1;
    const ellipse = (cx: number, cy: number, rx: number, ry: number) =>
        `M ${f(cx - rx)} ${f(cy)} A ${f(rx)} ${f(ry)} 0 1 0 ${f(cx + rx)} ${f(cy)} A ${f(rx)} ${f(ry)} 0 1 0 ${f(cx - rx)} ${f(cy)} Z`;

    switch (surface) {
        case 'O':
            return ellipse(0, h * 0.86, d.w * 0.3, h * 0.14);
        case 'M':
            return ellipse(mesialSign * hw * 0.62, h * 0.56, d.w * 0.16, h * 0.21);
        case 'D':
            return ellipse(-mesialSign * hw * 0.62, h * 0.56, d.w * 0.16, h * 0.21);
        case 'B':
            return ellipse(0, h * 0.45, d.w * 0.22, h * 0.17);
        case 'L':
        default:
            return ellipse(0, h * 0.45, d.w * 0.13, h * 0.11);
    }
}

/**
 * Gum for one jaw. Present teeth get a scalloped gum line with papillae
 * between them; gaps get a flat ridge. Returns the filled area and the
 * margin line (stroked separately so the top edge stays soft).
 */
export function gumPaths(present: boolean[]): { area: string; margin: string } {
    const left = slotX(0) - SLOT / 2 - 14;
    const right = slotX(present.length - 1) + SLOT / 2 + 14;
    const margin: string[] = [`M ${right} 9`];

    for (let i = present.length - 1; i >= 0; i--) {
        const c = slotX(i);
        const rx = c + SLOT / 2;
        const lx = c - SLOT / 2;

        if (present[i]) {
            margin.push(`L ${rx} 11`, `C ${f(c + SLOT * 0.3)} -3 ${f(c - SLOT * 0.3)} -3 ${lx} 11`);
        } else {
            margin.push(`L ${rx} 7`, `L ${lx} 7`);
        }
    }

    margin.push(`L ${left} 9`);

    return {
        area: `M ${left} ${GUM_TOP} L ${right} ${GUM_TOP} L ${right} 9 ${margin.slice(1).join(' ')} Z`,
        margin: margin.join(' '),
    };
}

/** Where the gum starts fading out towards the roots. */
export const GUM_TOP = -34;

export const COLORS = {
    background: '#f7f9fc',
    bone: '#f0e1cc',
    boneEdge: '#ead6bb',
    gum: '#f09aa9',
    gumEdge: '#de8193',
    enamel: '#fbf6ea',
    white: '#ffffff',
    enamelStroke: '#a7b1bd',
    root: '#fffaf1',
    rootStroke: '#c9b594',
    existing: '#d6d9df',
    existingStroke: '#97a0ab',
    amalgam: '#5d6674',
    caries: '#e24b4b',
    cariesStroke: '#b42323',
    planned: '#3ccf7e',
    plannedStroke: '#13955a',
    plannedSoft: '#d5f5e3',
    titanium: '#c9d0d8',
    titaniumStroke: '#7f8a97',
    canal: '#ef8a4b',
    canalExisting: '#7d8794',
    flange: '#ee93a6',
    flangeStroke: '#d9758a',
    graft: '#ecdcbc',
    graftDot: '#c39e66',
    selection: '#2563eb',
    label: '#64748b',
};

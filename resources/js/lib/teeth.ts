// Tooth numbering helpers (FDI / ISO 3950 notation, used in Europe).

import type { Surface } from '@/types/plan';

/** Upper jaw as seen when facing the patient: 18 … 11 | 21 … 28. */
export const UPPER: number[] = [
    18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28,
];

/** Lower jaw as seen when facing the patient: 48 … 41 | 31 … 38. */
export const LOWER: number[] = [
    48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38,
];

export const ALL_TEETH: number[] = [...UPPER, ...LOWER];

export const SURFACES: Surface[] = ['M', 'O', 'D', 'B', 'L'];

export type ToothType = 'central' | 'lateral' | 'canine' | 'premolar' | 'molar';
export type Arch = 'upper' | 'lower';

export function toothType(fdi: number): ToothType {
    const n = fdi % 10;

    if (n >= 6) return 'molar';
    if (n >= 4) return 'premolar';
    if (n === 3) return 'canine';
    if (n === 2) return 'lateral';

    return 'central';
}

export function quadrant(fdi: number): number {
    return Math.floor(fdi / 10);
}

export function archOf(fdi: number): Arch {
    return quadrant(fdi) <= 2 ? 'upper' : 'lower';
}

export function archTeeth(arch: Arch): number[] {
    return arch === 'upper' ? UPPER : LOWER;
}

/** Position of the tooth in its row (0 = far left of the chart). */
export function slotIndex(fdi: number): number {
    return archTeeth(archOf(fdi)).indexOf(fdi);
}

export function isAnterior(fdi: number): boolean {
    return fdi % 10 <= 3;
}

/**
 * Teeth on the patient's right (quadrants 1 and 4) are on the left of the
 * chart, so their mesial side (towards the middle) is on the right.
 */
export function mesialIsRight(fdi: number): boolean {
    const q = quadrant(fdi);

    return q === 1 || q === 4;
}

/** Front teeth have an incisal edge (I) instead of an occlusal surface (O). */
export function surfaceLabel(surface: Surface, fdi: number): string {
    return surface === 'O' && isAnterior(fdi) ? 'I' : surface;
}

/** Sort teeth the way they appear on the chart: upper row, then lower row. */
export function sortTeeth(teeth: number[]): number[] {
    return [...new Set(teeth)].sort((a, b) => ALL_TEETH.indexOf(a) - ALL_TEETH.indexOf(b));
}

export function isWholeArch(teeth: number[], arch: Arch): boolean {
    const set = new Set(teeth);

    return archTeeth(arch).every((t) => set.has(t));
}

/**
 * Short label for a group of teeth, the way dentists write them:
 * quadrant by quadrant, ascending, with runs of 3+ shortened —
 * e.g. "14–17, 24–27" or "31–34, 37, 41–47". A whole jaw is shown
 * with the jaw names passed in.
 */
export function formatTeeth(
    teeth: number[],
    jawNames?: { upper: string; lower: string },
): string {
    const unique = [...new Set(teeth)];

    if (!unique.length) return '';

    const parts: string[] = [];
    const wholeArches = (['upper', 'lower'] as Arch[]).filter(
        (arch) => jawNames && isWholeArch(unique, arch),
    );

    for (const arch of wholeArches) {
        parts.push(jawNames![arch]);
    }

    for (const q of [1, 2, 3, 4]) {
        if (wholeArches.includes(q <= 2 ? 'upper' : 'lower')) continue;

        const inQuadrant = unique.filter((t) => quadrant(t) === q).sort((a, b) => a - b);
        let run: number[] = [];
        const flush = () => {
            if (run.length >= 3) {
                parts.push(`${run[0]}–${run[run.length - 1]}`);
            } else {
                parts.push(...run.map(String));
            }

            run = [];
        };

        for (const tooth of inQuadrant) {
            if (run.length && tooth !== run[run.length - 1] + 1) flush();

            run.push(tooth);
        }

        flush();
    }

    return parts.join(', ');
}

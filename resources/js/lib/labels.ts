// English labels for the clinic screens.

import type { FormType } from '@/types/forms';
import type { Condition, Unit, Visual } from '@/types/plan';

/** The forms patients sign on the tablet. */
export const FORM_LABELS: Record<FormType, string> = {
    medical_history: 'Medical history',
    consent: 'Treatment consent',
};

export const CATEGORY_LABELS: Record<string, string> = {
    diagnostics: 'Diagnostics',
    preventive: 'Preventive care',
    fillings: 'Fillings',
    endodontics: 'Root canal treatment',
    surgery: 'Surgery',
    implants: 'Implants',
    prosthetics: 'Crowns & bridges',
    dentures: 'Dentures',
    cosmetic: 'Cosmetic',
};

export const UNIT_LABELS: Record<Unit, string> = {
    tooth: 'per tooth',
    arch: 'per jaw',
    area: 'per area',
    mouth: 'once',
};

export const VISUAL_LABELS: Record<Visual, string> = {
    none: 'nothing (no change on the teeth)',
    extraction: 'extraction',
    filling: 'filling',
    inlay: 'inlay / onlay',
    root_canal: 'root canal treatment',
    post: 'post',
    crown: 'crown',
    temp_crown: 'temporary crown',
    bridge: 'bridge',
    veneer: 'veneer',
    implant: 'implant',
    abutment: 'abutment',
    sinus_lift: 'sinus lift',
    bone_graft: 'bone graft',
    cleaning: 'cleaning',
    whitening: 'whitening',
    denture: 'denture',
    all_on_4: 'All-on-4',
    all_on_6: 'All-on-6',
    hybrid_bridge: 'full-arch bridge on implants',
};

/** Findings the dentist can record in the diagnosis, in display order. */
export const DIAGNOSIS_CONDITIONS: { value: Condition; label: string }[] = [
    { value: 'missing', label: 'Missing' },
    { value: 'crown', label: 'Crown' },
    { value: 'root_canal', label: 'Root canal treated' },
    { value: 'implant', label: 'Implant' },
    { value: 'pontic', label: 'Bridge pontic' },
    { value: 'veneer', label: 'Veneer' },
    { value: 'inlay', label: 'Inlay' },
    { value: 'post', label: 'Post' },
    { value: 'radix', label: 'Root remnant' },
    { value: 'worn', label: 'Worn' },
    { value: 'fracture', label: 'Fractured' },
    { value: 'cyst', label: 'Cyst / periapical lesion' },
    { value: 'mobile', label: 'Mobile' },
    { value: 'denture', label: 'Denture' },
];

export const SURFACE_LABELS: Record<string, string> = {
    M: 'Mesial',
    O: 'Occlusal / incisal',
    D: 'Distal',
    B: 'Buccal (front)',
    L: 'Lingual / palatal',
};

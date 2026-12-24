// Shapes of the patient forms sent by the server (see App\Support\FormTemplate).

export type FormType = 'medical_history' | 'consent';

export type FieldKind =
    | 'text'
    | 'tel'
    | 'date'
    | 'long_text'
    | 'yes_no'
    | 'check'
    | 'signature';

export interface FormField {
    key: string;
    kind: FieldKind;
    label: string;
}

/** A form with its wording in one language. */
export interface FormDocument {
    title: string;
    intro: string;
    sections: {
        title: string | null;
        text: string | null;
        fields: FormField[];
    }[];
    yes: string;
    no: string;
    date: string;
}

/** Text, yes/no or tick, or a signature (SVG path). Null = not answered. */
export type FormAnswer = string | boolean | null;
export type FormAnswers = Record<string, FormAnswer>;

export interface FormClinic {
    name: string;
    logo_url: string | null;
    brand_color: string;
}

/** A signed form in a list (see App\Services\FormRow). Dates are in the clinic's time zone. */
export interface FormRow {
    id: number;
    type: FormType;
    language: string;
    signed_date: string;
    signed_time: string;
    patient: { id: number; name: string } | null;
}

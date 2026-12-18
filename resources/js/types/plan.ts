// Shapes of the treatment-plan data sent by the server (see App\Services\PlanPresenter).

export type Surface = 'M' | 'O' | 'D' | 'B' | 'L';

export type Condition =
    | 'missing'
    | 'caries'
    | 'filling'
    | 'inlay'
    | 'crown'
    | 'temp_crown'
    | 'root_canal'
    | 'post'
    | 'implant'
    | 'abutment'
    | 'radix'
    | 'worn'
    | 'fracture'
    | 'cyst'
    | 'mobile'
    | 'veneer'
    | 'pontic'
    | 'bone_graft'
    | 'sinus_lift'
    | 'denture'
    | 'hybrid';

export type Visual =
    | 'none'
    | 'extraction'
    | 'filling'
    | 'inlay'
    | 'root_canal'
    | 'post'
    | 'crown'
    | 'temp_crown'
    | 'bridge'
    | 'veneer'
    | 'implant'
    | 'abutment'
    | 'sinus_lift'
    | 'bone_graft'
    | 'cleaning'
    | 'whitening'
    | 'denture'
    | 'all_on_4'
    | 'all_on_6'
    | 'hybrid_bridge';

export type Unit = 'tooth' | 'arch' | 'area' | 'mouth';
export type WaitUnit = 'days' | 'weeks' | 'months';
export type PlanStatus = 'draft' | 'sent' | 'viewed' | 'accepted';
export type Translations = Record<string, string> & { [key: string]: any };

/** What the dentist recorded for one tooth in the diagnosis. */
export interface ToothRecord {
    conditions: Condition[];
    caries?: Surface[];
    filling?: Surface[];
    note?: string | null;
}

/** Diagnosis of the whole mouth, keyed by FDI tooth number. */
export type Chart = Record<string, ToothRecord>;

export interface PlanItem {
    id: string;
    procedure_id: number | null;
    name: Record<string, string>;
    label?: string;
    category: string | null;
    unit: Unit;
    visual: Visual;
    teeth: number[];
    surfaces: Surface[];
    quantity: number;
    unit_price: number;
    note: string | null;
    video_url?: string | null;
}

export interface PlanVisit {
    id: string;
    title: string | null;
    stay_days: number | null;
    wait_value: number | null;
    wait_unit: WaitUnit;
    notes: string | null;
    items: PlanItem[];
}

export interface PlanData {
    id: number;
    title: string | null;
    status: PlanStatus;
    language: string;
    plan_language: string;
    currency: string;
    is_preliminary: boolean;
    valid_until: string | null;
    xray_taken_at: string | null;
    xray_url: string | null;
    patient_note: string | null;
    discount_type: 'amount' | 'percent';
    discount_value: number;
    subtotal: number;
    discount: number;
    total: number;
    dentist_id: number | null;
    chart: Chart;
    created_at: string | null;
    updated_at: string | null;
    sent_at: string | null;
    view_count: number;
    last_viewed_at: string | null;
    accepted_at: string | null;
    accepted_name: string | null;
    visits: PlanVisit[];
}

export interface PlanPatient {
    id: number;
    name: string;
    full_name: string;
    first_name: string;
    phone: string | null;
    email: string | null;
    language: string;
}

export interface PlanClinic {
    name: string;
    logo_url: string | null;
    brand_color: string;
    phone: string | null;
    whatsapp: string | null;
    email: string | null;
    website: string | null;
    address: string;
    texts: {
        welcome: string;
        warranty: string;
        about: string | null;
        payment: string | null;
    };
}

export interface PlanDentist {
    name: string;
    license_number: string | null;
}

/** Props shared by the editor, the patient page and the print page. */
export interface PresentedPlan {
    plan: PlanData;
    patient: PlanPatient;
    clinic: PlanClinic;
    dentist: PlanDentist | null;
    t: Translations;
    languages: Record<string, string>;
}

export interface ProcedureOption {
    id: number;
    category: string;
    name: Record<string, string>;
    price: string | number;
    unit: Unit;
    visual: Visual;
    video_url: string | null;
}

export interface PlanRow {
    id: number;
    title: string | null;
    status: PlanStatus;
    currency: string;
    total: number;
    view_count: number;
    patient: { id: number; name: string } | null;
    created_at: string | null;
    updated_at: string | null;
    sent_at: string | null;
    last_viewed_at: string | null;
    accepted_at: string | null;
    share_url: string;
}

export interface Patient {
    id: number;
    salutation: string | null;
    first_name: string;
    last_name: string;
    full_name: string;
    email: string | null;
    phone: string | null;
    country: string | null;
    language: string;
    birth_date: string | null;
    notes: string | null;
    plans_count?: number;
    created_at: string;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
}

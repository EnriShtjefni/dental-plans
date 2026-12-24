import type { Translations, WaitUnit } from '@/types/plan';

const LOCALES: Record<string, string> = {
    en: 'en-GB',
    it: 'it-IT',
    de: 'de-DE',
    fr: 'fr-FR',
    sq: 'sq-AL',
};

export function localeFor(language: string): string {
    return LOCALES[language] ?? 'en-GB';
}

export function money(amount: number, currency: string, language = 'en'): string {
    const whole = Math.abs(amount % 1) < 0.005;

    try {
        return new Intl.NumberFormat(localeFor(language), {
            style: 'currency',
            currency,
            minimumFractionDigits: whole ? 0 : 2,
            maximumFractionDigits: whole ? 0 : 2,
        }).format(amount);
    } catch {
        return `${amount.toFixed(whole ? 0 : 2)} ${currency}`;
    }
}

/** Chrome has no Albanian dates: it would write the month in the browser's own language. */
const ALBANIAN_MONTHS = [
    'janar', 'shkurt', 'mars', 'prill', 'maj', 'qershor',
    'korrik', 'gusht', 'shtator', 'tetor', 'nëntor', 'dhjetor',
];

export function formatDate(value: string | null | undefined, language = 'en'): string {
    if (!value) return '';

    const date = new Date(value.length === 10 ? `${value}T12:00:00` : value);

    if (Number.isNaN(date.getTime())) return value;

    if (language === 'sq') {
        return `${date.getDate()} ${ALBANIAN_MONTHS[date.getMonth()]} ${date.getFullYear()}`;
    }

    return new Intl.DateTimeFormat(localeFor(language), {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(date);
}

export function relativeDate(value: string | null | undefined): string {
    if (!value) return '';

    const diff = (new Date(value).getTime() - Date.now()) / 1000;
    const rtf = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });
    const units: [Intl.RelativeTimeFormatUnit, number][] = [
        ['year', 31536000],
        ['month', 2592000],
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
    ];

    for (const [unit, seconds] of units) {
        if (Math.abs(diff) >= seconds) {
            return rtf.format(Math.round(diff / seconds), unit);
        }
    }

    return 'just now';
}

/** "6 months", "1 week", "5 giorni"… using the plan's translations. */
export function duration(value: number, unit: WaitUnit | 'days', t: Translations): string {
    const singular = unit.replace(/s$/, '');
    const word = value === 1 ? t.units?.[singular] : t.units?.[unit];

    return `${value} ${word ?? unit}`;
}

/** Replace ":name"-style placeholders in a translated string. */
export function trans(text: string | undefined, replace: Record<string, string | number> = {}): string {
    let result = text ?? '';

    for (const [key, value] of Object.entries(replace)) {
        result = result.replaceAll(`:${key}`, String(value));
    }

    return result;
}

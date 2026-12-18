<?php

namespace App\Support;

/**
 * Shared dental vocabulary: languages, currencies, tooth numbers and the codes
 * the frontend uses to draw the chart and the treatment animation.
 */
final class Dental
{
    /** Languages a treatment plan can be shown in. */
    public const array LANGUAGES = [
        'en' => 'English',
        'it' => 'Italiano',
        'de' => 'Deutsch',
        'fr' => 'Français',
        'sq' => 'Shqip',
    ];

    public const array CURRENCIES = [
        'EUR' => '€',
        'GBP' => '£',
        'USD' => '$',
        'CHF' => 'CHF',
        'ALL' => 'Lekë',
    ];

    /** Starting exchange rates: 1 EUR = x. Clinics can edit them. */
    public const array DEFAULT_RATES = [
        'GBP' => 0.87,
        'USD' => 1.16,
        'CHF' => 0.93,
        'ALL' => 97.0,
    ];

    /**
     * How the quantity of a price-list item is counted:
     * tooth = per tooth, arch = per jaw, area = once per treated area, mouth = once.
     */
    public const array UNITS = ['tooth', 'arch', 'area', 'mouth'];

    /** What a procedure does to the teeth (drives the chart and the animation). */
    public const array VISUALS = [
        'none', 'extraction', 'filling', 'inlay', 'root_canal', 'post', 'crown',
        'temp_crown', 'bridge', 'veneer', 'implant', 'abutment', 'sinus_lift',
        'bone_graft', 'cleaning', 'whitening', 'denture', 'all_on_4', 'all_on_6',
        'hybrid_bridge',
    ];

    public const array CATEGORIES = [
        'diagnostics', 'preventive', 'fillings', 'endodontics', 'surgery',
        'implants', 'prosthetics', 'dentures', 'cosmetic',
    ];

    /** Findings a dentist can record on a tooth. */
    public const array CONDITIONS = [
        'missing', 'caries', 'filling', 'inlay', 'crown', 'temp_crown', 'root_canal',
        'post', 'implant', 'abutment', 'radix', 'worn', 'fracture', 'cyst',
        'mobile', 'veneer', 'pontic', 'bone_graft', 'sinus_lift', 'denture', 'hybrid',
    ];

    public const array SURFACES = ['M', 'O', 'D', 'B', 'L'];

    public const array STATUSES = ['draft', 'sent', 'viewed', 'accepted'];

    /**
     * Every permanent tooth in FDI notation (11–48).
     *
     * @return list<int>
     */
    public static function teeth(): array
    {
        $teeth = [];

        foreach ([1, 2, 3, 4] as $quadrant) {
            foreach (range(1, 8) as $tooth) {
                $teeth[] = $quadrant * 10 + $tooth;
            }
        }

        return $teeth;
    }

    public static function currencySymbol(string $currency): string
    {
        return self::CURRENCIES[$currency] ?? $currency;
    }
}

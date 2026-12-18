<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\TreatmentItem;
use App\Models\TreatmentPlan;
use App\Models\TreatmentVisit;
use App\Support\Dental;

/**
 * Builds the plan data used by the clinic editor, the patient page and the PDF,
 * so all three always show the same thing.
 */
class PlanPresenter
{
    /**
     * @param  'clinic'|'share'  $context  Where the page is shown (decides the X-ray URL).
     * @return array<string, mixed>
     */
    public function present(TreatmentPlan $plan, ?string $language = null, string $context = 'clinic'): array
    {
        $plan->loadMissing(['clinic', 'patient', 'dentist', 'visits.items.procedure']);

        $language = self::language($language, $plan->language);
        $clinic = $plan->clinic;

        $subtotal = round((float) $plan->visits->flatMap->items->sum(
            fn (TreatmentItem $item): float => $item->lineTotal()
        ), 2);
        $discount = $plan->discountAmount($subtotal);

        return [
            'plan' => [
                'id' => $plan->id,
                'title' => $plan->title,
                'status' => $plan->status,
                'language' => $language,
                'plan_language' => $plan->language,
                'currency' => $plan->currency,
                'is_preliminary' => $plan->is_preliminary,
                'valid_until' => $plan->valid_until?->toDateString(),
                'xray_taken_at' => $plan->xray_taken_at?->toDateString(),
                'xray_url' => $this->xrayUrl($plan, $context),
                'patient_note' => $plan->patient_note,
                'discount_type' => $plan->discount_type,
                'discount_value' => (float) $plan->discount_value,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => round($subtotal - $discount, 2),
                'dentist_id' => $plan->dentist_id,
                'chart' => (object) ($plan->chart ?? []),
                'created_at' => $plan->created_at?->toIso8601String(),
                'updated_at' => $plan->updated_at?->toIso8601String(),
                'sent_at' => $plan->sent_at?->toIso8601String(),
                'view_count' => $plan->view_count,
                'last_viewed_at' => $plan->last_viewed_at?->toIso8601String(),
                'accepted_at' => $plan->accepted_at?->toIso8601String(),
                'accepted_name' => $plan->accepted_name,
                'visits' => $plan->visits->map(fn (TreatmentVisit $visit): array => [
                    'id' => $visit->id,
                    'title' => $visit->title,
                    'stay_days' => $visit->stay_days,
                    'wait_value' => $visit->wait_value,
                    'wait_unit' => $visit->wait_unit,
                    'notes' => $visit->notes,
                    'items' => $visit->items->map(fn (TreatmentItem $item): array => [
                        'id' => $item->id,
                        'procedure_id' => $item->procedure_id,
                        'name' => $item->name,
                        'label' => $item->localizedName($language),
                        'category' => $item->category,
                        'unit' => $item->unit,
                        'visual' => $item->visual,
                        'teeth' => $item->teeth ?? [],
                        'surfaces' => $item->surfaces ?? [],
                        'quantity' => $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                        'note' => $item->note,
                        // The clinic's own video for this treatment (set in the price list).
                        'video_url' => $item->procedure?->video_url,
                    ])->values(),
                ])->values(),
            ],
            'patient' => [
                'id' => $plan->patient->id,
                'name' => $plan->patient->displayName($language),
                'full_name' => $plan->patient->full_name,
                'first_name' => $plan->patient->first_name,
                'phone' => $plan->patient->phone,
                'email' => $plan->patient->email,
                'language' => $plan->patient->language,
            ],
            'clinic' => $this->clinic($clinic, $language),
            'dentist' => $plan->dentist ? [
                'name' => $plan->dentist->displayName(),
                'license_number' => $plan->dentist->license_number,
            ] : null,
            't' => trans('plan', [], $language),
            'languages' => Dental::LANGUAGES,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function clinic(Clinic $clinic, string $language): array
    {
        return [
            'name' => $clinic->name,
            'logo_url' => $clinic->logoUrl(),
            'brand_color' => $clinic->brand_color,
            'phone' => $clinic->phone,
            'whatsapp' => $clinic->whatsapp,
            'email' => $clinic->email,
            'website' => $clinic->website,
            'address' => collect([$clinic->address, $clinic->city, $clinic->country])->filter()->implode(', '),
            'texts' => [
                'welcome' => $clinic->text('welcome_text', $language) ?? trans('plan.default_welcome', [], $language),
                'warranty' => $clinic->text('warranty_text', $language) ?? trans('plan.default_warranty', [], $language),
                'about' => $clinic->text('about_text', $language) ?? $clinic->text('about_text', 'en'),
                'payment' => $clinic->text('payment_text', $language) ?? $clinic->text('payment_text', 'en'),
            ],
        ];
    }

    public static function language(?string $requested, string $fallback): string
    {
        return $requested !== null && array_key_exists($requested, Dental::LANGUAGES) ? $requested : $fallback;
    }

    private function xrayUrl(TreatmentPlan $plan, string $context): ?string
    {
        if (! $plan->xray_path) {
            return null;
        }

        // The version parameter makes browsers reload the image after it is replaced.
        $version = substr(md5($plan->xray_path), 0, 8);

        return $context === 'share'
            ? route('share.xray', ['token' => $plan->share_token, 'v' => $version])
            : route('plans.xray.show', ['plan' => $plan->id, 'v' => $version]);
    }
}

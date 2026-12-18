<?php

namespace App\Services;

use App\Models\TreatmentPlan;

/**
 * A treatment plan as shown in lists (dashboard, plans page, patient page).
 */
class PlanRow
{
    /**
     * @return array<string, mixed>
     */
    public static function make(TreatmentPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'title' => $plan->title,
            'status' => $plan->status,
            'currency' => $plan->currency,
            'total' => (float) $plan->total,
            'view_count' => $plan->view_count,
            'patient' => $plan->relationLoaded('patient') ? [
                'id' => $plan->patient->id,
                'name' => $plan->patient->full_name,
            ] : null,
            'created_at' => $plan->created_at?->toIso8601String(),
            'updated_at' => $plan->updated_at?->toIso8601String(),
            'sent_at' => $plan->sent_at?->toIso8601String(),
            'last_viewed_at' => $plan->last_viewed_at?->toIso8601String(),
            'accepted_at' => $plan->accepted_at?->toIso8601String(),
            'share_url' => $plan->shareUrl(),
        ];
    }
}

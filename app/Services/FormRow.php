<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\PatientForm;

/**
 * A signed form as shown in lists (forms page, patient page).
 */
class FormRow
{
    /** Everything a row needs, without the (large) form itself. */
    public const array COLUMNS = ['id', 'patient_id', 'type', 'language', 'signed_at'];

    /**
     * @return array<string, mixed>
     */
    public static function make(PatientForm $form, Clinic $clinic): array
    {
        $signedAt = $form->signed_at->copy()->setTimezone($clinic->timezone);

        return [
            'id' => $form->id,
            'type' => $form->type,
            'language' => $form->language,
            'signed_date' => $signedAt->toDateString(),
            'signed_time' => $signedAt->format('H:i'),
            'patient' => $form->relationLoaded('patient') ? [
                'id' => $form->patient->id,
                'name' => $form->patient->full_name,
            ] : null,
        ];
    }
}

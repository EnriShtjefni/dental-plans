<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A form the patient filled in and signed on the clinic's tablet (see
 * App\Support\FormTemplate). Signed forms are never edited: when something
 * changes, the patient fills in a new one.
 *
 * @property int $id
 * @property int $clinic_id
 * @property int $patient_id
 * @property int|null $created_by
 * @property string $type
 * @property string $language
 * @property array<string, mixed> $document
 * @property array<string, string|bool|null> $answers
 * @property Carbon $signed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Clinic $clinic
 * @property-read Patient $patient
 */
#[Fillable(['patient_id', 'created_by', 'type', 'language', 'document', 'answers', 'signed_at'])]
class PatientForm extends Model
{
    protected function casts(): array
    {
        return [
            'document' => 'array',
            'answers' => 'array',
            'signed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Clinic, $this> */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}

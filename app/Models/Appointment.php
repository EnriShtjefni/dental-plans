<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int|null $patient_id
 * @property int|null $created_by
 * @property string $name
 * @property string $phone
 * @property string $language
 * @property CarbonInterface $starts_at
 * @property int $duration_minutes
 * @property string|null $reason
 * @property string|null $notes
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Clinic $clinic
 */
#[Fillable([
    'patient_id', 'created_by', 'name', 'phone', 'language', 'starts_at',
    'duration_minutes', 'reason', 'notes', 'status',
])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    public const array STATUSES = ['scheduled', 'cancelled', 'done'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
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

    /** @return HasMany<AppointmentReminder, $this> */
    public function reminders(): HasMany
    {
        return $this->hasMany(AppointmentReminder::class)->orderBy('send_at');
    }

    /** Start time in the clinic's time zone. */
    public function localStart(): CarbonInterface
    {
        return $this->starts_at->copy()->setTimezone($this->clinic->timezone);
    }
}

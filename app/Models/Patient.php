<?php

namespace App\Models;

use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $clinic_id
 * @property string|null $salutation
 * @property string $first_name
 * @property string $last_name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $country
 * @property string $language
 * @property Carbon|null $birth_date
 * @property string|null $notes
 * @property-read string $full_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'salutation', 'first_name', 'last_name', 'email', 'phone', 'country',
    'language', 'birth_date', 'notes',
])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    public const array SALUTATIONS = ['mr', 'mrs', 'ms', 'dr'];

    protected $appends = ['full_name'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
        ];
    }

    /** @return BelongsTo<Clinic, $this> */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /** @return HasMany<TreatmentPlan, $this> */
    public function plans(): HasMany
    {
        return $this->hasMany(TreatmentPlan::class);
    }

    /** @return HasMany<PatientForm, $this> */
    public function forms(): HasMany
    {
        return $this->hasMany(PatientForm::class);
    }

    /** @return Attribute<string, never> */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_name.' '.$this->last_name));
    }

    /**
     * Name with a translated salutation, e.g. "Mr. Jeremy Hastings" or "Sig. Mario Rossi".
     */
    public function displayName(string $language): string
    {
        if (! $this->salutation) {
            return $this->full_name;
        }

        $salutation = trans("plan.salutations.{$this->salutation}", [], $language);

        return trim($salutation.' '.$this->full_name);
    }
}

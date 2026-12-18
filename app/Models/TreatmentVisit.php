<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One trip to the clinic. Items are grouped by visit.
 *
 * @property string $id
 * @property int $treatment_plan_id
 * @property int $position
 * @property string|null $title
 * @property int|null $stay_days
 * @property int|null $wait_value
 * @property string $wait_unit
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['id', 'position', 'title', 'stay_days', 'wait_value', 'wait_unit', 'notes'])]
class TreatmentVisit extends Model
{
    use HasUuids;

    public const array WAIT_UNITS = ['days', 'weeks', 'months'];

    /** @return BelongsTo<TreatmentPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(TreatmentPlan::class, 'treatment_plan_id');
    }

    /** @return HasMany<TreatmentItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(TreatmentItem::class)->orderBy('position');
    }
}

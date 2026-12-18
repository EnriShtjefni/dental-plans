<?php

namespace App\Models;

use App\Services\PlanPdf;
use Database\Factories\TreatmentPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $clinic_id
 * @property int $patient_id
 * @property int|null $created_by
 * @property int|null $dentist_id
 * @property string|null $title
 * @property string $status
 * @property string $language
 * @property string $currency
 * @property string|null $xray_path
 * @property Carbon|null $xray_taken_at
 * @property array<int|string, array<string, mixed>>|null $chart
 * @property string|null $patient_note
 * @property string $discount_type
 * @property string $discount_value
 * @property string $subtotal
 * @property string $total
 * @property bool $is_preliminary
 * @property Carbon|null $valid_until
 * @property string $share_token
 * @property Carbon|null $sent_at
 * @property Carbon|null $first_viewed_at
 * @property Carbon|null $last_viewed_at
 * @property int $view_count
 * @property Carbon|null $accepted_at
 * @property string|null $accepted_name
 * @property string|null $accepted_ip
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'patient_id', 'created_by', 'dentist_id', 'title', 'status', 'language', 'currency',
    'xray_taken_at', 'chart', 'patient_note', 'discount_type', 'discount_value',
    'is_preliminary', 'valid_until',
])]
class TreatmentPlan extends Model
{
    /** @use HasFactory<TreatmentPlanFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'chart' => 'array',
            'xray_taken_at' => 'date:Y-m-d',
            'valid_until' => 'date:Y-m-d',
            'discount_value' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'is_preliminary' => 'boolean',
            'sent_at' => 'datetime',
            'first_viewed_at' => 'datetime',
            'last_viewed_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TreatmentPlan $plan): void {
            $plan->share_token ??= Str::random(40);
        });

        static::deleting(function (TreatmentPlan $plan): void {
            if ($plan->xray_path) {
                Storage::disk('local')->delete($plan->xray_path);
            }

            app(PlanPdf::class)->forget($plan);
        });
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

    /** @return BelongsTo<User, $this> */
    public function dentist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dentist_id');
    }

    /** @return HasMany<TreatmentVisit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(TreatmentVisit::class)->orderBy('position');
    }

    /** @return HasMany<TreatmentItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(TreatmentItem::class);
    }

    public function discountAmount(float $subtotal): float
    {
        $value = (float) $this->discount_value;

        $discount = $this->discount_type === 'percent'
            ? $subtotal * min($value, 100) / 100
            : $value;

        return round(min(max($discount, 0), $subtotal), 2);
    }

    /**
     * Recalculate and store the subtotal and total from the plan items.
     */
    public function recalculateTotals(): void
    {
        $subtotal = round((float) $this->items()->get()->sum(fn (TreatmentItem $item): float => $item->lineTotal()), 2);

        $this->forceFill([
            'subtotal' => $subtotal,
            'total' => round($subtotal - $this->discountAmount($subtotal), 2),
        ])->save();
    }

    public function shareUrl(): string
    {
        return route('share.show', $this->share_token);
    }

    public function isAccepted(): bool
    {
        return $this->accepted_at !== null;
    }

    /**
     * Record that the patient opened the plan. Does not touch updated_at,
     * which is used to know when the PDF must be regenerated.
     */
    public function recordView(): void
    {
        $now = now();

        static::withoutTimestamps(fn () => $this->forceFill([
            'first_viewed_at' => $this->first_viewed_at ?? $now,
            'last_viewed_at' => $now,
            'view_count' => $this->view_count + 1,
            'status' => in_array($this->status, ['draft', 'sent'], true) ? 'viewed' : $this->status,
        ])->saveQuietly());
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One line of a treatment plan, e.g. "Zirconia crown (11, 21) 2 × €230".
 *
 * @property string $id
 * @property int $treatment_plan_id
 * @property string $treatment_visit_id
 * @property int|null $procedure_id
 * @property int $position
 * @property array<string, string> $name
 * @property string|null $category
 * @property string $unit
 * @property string $visual
 * @property list<int>|null $teeth
 * @property list<string>|null $surfaces
 * @property int $quantity
 * @property string $unit_price
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'id', 'treatment_visit_id', 'procedure_id', 'position', 'name', 'category', 'unit',
    'visual', 'teeth', 'surfaces', 'quantity', 'unit_price', 'note',
])]
class TreatmentItem extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'teeth' => 'array',
            'surfaces' => 'array',
            'unit_price' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<TreatmentVisit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(TreatmentVisit::class, 'treatment_visit_id');
    }

    /** @return BelongsTo<Procedure, $this> */
    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }

    public function lineTotal(): float
    {
        return round($this->quantity * (float) $this->unit_price, 2);
    }

    public function localizedName(string $language): string
    {
        return $this->name[$language] ?? $this->name['en'] ?? (string) collect($this->name)->first();
    }
}

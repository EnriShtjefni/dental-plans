<?php

namespace App\Models;

use Database\Factories\ProcedureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A line of the clinic's price list.
 *
 * @property int $id
 * @property int $clinic_id
 * @property string $category
 * @property string|null $code
 * @property array<string, string> $name
 * @property string $price
 * @property string $unit
 * @property string $visual
 * @property string|null $video_url
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'category', 'code', 'name', 'price', 'unit', 'visual', 'video_url',
    'is_active', 'sort_order',
])]
class Procedure extends Model
{
    /** @use HasFactory<ProcedureFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Clinic, $this> */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function localizedName(string $language): string
    {
        return $this->name[$language] ?? $this->name['en'] ?? (string) collect($this->name)->first();
    }
}

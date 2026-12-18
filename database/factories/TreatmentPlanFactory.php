<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\TreatmentPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TreatmentPlan>
 */
class TreatmentPlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'clinic_id' => fn (array $attributes) => Patient::query()->whereKey($attributes['patient_id'])->value('clinic_id'),
            'language' => 'en',
            'currency' => 'EUR',
            'chart' => ['16' => ['conditions' => ['missing']]],
            'is_preliminary' => true,
            'valid_until' => now()->addMonth(),
        ];
    }

    /**
     * One visit with one implant on tooth 16.
     */
    public function withVisit(): static
    {
        return $this->afterCreating(function (TreatmentPlan $plan): void {
            $visit = $plan->visits()->create(['position' => 0, 'stay_days' => 5, 'wait_value' => 3, 'wait_unit' => 'months']);

            $plan->items()->create([
                'treatment_visit_id' => $visit->id,
                'position' => 0,
                'name' => ['en' => 'Dental implant', 'it' => 'Impianto dentale'],
                'category' => 'implants',
                'unit' => 'tooth',
                'visual' => 'implant',
                'teeth' => [16],
                'surfaces' => [],
                'quantity' => 1,
                'unit_price' => 450,
            ]);

            $plan->recalculateTotals();
        });
    }
}

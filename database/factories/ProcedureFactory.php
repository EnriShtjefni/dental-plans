<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\Procedure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Procedure>
 */
class ProcedureFactory extends Factory
{
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'category' => 'prosthetics',
            'name' => ['en' => 'Zirconia crown', 'it' => 'Corona in zirconia'],
            'price' => 230,
            'unit' => 'tooth',
            'visual' => 'crown',
            'is_active' => true,
        ];
    }
}

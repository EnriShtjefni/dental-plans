<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'name' => fake()->name(),
            'phone' => '+355 69 123 4567',
            'language' => 'en',
            'starts_at' => now()->addDays(3)->setTime(10, 0),
            'duration_minutes' => 30,
            'status' => 'scheduled',
        ];
    }
}

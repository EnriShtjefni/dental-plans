<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Support\Dental;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Clinic>
 */
class ClinicFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company().' Dental',
            'brand_color' => '#0f766e',
            'phone' => '+355 4 123 4567',
            'whatsapp' => '+355 69 123 4567',
            'email' => fake()->companyEmail(),
            'city' => 'Tirana',
            'country' => 'Albania',
            'currency' => 'EUR',
            'exchange_rates' => Dental::DEFAULT_RATES,
            'default_language' => 'en',
        ];
    }
}

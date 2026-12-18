<?php

namespace Database\Seeders;

use App\Actions\CreateClinic;
use App\Models\Clinic;
use App\Models\Procedure;
use App\Models\TreatmentPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo data: one clinic (log in with demo@example.com / password), two
 * patients with complete treatment plans and a few appointments.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Arben Hoxha',
            'title' => 'Dr.',
            'license_number' => 'AL-12345',
            'email' => 'demo@example.com',
        ]);

        $clinic = app(CreateClinic::class)->handle($user, 'Demo Dental Clinic Tirana');
        $clinic->update([
            'phone' => '+355 4 222 3333',
            'whatsapp' => '+355 69 123 4567',
            'website' => 'https://example.com',
            'address' => 'Rruga e Kavajës 10',
            'city' => 'Tirana',
            'about_text' => [
                'en' => 'A modern clinic in the centre of Tirana. Our team of 6 dentists has treated patients from all over Europe for more than 10 years.',
                'it' => 'Una clinica moderna nel centro di Tirana. Il nostro team di 6 dentisti cura pazienti da tutta Europa da oltre 10 anni.',
            ],
            'payment_text' => [
                'en' => 'A deposit of €200 books your first visit. The rest is paid at the clinic by card, cash or bank transfer.',
                'it' => 'Un acconto di 200 € prenota la prima visita. Il resto si paga in clinica con carta, contanti o bonifico.',
            ],
        ]);

        $this->fullMouthPlan($clinic, $user);
        $this->simplePlan($clinic, $user);

        $this->call(DemoAppointmentsSeeder::class);
    }

    /**
     * Sinus lifts → implants → bridges and crowns, over three visits.
     */
    private function fullMouthPlan(Clinic $clinic, User $user): void
    {
        $patient = $clinic->patients()->create([
            'salutation' => 'mr',
            'first_name' => 'Jeremy',
            'last_name' => 'Hastings',
            'email' => 'jeremy@example.com',
            'phone' => '+44 7700 900123',
            'country' => 'United Kingdom',
            'language' => 'en',
        ]);

        $missing = ['conditions' => ['missing']];
        $worn = ['conditions' => ['worn']];

        $plan = $clinic->plans()->create([
            'patient_id' => $patient->id,
            'created_by' => $user->id,
            'dentist_id' => $user->id,
            'language' => 'en',
            'currency' => 'EUR',
            'discount_type' => 'percent',
            'discount_value' => 5,
            'valid_until' => now()->addMonth(),
            'patient_note' => 'Thank you for the call. As discussed, we start with the sinus lifts so that the implants in the upper jaw have enough bone.',
            'chart' => [
                11 => $worn, 12 => ['conditions' => ['crown']], 13 => ['conditions' => ['root_canal']],
                14 => $missing, 15 => $missing, 16 => $missing, 17 => $missing, 18 => $missing,
                21 => $worn, 22 => $worn, 24 => $missing, 25 => $missing, 26 => $missing, 27 => $missing, 28 => $missing,
                31 => $worn, 32 => ['conditions' => ['worn', 'caries'], 'caries' => ['D']],
                33 => ['conditions' => ['worn', 'caries'], 'caries' => ['M']],
                35 => ['conditions' => ['root_canal', 'radix']], 36 => $missing, 37 => ['conditions' => ['crown']], 38 => $missing,
                41 => $worn, 42 => $worn, 43 => $worn,
                44 => ['conditions' => ['caries'], 'caries' => ['M', 'O', 'D']],
                45 => ['conditions' => ['caries', 'cyst'], 'caries' => ['D']],
                46 => ['conditions' => ['filling'], 'filling' => ['M', 'O', 'D']],
                47 => ['conditions' => ['filling'], 'filling' => ['M', 'O', 'D']],
                48 => $missing,
            ],
        ]);

        $this->addVisit($plan, $clinic, 0, ['stay_days' => 3, 'wait_value' => 6, 'wait_unit' => 'months', 'title' => 'Sinus lifts'], [
            ['sinus_lift', [14, 15, 16, 17]],
            ['sinus_lift', [24, 25, 26, 27]],
            ['extraction', [35]],
        ]);

        $this->addVisit($plan, $clinic, 1, ['stay_days' => 4, 'wait_value' => 3, 'wait_unit' => 'months', 'title' => 'Implants'], [
            ['implant_premium', [14, 15, 17, 24, 25, 27]],
            ['implant_premium', [35, 36]],
        ]);

        $this->addVisit($plan, $clinic, 2, ['stay_days' => 7, 'title' => 'Final bridges and crowns'], [
            ['root_canal_1', [44, 45]],
            ['root_canal_3', [37, 46, 47]],
            ['post', [37, 46, 47]],
            ['abutment', [14, 15, 17, 24, 25, 27, 35, 36]],
            ['bridge_zirconia', [14, 15, 16, 17]],
            ['bridge_zirconia', [24, 25, 26, 27]],
            ['bridge_zirconia', [35, 36]],
            ['crown_zirconia', [11, 12, 13, 21, 22, 23]],
            ['crown_zirconia', [31, 32, 33, 34, 37, 41, 42, 43, 44, 45, 46, 47]],
        ]);

        $plan->recalculateTotals();
    }

    /**
     * A short plan in Italian: one implant, a filling and whitening.
     */
    private function simplePlan(Clinic $clinic, User $user): void
    {
        $patient = $clinic->patients()->create([
            'salutation' => 'mr',
            'first_name' => 'Marco',
            'last_name' => 'Rossi',
            'email' => 'marco@example.com',
            'phone' => '+39 333 123 4567',
            'country' => 'Italy',
            'language' => 'it',
        ]);

        $plan = $clinic->plans()->create([
            'patient_id' => $patient->id,
            'created_by' => $user->id,
            'dentist_id' => $user->id,
            'language' => 'it',
            'currency' => 'EUR',
            'valid_until' => now()->addMonth(),
            'chart' => [
                26 => ['conditions' => ['caries'], 'caries' => ['O', 'M']],
                36 => ['conditions' => ['radix']],
                46 => ['conditions' => ['missing']],
            ],
        ]);

        $this->addVisit($plan, $clinic, 0, ['stay_days' => 4, 'wait_value' => 3, 'wait_unit' => 'months'], [
            ['consultation', []],
            ['surgical_extraction', [36]],
            ['implant_standard', [36, 46]],
            ['filling_large', [26]],
            ['whitening', []],
        ]);

        $this->addVisit($plan, $clinic, 1, ['stay_days' => 5], [
            ['crown_on_implant', [36, 46]],
        ]);

        $plan->recalculateTotals();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array{0: string, 1: list<int>}>  $items  [procedure code, teeth]
     */
    private function addVisit(TreatmentPlan $plan, Clinic $clinic, int $position, array $attributes, array $items): void
    {
        $visit = $plan->visits()->create([...$attributes, 'position' => $position]);

        foreach ($items as $index => [$code, $teeth]) {
            /** @var Procedure $procedure */
            $procedure = $clinic->procedures()->where('code', $code)->firstOrFail();

            $quantity = match ($procedure->unit) {
                'tooth' => max(1, count($teeth)),
                default => 1,
            };

            $plan->items()->create([
                'id' => (string) Str::uuid(),
                'treatment_visit_id' => $visit->id,
                'procedure_id' => $procedure->id,
                'position' => $index,
                'name' => $procedure->name,
                'category' => $procedure->category,
                'unit' => $procedure->unit,
                'visual' => $procedure->visual,
                'teeth' => $teeth,
                'surfaces' => [],
                'quantity' => $quantity,
                'unit_price' => $procedure->price,
            ]);
        }
    }
}

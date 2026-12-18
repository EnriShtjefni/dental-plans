<?php

namespace Tests\Feature;

use App\Actions\CreateClinic;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientTest extends TestCase
{
    use RefreshDatabase;

    private function dentist(): User
    {
        $user = User::factory()->create();
        app(CreateClinic::class)->handle($user, 'Test clinic');

        return $user->fresh();
    }

    public function test_a_dentist_can_add_and_update_a_patient(): void
    {
        $user = $this->dentist();

        $response = $this->actingAs($user)->post(route('patients.store'), [
            'salutation' => 'mr',
            'first_name' => 'Marco',
            'last_name' => 'Rossi',
            'language' => 'it',
            'phone' => '+39 333 123 4567',
        ]);

        $patient = Patient::firstOrFail();
        $response->assertRedirect(route('patients.show', $patient));
        $this->assertSame($user->clinic_id, $patient->clinic_id);

        $this->actingAs($user)
            ->put(route('patients.update', $patient), [
                'first_name' => 'Marco',
                'last_name' => 'Bianchi',
                'language' => 'it',
            ])
            ->assertRedirect();

        $this->assertSame('Bianchi', $patient->fresh()->last_name);
    }

    public function test_patients_are_listed_and_searchable(): void
    {
        $user = $this->dentist();
        Patient::factory()->create(['clinic_id' => $user->clinic_id, 'last_name' => 'Hastings']);
        Patient::factory()->create(['clinic_id' => $user->clinic_id, 'last_name' => 'Rossi']);

        $this->actingAs($user)
            ->get(route('patients.index', ['search' => 'Hast']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('patients/Index')
                ->has('patients.data', 1)
                ->where('patients.data.0.last_name', 'Hastings'));
    }

    public function test_a_dentist_cannot_see_patients_of_another_clinic(): void
    {
        $patient = Patient::factory()->create();

        $this->actingAs($this->dentist())
            ->get(route('patients.show', $patient))
            ->assertForbidden();
    }

    public function test_deleting_a_patient_deletes_their_plans(): void
    {
        $user = $this->dentist();
        $patient = Patient::factory()->create(['clinic_id' => $user->clinic_id]);
        $this->actingAs($user)->post(route('plans.store', $patient));

        $this->actingAs($user)->delete(route('patients.destroy', $patient))->assertRedirect(route('patients.index'));

        $this->assertDatabaseCount('patients', 0);
        $this->assertDatabaseCount('treatment_plans', 0);
    }
}

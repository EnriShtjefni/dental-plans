<?php

namespace Tests\Feature;

use App\Actions\CreateClinic;
use App\Models\Procedure;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClinicSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function dentist(): User
    {
        $user = User::factory()->create();
        app(CreateClinic::class)->handle($user, 'Test clinic');

        return $user->fresh();
    }

    public function test_clinic_settings_and_texts_can_be_saved(): void
    {
        Storage::fake('public');
        $user = $this->dentist();

        $this->actingAs($user)
            ->post(route('clinic.update'), [
                'name' => 'Smile Tirana',
                'brand_color' => '#123456',
                'whatsapp' => '+355 69 000 0000',
                'currency' => 'EUR',
                'default_language' => 'it',
                'timezone' => 'Europe/Tirane',
                'phone_prefix' => '+355',
                'reminders_enabled' => '1',
                'reminder_hours' => [24, 2],
                'exchange_rates' => ['GBP' => '0.85', 'USD' => '1.1', 'EUR' => '5'],
                'warranty_text' => ['en' => '10 years on implants', 'it' => '10 anni sugli impianti', 'xx' => 'ignored'],
                'logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertRedirect(route('clinic.edit'));

        $clinic = $user->clinic->fresh();
        $this->assertSame('Smile Tirana', $clinic->name);
        $this->assertSame(['GBP' => 0.85, 'USD' => 1.1], $clinic->exchange_rates);
        $this->assertSame(['en' => '10 years on implants', 'it' => '10 anni sugli impianti'], $clinic->warranty_text);
        Storage::disk('public')->assertExists($clinic->logo_path);
    }

    public function test_prices_can_be_changed_in_the_price_list(): void
    {
        $user = $this->dentist();
        $procedure = $user->clinic->procedures()->where('code', 'crown_zirconia')->firstOrFail();

        $this->actingAs($user)
            ->patch(route('procedures.update', $procedure), ['price' => 250])
            ->assertRedirect();

        $this->assertSame('250.00', $procedure->fresh()->price);
    }

    public function test_a_new_treatment_can_be_added_to_the_price_list(): void
    {
        $user = $this->dentist();

        $this->actingAs($user)
            ->post(route('procedures.store'), [
                'category' => 'cosmetic',
                'name' => ['en' => 'Gum contouring', 'it' => '', 'sq' => 'Konturim i mishit'],
                'price' => 90,
                'unit' => 'tooth',
                'visual' => 'none',
            ])
            ->assertRedirect();

        $procedure = Procedure::where('name->en', 'Gum contouring')->firstOrFail();
        $this->assertSame(['en' => 'Gum contouring', 'sq' => 'Konturim i mishit'], $procedure->name);
    }

    public function test_a_dentist_cannot_change_another_clinics_prices(): void
    {
        $procedure = Procedure::factory()->create();

        $this->actingAs($this->dentist())
            ->patch(route('procedures.update', $procedure), ['price' => 1])
            ->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DefaultPriceList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_registering_creates_a_clinic_with_the_default_price_list(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Arben Hoxha',
            'clinic_name' => 'Smile Tirana',
            'email' => 'arben@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect();

        $user = User::where('email', 'arben@example.com')->firstOrFail();

        $this->assertSame('Smile Tirana', $user->clinic->name);
        $this->assertSame(count(DefaultPriceList::items()), $user->clinic->procedures()->count());
    }

    public function test_users_without_a_clinic_get_one_automatically(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertNotNull($user->fresh()->clinic_id);
    }
}

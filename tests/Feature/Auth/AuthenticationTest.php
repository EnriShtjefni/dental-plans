<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get(route('login'));

        $response->assertOk();
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_with_two_factor_enabled_are_redirected_to_two_factor_challenge()
    {
        $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $user = User::factory()->withTwoFactor()->create();

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('two-factor.login'));
        $response->assertSessionHas('login.id', $user->id);
        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_pages_can_not_be_shown_again_after_logging_out()
    {
        $this->withHeader('Sec-Fetch-Site', 'same-origin')->actingAs(User::factory()->create());

        // While signed in, the browser may only keep pages encrypted.
        $page = $this->get(route('profile.edit'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertTrue($page->inertiaPage()['encryptHistory']);
        $this->assertArrayNotHasKey('clearHistory', $page->inertiaPage());

        // The login page throws away the key.
        $this->post(route('logout'));
        $page = $this->get(route('login'))->assertOk();
        $this->assertTrue($page->inertiaPage()['clearHistory']);
        $this->assertArrayNotHasKey('encryptHistory', $page->inertiaPage());
    }

    public function test_pages_still_open_where_the_browser_can_not_encrypt()
    {
        // Without https the browser does not send the Sec-Fetch-Site header.
        $page = $this->actingAs(User::factory()->create())->get(route('profile.edit'))->assertOk();

        $this->assertArrayNotHasKey('encryptHistory', $page->inertiaPage());
    }

    public function test_users_are_rate_limited()
    {
        $user = User::factory()->create();

        RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertTooManyRequests();
    }
}

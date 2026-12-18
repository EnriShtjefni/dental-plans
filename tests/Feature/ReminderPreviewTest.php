<?php

namespace Tests\Feature;

use App\Actions\CreateClinic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReminderPreviewTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-10 09:00', 'Europe/Tirane'));
        $this->user = User::factory()->create();
        $clinic = app(CreateClinic::class)->handle($this->user, 'Smile Tirana');
        $clinic->update(['phone' => '+355 4 222 3333']);
        $this->user->refresh();
    }

    public function test_the_preview_shows_the_exact_sms_with_sender_and_send_times(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('reminders.preview'), [
                'language' => 'sq',
                'name' => 'Elira Hoxha',
                'date' => '2026-11-17',
                'time' => '13:00',
            ])
            ->assertOk()
            ->assertJson([
                'sender' => 'SmileTirana',
                'sms' => 1,
                'unicode' => false,
                'send_times' => ['Mon 16 Nov, 13:00', 'Tue 17 Nov, 11:00'],
            ])
            ->assertJsonPath('message', fn (string $message): bool => str_starts_with($message, 'Pershendetje Elira Hoxha')
                && str_contains($message, 'Per cdo gje: +355 4 222 3333'));
    }

    public function test_the_preview_uses_unsaved_settings_from_the_form(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('reminders.preview'), [
                'language' => 'en',
                'template' => 'Hi :name, see you :date at :time! :clinic',
                'sender_name' => 'DentaPlus',
                'clinic_name' => 'Denta Plus Durres',
                'phone' => '',
            ])
            ->assertOk()
            ->assertJsonPath('sender', 'DentaPlus')
            ->assertJsonPath('message', 'Hi Marco Rossi, see you Wednesday, 11 November at 10:00! Denta Plus Durres')
            ->assertJsonPath('send_times', []);

        // Nothing was saved.
        $this->assertNull($this->user->clinic->fresh()->sms_sender_name);
    }

    public function test_a_long_message_counts_as_several_sms(): void
    {
        $this->actingAs($this->user)
            ->postJson(route('reminders.preview'), ['language' => 'en', 'template' => str_repeat('a', 161)])
            ->assertJsonPath('characters', 161)
            ->assertJsonPath('sms', 2);
    }

    public function test_a_test_sms_is_sent_with_the_saved_settings(): void
    {
        config(['services.reminders.driver' => 'twilio', 'services.reminders.twilio' => ['sid' => 'AC1', 'token' => 't']]);
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM1'], 201)]);

        $this->actingAs($this->user)
            ->post(route('reminders.test'), ['phone' => '069 123 4567', 'language' => 'en'])
            ->assertRedirect();

        Http::assertSent(fn (Request $request): bool => $request['To'] === '+355691234567'
            && $request['From'] === 'SmileTirana'
            && str_contains($request['Body'], 'Smile Tirana'));
    }

    public function test_in_test_mode_nothing_is_sent(): void
    {
        Http::fake();

        $this->actingAs($this->user)
            ->post(route('reminders.test'), ['phone' => '069 123 4567', 'language' => 'en'])
            ->assertRedirect();

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'twilio'));
    }
}

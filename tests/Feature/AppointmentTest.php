<?php

namespace Tests\Feature;

use App\Actions\CreateClinic;
use App\Models\Appointment;
use App\Models\AppointmentReminder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Monday 10 November 2026, 09:00 in Tirana (08:00 UTC).
        $this->travelTo(Carbon::parse('2026-11-10 09:00', 'Europe/Tirane'));

        $this->user = User::factory()->create();
        $clinic = app(CreateClinic::class)->handle($this->user, 'Smile Tirana');
        $clinic->update(['phone' => '+355 4 222 3333']);
        $this->user->refresh();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function book(array $overrides = []): Appointment
    {
        $this->actingAs($this->user)->post(route('appointments.store'), [
            'name' => 'Marco Rossi',
            'phone' => '+39 333 123 4567',
            'language' => 'it',
            'date' => '2026-11-17',
            'time' => '13:00',
            'duration_minutes' => 30,
            ...$overrides,
        ])->assertRedirect();

        return Appointment::latest('id')->firstOrFail();
    }

    /**
     * @return list<string> reminder times in clinic time
     */
    private function reminderTimes(Appointment $appointment): array
    {
        return $appointment->reminders()->get()
            ->map(fn (AppointmentReminder $r): string => $r->send_at->copy()->setTimezone('Europe/Tirane')->format('Y-m-d H:i'))
            ->all();
    }

    public function test_booking_creates_reminders_the_day_before_and_two_hours_before(): void
    {
        $appointment = $this->book();

        $this->assertSame('2026-11-17 12:00:00', $appointment->starts_at->format('Y-m-d H:i:s')); // UTC
        $this->assertSame(['2026-11-16 13:00', '2026-11-17 11:00'], $this->reminderTimes($appointment));
    }

    public function test_no_reminders_are_sent_at_night(): void
    {
        // 08:30 appointment: "2 hours before" would be 06:30 → moved to 19:00 the evening
        // before. That day already has the 24 h reminder (08:30), so only 19:00 is kept.
        $appointment = $this->book(['time' => '08:30']);

        $this->assertSame(['2026-11-16 19:00'], $this->reminderTimes($appointment));

        // 22:00 appointment: the 24 h reminder would be 22:00 → moved to 19:00.
        $late = $this->book(['time' => '22:00']);
        $this->assertSame(['2026-11-16 19:00', '2026-11-17 20:00'], $this->reminderTimes($late));
    }

    public function test_reminders_in_the_past_are_not_created(): void
    {
        // Booked for this afternoon: only the 2 h reminder is still possible.
        $appointment = $this->book(['date' => '2026-11-10', 'time' => '15:00']);

        $this->assertSame(['2026-11-10 13:00'], $this->reminderTimes($appointment));
    }

    public function test_moving_or_cancelling_an_appointment_updates_its_reminders(): void
    {
        $appointment = $this->book();

        $this->actingAs($this->user)->put(route('appointments.update', $appointment), [
            'name' => 'Marco Rossi',
            'phone' => '+39 333 123 4567',
            'language' => 'it',
            'date' => '2026-11-20',
            'time' => '10:00',
            'duration_minutes' => 30,
        ])->assertRedirect();

        $this->assertSame(['2026-11-19 10:00', '2026-11-20 08:00'], $this->reminderTimes($appointment));

        $this->actingAs($this->user)->put(route('appointments.update', $appointment), [
            'name' => 'Marco Rossi',
            'phone' => '+39 333 123 4567',
            'language' => 'it',
            'date' => '2026-11-20',
            'time' => '10:00',
            'duration_minutes' => 30,
            'status' => 'cancelled',
        ])->assertRedirect();

        $this->assertSame([], $this->reminderTimes($appointment));
    }

    public function test_the_scheduler_sends_due_reminders_in_the_patients_language(): void
    {
        $appointment = $this->book();

        $this->travelTo(Carbon::parse('2026-11-16 13:00:30', 'Europe/Tirane'));
        $this->artisan('reminders:send')->assertSuccessful();

        $sent = $appointment->reminders()->where('status', 'sent')->get();
        $this->assertCount(1, $sent);
        $this->assertSame('test', $sent[0]->channel);
        $this->assertSame('+393331234567', $sent[0]->to);
        $this->assertStringContainsString('Gentile Marco Rossi', $sent[0]->message);
        $this->assertStringContainsString('martedì, 17 novembre', $sent[0]->message);
        $this->assertStringContainsString('13:00', $sent[0]->message);
        $this->assertStringContainsString('+355 4 222 3333', $sent[0]->message);

        // Running again does not send it twice, and the 2 h reminder is still waiting.
        $this->artisan('reminders:send')->assertSuccessful();
        $this->assertSame(1, $appointment->reminders()->where('status', 'sent')->count());
        $this->assertSame(1, $appointment->reminders()->where('status', 'pending')->count());
    }

    public function test_the_clinic_can_write_its_own_reminder_text(): void
    {
        $this->user->clinic->update(['reminder_text' => ['it' => 'Ciao :name, a :date alle :time da :clinic!']]);
        $appointment = $this->book();

        $this->travelTo(Carbon::parse('2026-11-17 11:00', 'Europe/Tirane'));
        $this->artisan('reminders:send');

        $this->assertSame(
            'Ciao Marco Rossi, a martedì, 17 novembre alle 13:00 da Smile Tirana!',
            $appointment->reminders()->where('status', 'sent')->value('message'),
        );
    }

    public function test_reminders_can_be_sent_by_sms_through_twilio(): void
    {
        config(['services.reminders.driver' => 'twilio', 'services.reminders.twilio' => ['sid' => 'AC123', 'token' => 'secret', 'from' => 'SmileTirana']]);
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM999'], 201)]);

        $appointment = $this->book();
        $this->travelTo(Carbon::parse('2026-11-16 13:00', 'Europe/Tirane'));
        $this->artisan('reminders:send');

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/Accounts/AC123/Messages.json')
            && $request['To'] === '+393331234567'
            && $request['From'] === 'SmileTirana');

        $reminder = $appointment->reminders()->where('status', 'sent')->firstOrFail();
        $this->assertSame('sms', $reminder->channel);
        $this->assertSame('SM999', $reminder->provider_id);
    }

    public function test_reminders_can_be_sent_from_the_clinics_own_phone(): void
    {
        config(['services.reminders.driver' => 'smsgate', 'services.reminders.smsgate' => [
            'url' => 'https://api.sms-gate.app/3rdparty/v1/messages', 'username' => 'ABC123', 'password' => 'secret',
        ]]);
        Http::fake(['api.sms-gate.app/*' => Http::response(['id' => 'msg-1', 'state' => 'Pending'], 202)]);

        $appointment = $this->book();
        $this->travelTo(Carbon::parse('2026-11-16 13:00', 'Europe/Tirane'));
        $this->artisan('reminders:send');

        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Basic '.base64_encode('ABC123:secret'))
            && $request['phoneNumbers'] === ['+393331234567']
            && str_contains($request['textMessage']['text'], 'Gentile Marco Rossi'));

        $reminder = $appointment->reminders()->where('status', 'sent')->firstOrFail();
        $this->assertSame('sms', $reminder->channel);
        $this->assertSame('msg-1', $reminder->provider_id);
    }

    public function test_reminders_can_be_sent_through_infinireach_from_the_clinics_number(): void
    {
        config(['services.reminders.driver' => 'infinireach', 'services.reminders.infinireach' => [
            'api_key' => 'key-123', 'from' => '+355691112233', 'channel' => 'whatsapp',
        ]]);
        Http::fake(['api.infinireach.io/*' => Http::response(['success' => true, 'queued' => true, 'messageId' => 'm-77'], 201)]);

        $appointment = $this->book();
        $this->travelTo(Carbon::parse('2026-11-16 13:00', 'Europe/Tirane'));
        $this->artisan('reminders:send');

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.infinireach.io/api/v1/messages'
            && $request->hasHeader('X-API-Key', 'key-123')
            && $request['channel'] === 'whatsapp'
            && $request['from'] === '+355691112233'
            && $request['to'] === '+393331234567'
            && str_contains($request['message'], 'Gentile Marco Rossi'));

        $reminder = $appointment->reminders()->where('status', 'sent')->firstOrFail();
        $this->assertSame('whatsapp', $reminder->channel);
        $this->assertSame('m-77', $reminder->provider_id);
    }

    public function test_each_clinic_sends_from_its_own_number(): void
    {
        config(['services.reminders.driver' => 'infinireach', 'services.reminders.infinireach' => [
            'api_key' => 'platform-key', 'from' => null, 'channel' => 'sms',
        ]]);
        Http::fake(['api.infinireach.io/*' => Http::response(['success' => true, 'messageId' => 'm-1'], 201)]);

        // The clinic types its number the local way; it is stored as +355….
        $clinic = $this->user->clinic;
        $this->actingAs($this->user)->post(route('clinic.update'), [
            'name' => $clinic->name, 'brand_color' => $clinic->brand_color, 'currency' => 'EUR',
            'default_language' => 'en', 'timezone' => 'Europe/Tirane', 'phone_prefix' => '+355',
            'reminders_enabled' => '1', 'reminder_hours' => [24, 2],
            'reminder_sender' => '069 777 8899', 'reminder_channel' => 'whatsapp',
        ])->assertRedirect();
        $this->assertSame('+355697778899', $clinic->fresh()->reminder_sender);

        $appointment = $this->book();
        $this->travelTo(Carbon::parse('2026-11-16 13:00', 'Europe/Tirane'));
        $this->artisan('reminders:send');

        Http::assertSent(fn (Request $request): bool => $request['from'] === '+355697778899'
            && $request['channel'] === 'whatsapp'
            && $request->hasHeader('X-API-Key', 'platform-key'));
        $this->assertSame('whatsapp', $appointment->reminders()->where('status', 'sent')->value('channel'));
    }

    public function test_without_a_sending_number_the_reminder_fails_with_a_clear_message(): void
    {
        config(['services.reminders.driver' => 'infinireach', 'services.reminders.infinireach' => ['api_key' => 'platform-key']]);
        Http::fake();

        $this->actingAs($this->user)
            ->get(route('appointments.index'))
            ->assertInertia(fn ($page) => $page->where('reminders.needs_sender', true));

        $appointment = $this->book();
        $this->travelTo(Carbon::parse('2026-11-16 13:00', 'Europe/Tirane'));
        $this->artisan('reminders:send');

        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'infinireach'));
        $this->assertStringContainsString('Clinic settings', (string) $appointment->reminders()->where('status', 'failed')->value('error'));
    }

    public function test_twilio_sends_under_the_clinics_name_in_plain_sms_letters(): void
    {
        config(['services.reminders.driver' => 'twilio', 'services.reminders.twilio' => ['sid' => 'AC123', 'token' => 'secret']]);
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM1'], 201)]);
        $this->user->clinic->update(['sms_sender_name' => 'DentaPlus']);

        $appointment = $this->book(['language' => 'sq']);
        $this->travelTo(Carbon::parse('2026-11-16 13:00', 'Europe/Tirane'));
        $this->artisan('reminders:send');

        Http::assertSent(fn (Request $request): bool => $request['From'] === 'DentaPlus'
            && str_starts_with($request['Body'], 'Pershendetje Marco Rossi')
            && ! str_contains($request['Body'], 'ë'));

        $this->assertStringStartsWith('Pershendetje', (string) $appointment->reminders()->where('status', 'sent')->value('message'));
    }

    public function test_twilio_falls_back_to_a_number_where_names_are_not_allowed(): void
    {
        config(['services.reminders.driver' => 'twilio', 'services.reminders.twilio' => ['sid' => 'AC123', 'token' => 'secret', 'from' => '+15550001111']]);
        Http::fakeSequence('api.twilio.com/*')
            ->push(['code' => 21612, 'message' => 'Alphanumeric sender not supported'], 400)
            ->push(['sid' => 'SM2'], 201);

        $appointment = $this->book();
        $this->travelTo(Carbon::parse('2026-11-16 13:00', 'Europe/Tirane'));
        $this->artisan('reminders:send');

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => $request['From'] === '+15550001111');
        $this->assertSame('SM2', $appointment->reminders()->where('status', 'sent')->value('provider_id'));
    }

    public function test_reminders_can_be_sent_by_whatsapp_with_a_template(): void
    {
        config(['services.reminders.driver' => 'whatsapp', 'services.reminders.whatsapp' => [
            'token' => 'token', 'phone_number_id' => '12345', 'template' => 'appointment_reminder', 'version' => 'v21.0',
        ]]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

        $appointment = $this->book();
        $this->travelTo(Carbon::parse('2026-11-16 13:00', 'Europe/Tirane'));
        $this->artisan('reminders:send');

        Http::assertSent(fn (Request $request): bool => $request['to'] === '393331234567'
            && $request['template']['name'] === 'appointment_reminder'
            && $request['template']['language']['code'] === 'it'
            && $request['template']['components'][0]['parameters'][3]['text'] === '13:00');

        $this->assertSame('wamid.1', $appointment->reminders()->where('status', 'sent')->value('provider_id'));
    }

    public function test_a_provider_error_marks_the_reminder_as_failed(): void
    {
        config(['services.reminders.driver' => 'twilio', 'services.reminders.twilio' => ['sid' => 'AC123', 'token' => 'secret', 'from' => '+15550001111']]);
        Http::fake(['api.twilio.com/*' => Http::response(['message' => 'The number is unverified'], 400)]);

        $appointment = $this->book();
        $this->travelTo(Carbon::parse('2026-11-16 13:00', 'Europe/Tirane'));
        $this->artisan('reminders:send');

        $failed = $appointment->reminders()->where('status', 'failed')->firstOrFail();
        $this->assertStringContainsString('The number is unverified', (string) $failed->error);
    }

    public function test_a_reminder_can_be_sent_right_away(): void
    {
        $appointment = $this->book(['date' => '2026-11-10', 'time' => '10:30']);

        $this->actingAs($this->user)->post(route('appointments.remind', $appointment))->assertRedirect();

        $this->assertSame(1, $appointment->reminders()->where('status', 'sent')->count());
    }

    public function test_invalid_phone_numbers_are_rejected(): void
    {
        $this->actingAs($this->user)
            ->post(route('appointments.store'), [
                'name' => 'Marco', 'phone' => '123', 'language' => 'it',
                'date' => '2026-11-17', 'time' => '13:00', 'duration_minutes' => 30,
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_the_week_view_lists_appointments_in_clinic_time(): void
    {
        $this->book();

        $this->actingAs($this->user)
            ->get(route('appointments.index', ['from' => '2026-11-17']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('appointments/Index')
                ->has('appointments', 1)
                ->where('appointments.0.time', '13:00')
                ->where('appointments.0.reminders.0.send_at', '2026-11-16 13:00')
                ->where('reminders.test_mode', true));
    }

    public function test_the_week_view_starts_today_without_or_with_a_bad_date(): void
    {
        foreach ([route('appointments.index'), route('appointments.index', ['from' => '2026-13-45']), route('appointments.index', ['from' => 'abc'])] as $url) {
            $this->actingAs($this->user)
                ->get($url)
                ->assertOk()
                ->assertInertia(fn ($page) => $page->where('from', '2026-11-10')->where('today', '2026-11-10'));
        }
    }

    public function test_changing_reminder_settings_reschedules_upcoming_appointments(): void
    {
        $appointment = $this->book();
        $clinic = $this->user->clinic;

        $this->actingAs($this->user)->post(route('clinic.update'), [
            'name' => $clinic->name,
            'brand_color' => $clinic->brand_color,
            'currency' => 'EUR',
            'default_language' => 'en',
            'timezone' => 'Europe/Tirane',
            'phone_prefix' => '+355',
            'reminders_enabled' => '1',
            'reminder_hours' => [48],
        ])->assertRedirect();

        $this->assertSame(['2026-11-15 13:00'], $this->reminderTimes($appointment));
    }

    public function test_other_clinics_cannot_change_an_appointment(): void
    {
        $other = Appointment::factory()->create();

        $this->actingAs($this->user)->delete(route('appointments.destroy', $other))->assertForbidden();
        $this->actingAs($this->user)->post(route('appointments.remind', $other))->assertForbidden();
    }
}

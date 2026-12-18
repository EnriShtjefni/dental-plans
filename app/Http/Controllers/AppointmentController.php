<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppointmentRequest;
use App\Models\Appointment;
use App\Models\AppointmentReminder;
use App\Models\Clinic;
use App\Models\Patient;
use App\Services\Reminders\ReminderMessage;
use App\Services\Reminders\ReminderScheduler;
use App\Services\Reminders\ReminderSender;
use App\Support\Dental;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Appointments entered by the clinic (e.g. after a phone call). Reminders are
 * created automatically and sent by the scheduler (`reminders:send`).
 */
class AppointmentController extends Controller
{
    public function __construct(
        private ReminderScheduler $scheduler,
        private ReminderSender $sender,
        private ReminderMessage $messages,
    ) {}

    public function index(Request $request): Response
    {
        $clinic = $request->user()->clinic;
        $timezone = $clinic->timezone;

        // A week at a time, starting from the chosen day (default: today).
        $requested = (string) $request->query('from', '');
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $requested) && checkdate(
            (int) substr($requested, 5, 2), (int) substr($requested, 8, 2), (int) substr($requested, 0, 4),
        )
            ? CarbonImmutable::parse($requested, $timezone)
            : CarbonImmutable::now($timezone);
        $from = $from->startOfDay();
        $to = $from->addDays(7);

        $appointments = $clinic->appointments()
            ->with('reminders')
            ->whereBetween('starts_at', [$from->utc(), $to->utc()])
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Appointment $appointment): array => $this->present($appointment, $clinic));

        return Inertia::render('appointments/Index', [
            'appointments' => $appointments,
            'from' => $from->toDateString(),
            'today' => CarbonImmutable::now($timezone)->toDateString(),
            'patients' => $clinic->patients()->orderBy('last_name')->orderBy('first_name')
                ->get(['id', 'first_name', 'last_name', 'phone', 'language'])
                ->map(fn (Patient $patient): array => [
                    'id' => $patient->id,
                    'name' => $patient->full_name,
                    'phone' => $patient->phone,
                    'language' => $patient->language,
                ]),
            'languages' => Dental::LANGUAGES,
            'reminders' => [
                'enabled' => $clinic->reminders_enabled,
                'hours' => $clinic->reminderHours(),
                'test_mode' => $this->sender->isTestMode(),
                'channel' => $this->sender->channel()->name($clinic),
                'sender' => $clinic->reminder_sender,
                'needs_sender' => $this->sender->needsSender($clinic),
                'sender_type' => $this->sender->senderType(),
                'sender_name' => $this->sender->senderLabel($clinic),
            ],
            'defaultLanguage' => $clinic->default_language,
        ]);
    }

    public function store(AppointmentRequest $request): RedirectResponse
    {
        $data = $request->appointmentData();

        $appointment = $request->user()->clinic->appointments()->create([
            ...$data,
            'created_by' => $request->user()->id,
            'status' => 'scheduled',
        ]);

        $this->scheduler->schedule($appointment);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appointment saved. Reminders are scheduled.')]);

        return to_route('appointments.index', ['from' => $appointment->localStart()->toDateString()]);
    }

    public function update(AppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        $appointment->update($request->appointmentData());

        // Moved, cancelled or completed: the pending reminders follow.
        $this->scheduler->schedule($appointment);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appointment updated.')]);

        return back();
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('delete', $appointment);

        $appointment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appointment deleted.')]);

        return back();
    }

    /**
     * Send a reminder right now (e.g. when the appointment was booked for today).
     */
    public function remind(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('update', $appointment);

        $reminder = $appointment->reminders()->create(['send_at' => now(), 'status' => 'sending']);
        $reminder = $this->sender->send($reminder);

        Inertia::flash('toast', $reminder->status === 'sent'
            ? ['type' => 'success', 'message' => __('Reminder sent.')]
            : ['type' => 'error', 'message' => __('Reminder not sent: :error', ['error' => (string) $reminder->error])]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Appointment $appointment, Clinic $clinic): array
    {
        $appointment->setRelation('clinic', $clinic);
        $start = $appointment->localStart();

        return [
            'id' => $appointment->id,
            'patient_id' => $appointment->patient_id,
            'name' => $appointment->name,
            'phone' => $appointment->phone,
            'language' => $appointment->language,
            'date' => $start->toDateString(),
            'time' => $start->format('H:i'),
            'duration_minutes' => $appointment->duration_minutes,
            'reason' => $appointment->reason,
            'notes' => $appointment->notes,
            'status' => $appointment->status,
            'message' => $this->messages->text($appointment),
            'reminders' => $appointment->reminders->map(fn (AppointmentReminder $reminder): array => [
                'id' => $reminder->id,
                'status' => $reminder->status,
                'send_at' => $reminder->send_at->copy()->setTimezone($clinic->timezone)->format('Y-m-d H:i'),
                'sent_at' => $reminder->sent_at?->copy()->setTimezone($clinic->timezone)->format('Y-m-d H:i'),
                'channel' => $reminder->channel,
                'error' => $reminder->error,
            ])->values(),
        ];
    }
}

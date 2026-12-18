<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Services\Reminders\ReminderScheduler;
use App\Services\Reminders\ReminderSender;
use App\Support\Dental;
use App\Support\GsmText;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Throwable;

/**
 * Shows clinics exactly what a reminder looks like (same code as the real
 * sending), and sends a test SMS to their own phone.
 */
class ReminderPreviewController extends Controller
{
    public function __construct(
        private ReminderSender $sender,
        private ReminderScheduler $scheduler,
    ) {}

    /**
     * Preview for unsaved changes: the settings page sends its current text,
     * sender name and phone; the appointment form sends name, date and time.
     */
    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'language' => ['required', Rule::in(array_keys(Dental::LANGUAGES))],
            'name' => ['nullable', 'string', 'max:150'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i'],
            'template' => ['nullable', 'string', 'max:1000'],
            'sender_name' => ['nullable', 'string', 'max:11'],
            'clinic_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'sender_number' => ['nullable', 'string', 'max:40'],
        ]);

        $clinic = $this->clinicWith($request->user()->clinic, $data);
        $appointment = $this->sampleAppointment($clinic, $data);
        $message = $this->sender->compose($appointment);
        $hasDate = ! empty($data['date']) && ! empty($data['time']);

        return response()->json([
            'sender' => $this->sender->senderLabel($clinic),
            'sender_type' => $this->sender->senderType(),
            'message' => $message,
            ...GsmText::measure($message),
            // When the reminders of this appointment would go out (clinic time).
            'send_times' => $hasDate
                ? array_map(
                    fn ($time): string => $time->setTimezone($clinic->timezone)->locale('en')->translatedFormat('D j M, H:i'),
                    $this->scheduler->sendTimes($appointment),
                )
                : [],
        ]);
    }

    /**
     * Send the reminder text (with the saved settings) to a phone right now.
     */
    public function test(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:40'],
            'language' => ['required', Rule::in(array_keys(Dental::LANGUAGES))],
        ]);

        $clinic = $request->user()->clinic;
        $appointment = $this->sampleAppointment($clinic, [...$data, 'name' => $request->user()->name]);
        $appointment->phone = $data['phone'];

        if ($this->sender->isTestMode()) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('Test mode: nothing was sent. The SMS service is not connected yet.')]);

            return back();
        }

        try {
            $this->sender->sendNow($appointment);
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Test SMS sent to :phone.', ['phone' => $data['phone']])]);
        } catch (Throwable $e) {
            report($e);
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Not sent: :error', ['error' => $e->getMessage()])]);
        }

        return back();
    }

    /**
     * A copy of the clinic with the unsaved values from the form (never saved).
     *
     * @param  array<string, mixed>  $data
     */
    private function clinicWith(Clinic $clinic, array $data): Clinic
    {
        $copy = clone $clinic;
        $language = (string) $data['language'];

        if (array_key_exists('template', $data)) {
            $copy->reminder_text = [...($clinic->reminder_text ?? []), $language => (string) ($data['template'] ?? '')];
        }

        if (array_key_exists('sender_name', $data)) {
            $copy->sms_sender_name = $data['sender_name'] ?: null;
        }

        if (array_key_exists('sender_number', $data)) {
            $copy->reminder_sender = PhoneNumber::e164($data['sender_number'] ?? null, $clinic->phone_prefix);
        }

        if (! empty($data['clinic_name'])) {
            $copy->name = (string) $data['clinic_name'];
        }

        if (array_key_exists('phone', $data)) {
            $copy->phone = $data['phone'] ?: null;
        }

        return $copy;
    }

    /**
     * An unsaved appointment (default: tomorrow at 10:00 for "Marco Rossi").
     *
     * @param  array<string, mixed>  $data
     */
    private function sampleAppointment(Clinic $clinic, array $data): Appointment
    {
        $start = ! empty($data['date']) && ! empty($data['time'])
            ? CarbonImmutable::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['time'], $clinic->timezone)
            : CarbonImmutable::now($clinic->timezone)->addDay()->setTime(10, 0);

        $appointment = new Appointment([
            'name' => ($data['name'] ?? null) ?: 'Marco Rossi',
            'phone' => '+355690000000',
            'language' => $data['language'],
            'starts_at' => $start?->utc(),
            'status' => 'scheduled',
        ]);

        return $appointment->setRelation('clinic', $clinic);
    }
}

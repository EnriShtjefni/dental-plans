<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ClinicUpdateRequest;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Services\Reminders\ReminderScheduler;
use App\Services\Reminders\ReminderSender;
use App\Support\Dental;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ClinicController extends Controller
{
    public function edit(Request $request, ReminderSender $sender): Response
    {
        $clinic = $request->user()->clinic;

        return Inertia::render('settings/Clinic', [
            'clinic' => [
                ...$clinic->only([
                    'name', 'brand_color', 'phone', 'whatsapp', 'email', 'website', 'address',
                    'city', 'country', 'currency', 'default_language', 'timezone',
                    'phone_prefix', 'reminders_enabled', 'reminder_sender', 'reminder_channel', 'sms_sender_name',
                    ...Clinic::TEXT_FIELDS,
                ]),
                'reminder_hours' => $clinic->reminderHours(),
                'exchange_rates' => $clinic->exchange_rates ?? Dental::DEFAULT_RATES,
                'logo_url' => $clinic->logoUrl(),
            ],
            'languages' => Dental::LANGUAGES,
            'currencies' => Dental::CURRENCIES,
            // Shown as placeholders so clinics see the default wording.
            'defaults' => collect(Dental::LANGUAGES)->map(fn (string $label, string $code): array => [
                'welcome_text' => trans('plan.default_welcome', [], $code),
                'warranty_text' => trans('plan.default_warranty', [], $code),
                'reminder_text' => trans('reminders.default', [], $code),
            ]),
            'reminderHourOptions' => Clinic::REMINDER_HOUR_OPTIONS,
            'suggestedSenderName' => Clinic::suggestSenderName($clinic->name),
            // How reminders leave the platform: under the clinic's name, from a connected phone number, or test mode.
            'senderType' => $sender->senderType(),
            'timezones' => ['Europe/Tirane', 'Europe/Rome', 'Europe/Berlin', 'Europe/Paris', 'Europe/London', 'Europe/Istanbul', 'Europe/Athens'],
        ]);
    }

    public function update(ClinicUpdateRequest $request, ReminderScheduler $scheduler): RedirectResponse
    {
        $clinic = $request->user()->clinic;
        $data = $request->validated();

        $clinic->fill(Arr::except($data, ['logo', 'remove_logo', 'exchange_rates', ...Clinic::TEXT_FIELDS]));

        $clinic->exchange_rates = $this->exchangeRates($data['exchange_rates'] ?? [], $clinic->currency);
        $clinic->reminder_hours = array_values(array_unique(array_map('intval', $data['reminder_hours'] ?? [])));
        // Stored in international format (+355…), exactly as the sending service expects.
        $clinic->reminder_sender = PhoneNumber::e164($data['reminder_sender'] ?? null, $clinic->phone_prefix);

        foreach (Clinic::TEXT_FIELDS as $field) {
            $clinic->{$field} = array_filter(
                array_intersect_key($data[$field] ?? [], Dental::LANGUAGES),
                fn ($value): bool => filled($value),
            );
        }

        if ($request->boolean('remove_logo') && $clinic->logo_path) {
            Storage::disk('public')->delete($clinic->logo_path);
            $clinic->logo_path = null;
        }

        if ($request->hasFile('logo')) {
            if ($clinic->logo_path) {
                Storage::disk('public')->delete($clinic->logo_path);
            }

            $clinic->logo_path = $request->file('logo')->store('logos', 'public');
        }

        $remindersChanged = $clinic->isDirty(['reminders_enabled', 'reminder_hours', 'timezone']);
        $clinic->save();

        // New reminder settings apply to the upcoming appointments too.
        if ($remindersChanged) {
            $clinic->appointments()
                ->where('status', 'scheduled')
                ->where('starts_at', '>', now())
                ->get()
                ->each(fn (Appointment $appointment) => $scheduler->schedule($appointment->setRelation('clinic', $clinic)));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Clinic settings saved.')]);

        return to_route('clinic.edit');
    }

    /**
     * Keep only valid rates of the other currencies (relative to the clinic currency).
     *
     * @return array<string, float>
     */
    private function exchangeRates(mixed $input, string $clinicCurrency): array
    {
        $rates = [];

        if (! is_array($input)) {
            return $rates;
        }

        foreach ($input as $currency => $rate) {
            if (
                is_string($currency)
                && $currency !== $clinicCurrency
                && array_key_exists($currency, Dental::CURRENCIES)
                && is_numeric($rate)
                && $rate > 0
            ) {
                $rates[$currency] = (float) $rate;
            }
        }

        return $rates;
    }
}

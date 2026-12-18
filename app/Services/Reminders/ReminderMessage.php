<?php

namespace App\Services\Reminders;

use App\Models\Appointment;

/**
 * The reminder text in the patient's language. Clinics can write their own
 * text (Clinic settings) with the placeholders :name, :clinic, :date, :time,
 * :phone and :address.
 */
class ReminderMessage
{
    public const array PLACEHOLDERS = [':name', ':clinic', ':date', ':time', ':phone', ':address'];

    public function text(Appointment $appointment): string
    {
        $clinic = $appointment->clinic;
        $language = $appointment->language;
        $values = $this->values($appointment);

        $template = $clinic->text('reminder_text', $language) ?? $this->defaultTemplate($language, (bool) $clinic->phone);

        // Longest placeholders first, so ":name" does not eat into a longer one.
        uksort($values, fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return trim(strtr($template, array_combine(
            array_map(fn (string $key): string => ':'.$key, array_keys($values)),
            array_values($values),
        )));
    }

    private function defaultTemplate(string $language, bool $withPhone): string
    {
        $template = trans($withPhone ? 'reminders.default' : 'reminders.default_no_phone', [], $language);

        return is_string($template) ? $template : '';
    }

    /**
     * Values for the WhatsApp template ({{1}} name, {{2}} clinic, {{3}} date, {{4}} time).
     *
     * @return array<string, string>
     */
    public function values(Appointment $appointment): array
    {
        $clinic = $appointment->clinic;
        $start = $appointment->localStart()->locale($appointment->language);

        return [
            'name' => $appointment->name,
            'clinic' => $clinic->name,
            'date' => $start->translatedFormat('l, j F'),
            'time' => $start->format('H:i'),
            'phone' => (string) ($clinic->phone ?: $clinic->whatsapp),
            'address' => collect([$clinic->address, $clinic->city])->filter()->implode(', '),
        ];
    }
}

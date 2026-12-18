<?php

namespace App\Http\Requests\Settings;

use App\Models\Clinic;
use App\Support\Dental;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClinicUpdateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'brand_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'phone' => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'currency' => ['required', Rule::in(array_keys(Dental::CURRENCIES))],
            'exchange_rates' => ['nullable', 'array'],
            'exchange_rates.*' => ['nullable', 'numeric', 'gt:0', 'max:100000'],
            'default_language' => ['required', Rule::in(array_keys(Dental::LANGUAGES))],
            'timezone' => ['required', 'timezone:all'],
            'phone_prefix' => ['required', 'regex:/^\+\d{1,4}$/'],
            'reminders_enabled' => ['required', 'boolean'],
            'reminder_hours' => ['nullable', 'array'],
            'reminder_hours.*' => ['integer', Rule::in(Clinic::REMINDER_HOUR_OPTIONS)],
            'reminder_channel' => ['sometimes', Rule::in(['sms', 'whatsapp'])],
            'sms_sender_name' => ['nullable', 'string', 'regex:'.Clinic::SENDER_NAME_PATTERN],
            'reminder_sender' => [
                'nullable', 'string', 'max:40',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (filled($value) && ! PhoneNumber::e164(is_string($value) ? $value : null, (string) $this->input('phone_prefix', '+355'))) {
                        $fail('Enter the number like +355 69 123 4567.');
                    }
                },
            ],
            'logo' => ['nullable', 'image', 'max:4096'],
            'remove_logo' => ['nullable', 'boolean'],
        ];

        foreach (Clinic::TEXT_FIELDS as $field) {
            $rules[$field] = ['nullable', 'array'];
            $rules[$field.'.*'] = ['nullable', 'string', 'max:5000'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sms_sender_name.regex' => 'Use 3–11 letters or digits, no spaces or symbols, e.g. SmileTirana.',
        ];
    }
}

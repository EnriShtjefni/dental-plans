<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Support\Dental;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $appointment = $this->route('appointment');

        return $appointment === null || $this->user()->can('update', $appointment);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $clinic = $this->user()->clinic;

        return [
            'patient_id' => ['nullable', 'integer', Rule::exists('patients', 'id')->where('clinic_id', $clinic->id)],
            'name' => ['required', 'string', 'max:150'],
            'phone' => [
                'required', 'string', 'max:40',
                function (string $attribute, mixed $value, Closure $fail) use ($clinic): void {
                    if (! PhoneNumber::e164(is_string($value) ? $value : null, $clinic->phone_prefix)) {
                        $fail('Enter a valid phone number, e.g. 069 123 4567 or +39 333 123 4567.');
                    }
                },
            ],
            'language' => ['required', Rule::in(array_keys(Dental::LANGUAGES))],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'reason' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(Appointment::STATUSES)],
        ];
    }

    /**
     * Validated data with the date and time (clinic time zone) turned into a UTC start.
     *
     * @return array<string, mixed>
     */
    public function appointmentData(): array
    {
        $data = $this->validated();
        $timezone = $this->user()->clinic->timezone;

        $data['starts_at'] = CarbonImmutable::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['time'], $timezone)?->utc();
        unset($data['date'], $data['time']);

        return $data;
    }
}

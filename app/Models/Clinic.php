<?php

namespace App\Models;

use Database\Factories\ClinicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string|null $logo_path
 * @property string $brand_color
 * @property string|null $phone
 * @property string|null $whatsapp
 * @property string|null $email
 * @property string|null $website
 * @property string|null $address
 * @property string|null $city
 * @property string|null $country
 * @property string $currency
 * @property array<string, float>|null $exchange_rates
 * @property string $default_language
 * @property string $timezone
 * @property string $phone_prefix
 * @property bool $reminders_enabled
 * @property list<int>|null $reminder_hours
 * @property string|null $reminder_sender
 * @property string $reminder_channel
 * @property string|null $sms_sender_name
 * @property array<string, string>|null $reminder_text
 * @property array<string, string>|null $welcome_text
 * @property array<string, string>|null $about_text
 * @property array<string, string>|null $warranty_text
 * @property array<string, string>|null $payment_text
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'brand_color', 'phone', 'whatsapp', 'email', 'website', 'address', 'city',
    'country', 'currency', 'exchange_rates', 'default_language', 'welcome_text',
    'about_text', 'warranty_text', 'payment_text', 'timezone', 'phone_prefix',
    'reminders_enabled', 'reminder_hours', 'reminder_text', 'reminder_sender', 'reminder_channel', 'sms_sender_name',
])]
class Clinic extends Model
{
    /** @use HasFactory<ClinicFactory> */
    use HasFactory;

    public const array TEXT_FIELDS = ['welcome_text', 'about_text', 'warranty_text', 'payment_text', 'reminder_text'];

    /** Reminder times the clinic can choose from (hours before the appointment). */
    public const array REMINDER_HOUR_OPTIONS = [72, 48, 24, 12, 3, 2, 1];

    /** Default: the day before and a short one on the day. */
    public const array DEFAULT_REMINDER_HOURS = [24, 2];

    /** SMS sender names: 3–11 letters or digits, at least one letter. */
    public const int SENDER_NAME_MAX = 11;

    public const string SENDER_NAME_PATTERN = '/^(?=.*[A-Za-z])[A-Za-z0-9]{3,11}$/';

    protected function casts(): array
    {
        return [
            'exchange_rates' => 'array',
            'welcome_text' => 'array',
            'about_text' => 'array',
            'warranty_text' => 'array',
            'payment_text' => 'array',
            'reminder_text' => 'array',
            'reminder_hours' => 'array',
            'reminders_enabled' => 'boolean',
        ];
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * @return list<int>
     */
    public function reminderHours(): array
    {
        $hours = array_map('intval', $this->reminder_hours ?? self::DEFAULT_REMINDER_HOURS);
        rsort($hours);

        return array_values(array_unique($hours));
    }

    /**
     * The name patients see as the SMS sender (max 11 letters/digits),
     * e.g. "Demo Dental Clinic Tirana" → "DemoDental".
     */
    public function smsSenderName(): string
    {
        if (filled($this->sms_sender_name)) {
            return $this->sms_sender_name;
        }

        return self::suggestSenderName($this->name);
    }

    public static function suggestSenderName(string $name): string
    {
        $words = preg_split('/[^A-Za-z0-9]+/', Str::ascii($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $sender = '';

        foreach ($words as $word) {
            $word = ucfirst($word);

            if ($sender !== '' && strlen($sender.$word) > self::SENDER_NAME_MAX) {
                break;
            }

            $sender .= $word;
        }

        $sender = substr($sender, 0, self::SENDER_NAME_MAX);

        // A sender name needs at least one letter.
        return preg_match('/[A-Za-z]/', $sender) ? $sender : 'Clinic';
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Patient, $this> */
    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class);
    }

    /** @return HasMany<Procedure, $this> */
    public function procedures(): HasMany
    {
        return $this->hasMany(Procedure::class);
    }

    /** @return HasMany<TreatmentPlan, $this> */
    public function plans(): HasMany
    {
        return $this->hasMany(TreatmentPlan::class);
    }

    /** @return HasMany<PatientForm, $this> */
    public function forms(): HasMany
    {
        return $this->hasMany(PatientForm::class);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    /**
     * How many units of $currency one unit of the clinic currency is worth.
     */
    public function rateFor(string $currency): float
    {
        if ($currency === $this->currency) {
            return 1.0;
        }

        return (float) ($this->exchange_rates[$currency] ?? 1.0);
    }

    /**
     * A patient-facing text in the given language, or null when the clinic
     * has not written one (the default translation is used instead).
     */
    public function text(string $field, string $language): ?string
    {
        $value = $this->{$field}[$language] ?? null;

        return filled($value) ? $value : null;
    }
}

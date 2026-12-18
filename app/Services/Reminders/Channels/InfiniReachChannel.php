<?php

namespace App\Services\Reminders\Channels;

use App\Models\Appointment;
use App\Models\Clinic;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * SMS or WhatsApp sent from the clinic's own number through InfiniReach
 * (https://infinireach.io/docs/api), whose Android app sends the messages.
 *
 * One InfiniReach account (the platform's API key in .env) serves every clinic:
 * each clinic connects its phone to that account once, then enters its number in
 * Clinic settings. Each reminder is sent "from" the clinic's own number.
 *
 * .env: REMINDERS_DRIVER=infinireach, INFINIREACH_API_KEY (Automations → API Keys).
 * Optional fallbacks for clinics without their own number: INFINIREACH_FROM, INFINIREACH_CHANNEL.
 */
class InfiniReachChannel implements ReminderChannel
{
    public const string URL = 'https://api.infinireach.io/api/v1/messages';

    /**
     * @param  array{api_key?: string|null, from?: string|null, channel?: string|null, url?: string|null}  $config
     */
    public function __construct(private array $config) {}

    public function name(?Clinic $clinic = null): string
    {
        $channel = $clinic?->reminder_sender ? $clinic->reminder_channel : ($this->config['channel'] ?? 'sms');

        return $channel === 'whatsapp' ? 'whatsapp' : 'sms';
    }

    /** The clinic's own number, or the platform's default number. */
    public function sender(Clinic $clinic): ?string
    {
        return $clinic->reminder_sender ?: ($this->config['from'] ?? null);
    }

    public function send(string $to, string $message, Appointment $appointment): string
    {
        $apiKey = $this->config['api_key'] ?? null;
        $from = $this->sender($appointment->clinic);

        if (! $apiKey) {
            throw new RuntimeException('InfiniReach is not configured (INFINIREACH_API_KEY).');
        }

        if (! $from) {
            throw new RuntimeException('No sending number: add the clinic\'s number in Clinic settings → Appointment reminders.');
        }

        $response = Http::withHeaders(['X-API-Key' => $apiKey])
            ->acceptJson()
            ->timeout(20)
            ->post(($this->config['url'] ?? null) ?: self::URL, [
                'channel' => $this->name($appointment->clinic),
                // Must match one of your connected numbers exactly, in +355… format.
                'from' => $from,
                'to' => $to,
                'message' => $message,
                // Same appointment + same text = same id, so InfiniReach never sends it twice.
                'externalId' => 'appt-'.$appointment->id.'-'.substr(md5($message), 0, 12),
            ]);

        if ($response->failed() || $response->json('success') === false) {
            $error = $response->json('error') ?? $response->json('message') ?? $response->body();

            throw new RuntimeException('InfiniReach ('.$response->status().'): '.(is_string($error) ? $error : json_encode($error)));
        }

        return (string) ($response->json('messageId') ?? '');
    }
}

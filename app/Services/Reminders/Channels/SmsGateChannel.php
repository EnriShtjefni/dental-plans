<?php

namespace App\Services\Reminders\Channels;

use App\Models\Appointment;
use App\Models\Clinic;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * SMS sent by the clinic's own Android phone (its SIM card is the sender),
 * using the free "SMS Gateway for Android" app: https://sms-gate.app
 *
 * .env: REMINDERS_DRIVER=smsgate, SMSGATE_USERNAME and SMSGATE_PASSWORD (shown in
 * the app). SMSGATE_URL defaults to the app's cloud server; for the app's local
 * server mode use e.g. http://192.168.1.50:8080/message.
 */
class SmsGateChannel implements ReminderChannel
{
    public const string CLOUD_URL = 'https://api.sms-gate.app/3rdparty/v1/messages';

    /**
     * @param  array{url?: string|null, username?: string|null, password?: string|null}  $config
     */
    public function __construct(private array $config) {}

    public function name(?Clinic $clinic = null): string
    {
        return 'sms';
    }

    public function send(string $to, string $message, Appointment $appointment): string
    {
        $username = $this->config['username'] ?? null;
        $password = $this->config['password'] ?? null;

        if (! $username || ! $password) {
            throw new RuntimeException('SMS Gateway is not configured (SMSGATE_USERNAME / SMSGATE_PASSWORD).');
        }

        $response = Http::withBasicAuth($username, $password)
            ->acceptJson()
            ->timeout(20)
            ->post(($this->config['url'] ?? null) ?: self::CLOUD_URL, [
                'textMessage' => ['text' => $message],
                'phoneNumbers' => [$to],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('SMS Gateway: '.($response->json('message') ?? $response->body() ?: 'HTTP '.$response->status()));
        }

        // The phone sends the SMS a moment later; this is the gateway's message id.
        return (string) ($response->json('id') ?? '');
    }
}

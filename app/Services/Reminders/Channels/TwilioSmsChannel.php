<?php

namespace App\Services\Reminders\Channels;

use App\Models\Appointment;
use App\Models\Clinic;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * SMS through Twilio (https://www.twilio.com/docs/messaging/api/message-resource),
 * sent under each clinic's own sender name (e.g. "SmileTirana") instead of a
 * number. One Twilio account serves all clinics; clinics set nothing up.
 *
 * Albania: sender names need no registration and are delivered as sent
 * (https://www.twilio.com/en-us/guidelines/al/sms). Some countries (e.g. the US)
 * don't accept names: then the SMS is sent again from TWILIO_FROM, if set.
 *
 * .env: REMINDERS_DRIVER=twilio, TWILIO_SID, TWILIO_TOKEN, optional TWILIO_FROM (a Twilio number).
 */
class TwilioSmsChannel implements ReminderChannel
{
    /**
     * @param  array{sid?: string|null, token?: string|null, from?: string|null, messaging_service_sid?: string|null}  $config
     */
    public function __construct(private array $config) {}

    public function name(?Clinic $clinic = null): string
    {
        return 'sms';
    }

    public function send(string $to, string $message, Appointment $appointment): string
    {
        $sid = $this->config['sid'] ?? null;
        $token = $this->config['token'] ?? null;

        if (! $sid || ! $token) {
            throw new RuntimeException('Twilio is not configured (TWILIO_SID / TWILIO_TOKEN).');
        }

        // A Messaging Service picks its own sender; otherwise the clinic's name is the sender.
        if (! empty($this->config['messaging_service_sid'])) {
            $response = $this->post($sid, $token, ['To' => $to, 'Body' => $message, 'MessagingServiceSid' => $this->config['messaging_service_sid']]);
        } else {
            $response = $this->post($sid, $token, ['To' => $to, 'Body' => $message, 'From' => $appointment->clinic->smsSenderName()]);
            $fallback = $this->config['from'] ?? null;

            if ($response->failed() && $fallback) {
                // E.g. the destination country does not allow names as sender.
                $response = $this->post($sid, $token, ['To' => $to, 'Body' => $message, 'From' => $fallback]);
            }
        }

        if ($response->failed()) {
            throw new RuntimeException('Twilio: '.($response->json('message') ?? $response->body()));
        }

        return (string) $response->json('sid');
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function post(string $sid, string $token, array $payload): Response
    {
        return Http::asForm()
            ->withBasicAuth($sid, $token)
            ->timeout(20)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", $payload);
    }
}

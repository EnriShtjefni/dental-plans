<?php

namespace App\Services\Reminders\Channels;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Services\Reminders\ReminderMessage;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * WhatsApp through Meta's WhatsApp Business Cloud API.
 *
 * WhatsApp only allows businesses to start a conversation with an approved
 * message template. Create a "utility" template in WhatsApp Manager (one per
 * language you use: en, it, de, fr, sq) with four variables, for example:
 *
 *   "Hello {{1}}, this is a reminder of your appointment at {{2}} on {{3}} at {{4}}."
 *
 * .env: REMINDERS_DRIVER=whatsapp, WHATSAPP_TOKEN, WHATSAPP_PHONE_NUMBER_ID,
 * WHATSAPP_TEMPLATE (template name).
 */
class WhatsAppCloudChannel implements ReminderChannel
{
    /**
     * @param  array{token?: string|null, phone_number_id?: string|null, template?: string|null, version?: string|null}  $config
     */
    public function __construct(
        private array $config,
        private ReminderMessage $messages,
    ) {}

    public function name(?Clinic $clinic = null): string
    {
        return 'whatsapp';
    }

    public function send(string $to, string $message, Appointment $appointment): string
    {
        $token = $this->config['token'] ?? null;
        $phoneNumberId = $this->config['phone_number_id'] ?? null;
        $template = $this->config['template'] ?? null;

        if (! $token || ! $phoneNumberId || ! $template) {
            throw new RuntimeException('WhatsApp is not configured (WHATSAPP_TOKEN / WHATSAPP_PHONE_NUMBER_ID / WHATSAPP_TEMPLATE).');
        }

        $values = $this->messages->values($appointment);
        $parameters = array_map(
            fn (string $text): array => ['type' => 'text', 'text' => $text],
            [$values['name'], $values['clinic'], $values['date'], $values['time']],
        );

        $version = $this->config['version'] ?? 'v21.0';

        $response = Http::withToken($token)
            ->timeout(20)
            ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => ltrim($to, '+'),
                'type' => 'template',
                'template' => [
                    'name' => $template,
                    'language' => ['code' => $appointment->language],
                    'components' => [['type' => 'body', 'parameters' => $parameters]],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('WhatsApp: '.($response->json('error.message') ?? $response->body()));
        }

        return (string) $response->json('messages.0.id');
    }
}

<?php

namespace App\Services\Reminders;

use App\Models\Appointment;
use App\Models\AppointmentReminder;
use App\Models\Clinic;
use App\Services\Reminders\Channels\InfiniReachChannel;
use App\Services\Reminders\Channels\LogChannel;
use App\Services\Reminders\Channels\ReminderChannel;
use App\Services\Reminders\Channels\SmsGateChannel;
use App\Services\Reminders\Channels\TwilioSmsChannel;
use App\Services\Reminders\Channels\WhatsAppCloudChannel;
use App\Support\GsmText;
use App\Support\PhoneNumber;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends reminders that are due, through the configured channel.
 */
class ReminderSender
{
    public function __construct(private ReminderMessage $messages) {}

    public function channel(): ReminderChannel
    {
        $config = config('services.reminders');

        return match ($config['driver'] ?? 'log') {
            'twilio' => new TwilioSmsChannel($config['twilio'] ?? []),
            'smsgate' => new SmsGateChannel($config['smsgate'] ?? []),
            'infinireach' => new InfiniReachChannel($config['infinireach'] ?? []),
            'whatsapp' => new WhatsAppCloudChannel($config['whatsapp'] ?? [], $this->messages),
            default => new LogChannel,
        };
    }

    /**
     * The exact text sent for this appointment through this channel.
     */
    public function compose(Appointment $appointment, ?ReminderChannel $channel = null): string
    {
        $channel ??= $this->channel();
        $message = $this->messages->text($appointment);

        // SMS (and test mode, which stands in for SMS): plain letters (ë → e),
        // so one SMS holds 160 characters and costs less.
        return $channel->name($appointment->clinic) === 'whatsapp' ? $message : GsmText::toGsm7($message);
    }

    /**
     * Send one message right away, e.g. a test SMS from the settings page.
     */
    public function sendNow(Appointment $appointment): string
    {
        $to = PhoneNumber::e164($appointment->phone, $appointment->clinic->phone_prefix)
            ?? throw new \InvalidArgumentException('The phone number is not valid.');

        return $this->channel()->send($to, $this->compose($appointment), $appointment);
    }

    /**
     * True when the channel needs the clinic's own number and the clinic has not set one.
     */
    public function needsSender(Clinic $clinic): bool
    {
        $channel = $this->channel();

        return $channel instanceof InfiniReachChannel && ! $channel->sender($clinic);
    }

    /**
     * 'name'   → SMS service: the patient sees the clinic's sender name.
     * 'number' → a connected phone (InfiniReach, SMS Gateway): the patient sees that number.
     * 'test'   → nothing is really sent.
     */
    public function senderType(): string
    {
        return match (true) {
            $this->isTestMode() => 'test',
            $this->channel() instanceof InfiniReachChannel, $this->channel() instanceof SmsGateChannel => 'number',
            default => 'name',
        };
    }

    /**
     * What the patient sees as the sender: the clinic's name, or the number of
     * the phone that sends the messages.
     */
    public function senderLabel(Clinic $clinic): string
    {
        $channel = $this->channel();

        return match (true) {
            $channel instanceof InfiniReachChannel => $channel->sender($clinic) ?? 'No number set',
            $channel instanceof SmsGateChannel => 'Your phone',
            default => $clinic->smsSenderName(),
        };
    }

    public function isTestMode(): bool
    {
        return $this->channel() instanceof LogChannel;
    }

    /**
     * Send every pending reminder whose time has come.
     *
     * @return int number of reminders processed
     */
    public function sendDue(): int
    {
        $count = 0;

        AppointmentReminder::query()
            ->where('status', 'pending')
            ->where('send_at', '<=', now())
            ->orderBy('send_at')
            ->limit(200)
            ->pluck('id')
            ->each(function (int $id) use (&$count): void {
                // Claim the reminder first so it is never sent twice.
                $claimed = AppointmentReminder::whereKey($id)->where('status', 'pending')->update(['status' => 'sending']);

                if ($claimed) {
                    $this->send(AppointmentReminder::with('appointment.clinic')->findOrFail($id));
                    $count++;
                }
            });

        return $count;
    }

    public function send(AppointmentReminder $reminder): AppointmentReminder
    {
        $appointment = $reminder->appointment;

        if ($appointment->status !== 'scheduled' || $appointment->starts_at->isPast()) {
            $reminder->update(['status' => 'skipped', 'error' => 'The appointment is cancelled or already over.']);

            return $reminder;
        }

        $to = PhoneNumber::e164($appointment->phone, $appointment->clinic->phone_prefix);

        if (! $to) {
            $reminder->update(['status' => 'failed', 'error' => 'The phone number is not valid.']);

            return $reminder;
        }

        $channel = $this->channel();
        $message = $this->compose($appointment, $channel);

        try {
            $providerId = $channel->send($to, $message, $appointment);

            $reminder->update([
                'status' => 'sent',
                'channel' => $channel->name($appointment->clinic),
                'to' => $to,
                'message' => $message,
                'provider_id' => $providerId,
                'error' => null,
                'sent_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);

            $reminder->update([
                'status' => 'failed',
                'channel' => $channel->name($appointment->clinic),
                'to' => $to,
                'message' => $message,
                'error' => Str::limit($e->getMessage(), 490),
            ]);
        }

        return $reminder;
    }
}

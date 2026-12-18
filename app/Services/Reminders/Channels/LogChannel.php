<?php

namespace App\Services\Reminders\Channels;

use App\Models\Appointment;
use App\Models\Clinic;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Test mode: messages are written to the log instead of being sent.
 * Used until an SMS or WhatsApp provider is configured.
 */
class LogChannel implements ReminderChannel
{
    public function name(?Clinic $clinic = null): string
    {
        return 'test';
    }

    public function send(string $to, string $message, Appointment $appointment): string
    {
        Log::info('Appointment reminder (test mode, not sent)', [
            'appointment' => $appointment->id,
            'to' => $to,
            'message' => $message,
        ]);

        return 'test-'.Str::random(10);
    }
}

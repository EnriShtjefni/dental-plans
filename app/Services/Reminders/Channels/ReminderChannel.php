<?php

namespace App\Services\Reminders\Channels;

use App\Models\Appointment;
use App\Models\Clinic;

/**
 * A way of delivering reminder messages (SMS, WhatsApp, test log…).
 */
interface ReminderChannel
{
    /** Short name stored with each reminder, e.g. "sms" (may depend on the clinic's settings). */
    public function name(?Clinic $clinic = null): string;

    /**
     * Send the message and return the provider's message id.
     *
     * @throws \Throwable when the message could not be sent
     */
    public function send(string $to, string $message, Appointment $appointment): string;
}

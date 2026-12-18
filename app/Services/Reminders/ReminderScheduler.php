<?php

namespace App\Services\Reminders;

use App\Models\Appointment;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Decides when an appointment's reminders are sent.
 *
 * - One reminder per "hours before" setting of the clinic (default 24 h and 2 h).
 * - Nothing is sent at night (21:00–08:00 clinic time): such reminders are
 *   moved to 19:00 the evening before.
 * - Reminders whose time has already passed are not created.
 * - At most one reminder per day: the one closest to the appointment is kept.
 */
class ReminderScheduler
{
    public const int QUIET_FROM = 21;

    public const int QUIET_UNTIL = 8;

    public const int EVENING_HOUR = 19;

    /**
     * (Re)create the pending reminders. Reminders already sent are kept.
     */
    public function schedule(Appointment $appointment): void
    {
        DB::transaction(function () use ($appointment): void {
            $appointment->reminders()->whereIn('status', ['pending', 'failed'])->delete();

            foreach ($this->sendTimes($appointment) as $sendAt) {
                $appointment->reminders()->create(['send_at' => $sendAt, 'status' => 'pending']);
            }
        });
    }

    /**
     * @return list<CarbonInterface> UTC times, earliest first
     */
    public function sendTimes(Appointment $appointment): array
    {
        $clinic = $appointment->clinic;

        if ($appointment->status !== 'scheduled' || ! $clinic->reminders_enabled) {
            return [];
        }

        $start = $appointment->starts_at->copy()->utc();
        $now = now()->utc();
        $byDay = [];

        foreach ($clinic->reminderHours() as $hours) {
            $local = $this->avoidNight($start->copy()->subHours($hours)->setTimezone($clinic->timezone));
            $utc = $local->copy()->utc();

            if ($utc->lessThanOrEqualTo($now) || $utc->greaterThanOrEqualTo($start)) {
                continue;
            }

            // One message per day is enough: keep the latest one of that day.
            $day = $local->toDateString();

            if (! isset($byDay[$day]) || $utc->greaterThan($byDay[$day])) {
                $byDay[$day] = $utc;
            }
        }

        $times = array_values($byDay);
        usort($times, fn (CarbonInterface $a, CarbonInterface $b): int => $a <=> $b);

        return $times;
    }

    private function avoidNight(CarbonInterface $local): CarbonInterface
    {
        if ($local->hour >= self::QUIET_FROM) {
            return $local->copy()->setTime(self::EVENING_HOUR, 0);
        }

        if ($local->hour < self::QUIET_UNTIL) {
            return $local->copy()->subDay()->setTime(self::EVENING_HOUR, 0);
        }

        return $local;
    }
}

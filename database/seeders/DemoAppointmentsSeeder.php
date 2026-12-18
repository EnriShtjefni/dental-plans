<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Services\Reminders\ReminderScheduler;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * A few appointments in the coming days for the demo clinic.
 */
class DemoAppointmentsSeeder extends Seeder
{
    public function run(ReminderScheduler $scheduler): void
    {
        $clinic = Clinic::where('name', 'Demo Dental Clinic Tirana')->first() ?? Clinic::firstOrFail();
        $today = CarbonImmutable::now($clinic->timezone)->startOfDay();
        $patients = $clinic->patients()->get()->keyBy('last_name');

        $appointments = [
            ['Rossi', 'Marco Rossi', '+39 333 123 4567', 'it', 1, '10:00', 60, 'Implant check'],
            ['Hastings', 'Jeremy Hastings', '+44 7700 900123', 'en', 2, '13:00', 90, 'Sinus lift'],
            [null, 'Elira Hoxha', '069 555 1234', 'sq', 2, '09:30', 30, 'Check-up'],
            [null, 'Anna Müller', '+49 151 2345 6789', 'de', 4, '16:00', 45, 'Cleaning'],
        ];

        foreach ($appointments as [$lastName, $name, $phone, $language, $inDays, $time, $minutes, $reason]) {
            [$hour, $minute] = array_map('intval', explode(':', $time));

            $appointment = $clinic->appointments()->create([
                'patient_id' => $lastName ? $patients->get($lastName)?->id : null,
                'name' => $name,
                'phone' => $phone,
                'language' => $language,
                'starts_at' => $today->addDays($inDays)->setTime($hour, $minute)->utc(),
                'duration_minutes' => $minutes,
                'reason' => $reason,
                'status' => 'scheduled',
            ]);

            $scheduler->schedule($appointment);
        }
    }
}

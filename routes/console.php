<?php

use Illuminate\Support\Facades\Schedule;

// Appointment reminders: checked every minute.
// Production needs the Laravel scheduler cron entry:
//   * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('reminders:send')->everyMinute()->withoutOverlapping();

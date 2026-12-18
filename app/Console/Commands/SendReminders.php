<?php

namespace App\Console\Commands;

use App\Services\Reminders\ReminderSender;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Send appointment reminders that are due';

    public function handle(ReminderSender $sender): int
    {
        $count = $sender->sendDue();

        if ($count) {
            $this->info("{$count} reminder(s) processed.");
        }

        return self::SUCCESS;
    }
}

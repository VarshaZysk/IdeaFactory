<?php

namespace App\Console\Commands;

use App\Support\DueReminders;
use Illuminate\Console\Command;

/**
 * Runs every morning at 9:00 (see routes/console.php) for ALL users.
 * The actual work is in app/Support/DueReminders.php.
 */
class SendDueDateReminders extends Command
{
    protected $signature = 'ideas:due-reminders';

    protected $description = 'Remind users about ideas that are due tomorrow or overdue';

    public function handle(DueReminders $reminders): int
    {
        $sent = $reminders->send();

        if ($sent === 0) {
            $this->info('No ideas are due. No reminders sent.');

            return self::SUCCESS;
        }

        $this->info("Sent reminders to {$sent} user(s).");

        return self::SUCCESS;
    }
}

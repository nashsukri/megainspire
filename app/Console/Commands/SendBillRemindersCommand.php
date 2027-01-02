<?php

namespace App\Console\Commands;

use App\Modules\Expenses\Actions\SendBillReminders;
use Illuminate\Console\Command;

class SendBillRemindersCommand extends Command
{
    protected $signature = 'inspireone:bill-reminders';

    protected $description = 'Remind people of their bills that are overdue or due soon (at most once a day each)';

    public function handle(SendBillReminders $send): int
    {
        $this->info($send->handle().' reminder(s) queued.');

        return self::SUCCESS;
    }
}

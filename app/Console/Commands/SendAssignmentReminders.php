<?php

namespace App\Console\Commands;

use App\Services\AssignmentReminderService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('assignments:send-reminders')]
#[Description('Remind students about assignments due within 24 hours that they have not submitted (FR-16)')]
class SendAssignmentReminders extends Command
{
    public function handle(AssignmentReminderService $reminders): int
    {
        $sent = $reminders->sendDueSoon();

        $this->info($sent === 1 ? '1 reminder sent.' : $sent.' reminders sent.');

        return self::SUCCESS;
    }
}

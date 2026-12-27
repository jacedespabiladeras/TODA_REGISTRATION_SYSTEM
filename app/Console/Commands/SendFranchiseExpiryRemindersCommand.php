<?php

namespace App\Console\Commands;

use App\Services\FranchiseExpirySmsService;
use Illuminate\Console\Command;

class SendFranchiseExpiryRemindersCommand extends Command
{
    protected $signature = 'toda:send-franchise-expiry-reminders {--dry-run : Preview eligible reminders without sending SMS or writing logs}';

    protected $description = 'Automatically check TODA franchise expiration dates (30, 7, and 1 day ahead) and send Semaphore SMS reminders.';

    public function handle(FranchiseExpirySmsService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = $service->processReminders(dryRun: $dryRun);

        if ($result['locked']) {
            $this->warn('Another franchise expiry reminder run is currently in progress. Skipping overlapping execution.');
            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->info('DRY RUN: Previewing eligible franchise expiration reminders (no SMS sent, no DB records written).');

            if ($result['candidates']->isEmpty()) {
                $this->line('No franchises match the 30-day, 7-day, or 1-day expiration schedule today.');
                return self::SUCCESS;
            }

            $rows = $result['candidates']->map(fn (array $item) => [
                $item['franchise']->franchise_number,
                $item['reminder_type'],
                $item['recipient_type'],
                $item['recipient_name'],
                $item['normalized_number'] ?? 'INVALID (' . ($item['raw_number'] ?: 'EMPTY') . ')',
                $item['target_expiration_date'],
            ])->all();

            $this->table(['Franchise #', 'Reminder', 'Role', 'Recipient', 'Number', 'Expiration'], $rows);
            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Franchise expiry check complete. Candidates: %d | Accepted/Queued: %d | Skipped: %d | Failed: %d | Duplicates prevented: %d',
            $result['total_candidates'],
            $result['sent_or_queued'],
            $result['skipped'],
            $result['failed'],
            $result['duplicates_prevented']
        ));

        if ($result['halted_for_credits']) {
            $this->warn('Insufficient Semaphore SMS credits detected. Remaining reminders were preserved as Skipped for automatic retry.');
        }

        return self::SUCCESS;
    }
}

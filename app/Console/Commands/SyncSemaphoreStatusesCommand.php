<?php

namespace App\Console\Commands;

use App\Models\FranchiseSmsNotification;
use App\Services\SemaphoreService;
use Illuminate\Console\Command;

class SyncSemaphoreStatusesCommand extends Command
{
    protected $signature = 'toda:sync-semaphore-statuses';

    protected $description = 'Poll Semaphore API v4 to update delivery status for queued or pending franchise SMS reminders.';

    public function handle(SemaphoreService $semaphore): int
    {
        if (!$semaphore->isConfigured()) {
            $this->warn('Semaphore API key is not configured. Cannot sync message statuses.');
            return self::SUCCESS;
        }

        $pendingLogs = FranchiseSmsNotification::whereIn('status', ['queued', 'pending'])
            ->whereNotNull('semaphore_message_id')
            ->orderBy('id')
            ->take(25)
            ->get();

        $updated = 0;

        foreach ($pendingLogs as $log) {
            $result = $semaphore->checkMessageStatus((string) $log->semaphore_message_id);
            if ($result['success'] && $result['status']) {
                $log->update([
                    'status' => $result['status'],
                    'error_message' => $result['error_message'],
                    'provider_response' => $result['provider_response'] ?? $log->provider_response,
                ]);
                $updated++;
            }
        }

        $this->info("Checked {$pendingLogs->count()} pending record(s); updated {$updated} status(es).");

        return self::SUCCESS;
    }
}

<?php

namespace App\Services;

use App\Models\Franchise;
use App\Models\FranchiseSmsNotification;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class FranchiseExpirySmsService
{
    public const REMINDER_OFFSETS = [
        30 => '30_days',
        7 => '7_days',
        1 => '1_day',
    ];

    public function __construct(private SemaphoreService $semaphore)
    {
    }

    /**
     * Collect all eligible reminder candidates for 30, 7, and 1 day(s) before expiration.
     */
    public function collectEligibleCandidates(?Carbon $referenceDate = null): Collection
    {
        $today = ($referenceDate ? $referenceDate->copy() : now('Asia/Manila'))->startOfDay();
        $candidates = collect();

        foreach (self::REMINDER_OFFSETS as $daysBefore => $reminderType) {
            $targetDate = $today->copy()->addDays($daysBefore)->toDateString();

            $franchises = Franchise::with(['operator', 'vehicle.driver'])
                ->where('status', 'active')
                ->whereDate('expiration_date', $targetDate)
                ->get();

            foreach ($franchises as $franchise) {
                $recipients = $this->resolveRecipients($franchise);
                foreach ($recipients as $recipient) {
                    $candidates->push([
                        'franchise' => $franchise,
                        'reminder_type' => $reminderType,
                        'days_before' => $daysBefore,
                        'target_expiration_date' => $targetDate,
                        'recipient_type' => $recipient['type'],
                        'recipient_id' => $recipient['id'],
                        'recipient_name' => $recipient['name'],
                        'raw_number' => $recipient['raw_number'],
                        'normalized_number' => $recipient['normalized_number'],
                        'message' => $this->buildMessage($recipient['name'], $franchise),
                    ]);
                }
            }
        }

        return $candidates;
    }

    /**
     * Process eligible franchise expiration reminders safely with locking, deduplication, and zero-credit protection.
     */
    public function processReminders(bool $dryRun = false, ?Carbon $referenceDate = null): array
    {
        $candidates = $this->collectEligibleCandidates($referenceDate);

        if ($dryRun) {
            return [
                'locked' => false,
                'dry_run' => true,
                'total_candidates' => $candidates->count(),
                'sent_or_queued' => 0,
                'skipped' => $candidates->count(),
                'failed' => 0,
                'duplicates_prevented' => 0,
                'halted_for_credits' => false,
                'candidates' => $candidates,
            ];
        }

        $lock = Cache::lock('toda:franchise-expiry-sms', 300);
        if (!$lock->get()) {
            return [
                'locked' => true,
                'dry_run' => false,
                'total_candidates' => 0,
                'sent_or_queued' => 0,
                'skipped' => 0,
                'failed' => 0,
                'duplicates_prevented' => 0,
                'halted_for_credits' => false,
                'candidates' => collect(),
            ];
        }

        try {
            return $this->dispatchCandidates($candidates);
        } finally {
            $lock->release();
        }
    }

    /**
     * Resolve all active Operator and Driver recipients associated with a franchise.
     *
     * @return array<int, array<string, mixed>>
     */
    public function resolveRecipients(Franchise $franchise): array
    {
        $recipients = [];
        $seenRecipients = [];
        $seenNumbers = [];

        $addRecipient = function (string $type, int $id, string $name, ?string $rawNumber) use (&$recipients, &$seenRecipients, &$seenNumbers): void {
            $recipientKey = "{$type}:{$id}";
            if (isset($seenRecipients[$recipientKey])) {
                return;
            }
            $seenRecipients[$recipientKey] = true;

            $normalized = $this->semaphore->normalizePhoneNumber($rawNumber);
            if ($normalized !== null) {
                if (isset($seenNumbers[$normalized])) {
                    return;
                }
                $seenNumbers[$normalized] = true;
            }

            $recipients[] = [
                'type' => $type,
                'id' => $id,
                'name' => $name,
                'raw_number' => $rawNumber,
                'normalized_number' => $normalized,
            ];
        };

        // 1. Associated active Operator
        $operator = $franchise->operator;
        if ($operator && $operator->status === 'active' && !$operator->trashed()) {
            $addRecipient(
                'operator',
                $operator->id,
                trim($operator->first_name . ' ' . $operator->last_name),
                $operator->contact_number
            );
        }

        // 2. Primary Vehicle's active Driver
        $primaryVehicle = $franchise->vehicle;
        if ($primaryVehicle && $primaryVehicle->status === 'active' && !$primaryVehicle->trashed()) {
            $primaryDriver = $primaryVehicle->driver;
            if ($primaryDriver && $primaryDriver->status === 'active' && !$primaryDriver->trashed()) {
                $addRecipient(
                    'driver',
                    $primaryDriver->id,
                    trim($primaryDriver->first_name . ' ' . $primaryDriver->last_name),
                    $primaryDriver->contact_number
                );
            }
        }

        // 3. Any additional active Vehicles linked to the same franchise_number with active Drivers
        $extraVehicles = Vehicle::with('driver')
            ->where('status', 'active')
            ->where('franchise_number', $franchise->franchise_number)
            ->when($primaryVehicle, fn ($q) => $q->where('id', '!=', $primaryVehicle->id))
            ->get();

        foreach ($extraVehicles as $vehicle) {
            $driver = $vehicle->driver;
            if ($driver && $driver->status === 'active' && !$driver->trashed()) {
                $addRecipient(
                    'driver',
                    $driver->id,
                    trim($driver->first_name . ' ' . $driver->last_name),
                    $driver->contact_number
                );
            }
        }

        return $recipients;
    }

    public function buildMessage(string $recipientName, Franchise $franchise): string
    {
        $expirationFormatted = Carbon::parse($franchise->expiration_date)->format('F d, Y');

        return "Dear {$recipientName}, your TODA franchise (No. {$franchise->franchise_number}) is approaching its expiration date on {$expirationFormatted}. Please visit the Sorsogon City Government Office for renewal. Thank you.";
    }

    private function dispatchCandidates(Collection $candidates): array
    {
        $sentOrQueued = 0;
        $skipped = 0;
        $failed = 0;
        $duplicatesPrevented = 0;
        $haltedForCredits = false;

        foreach ($candidates as $candidate) {
            $franchise = $candidate['franchise'];
            $normalizedNumber = $candidate['normalized_number'];

            if ($normalizedNumber === null) {
                $skipped++;
                continue;
            }

            $existing = FranchiseSmsNotification::where('franchise_id', $franchise->id)
                ->whereDate('target_expiration_date', $candidate['target_expiration_date'])
                ->where('reminder_type', $candidate['reminder_type'])
                ->where('recipient_number', $normalizedNumber)
                ->first();

            if ($existing && $existing->isFinalizedSuccess()) {
                $duplicatesPrevented++;
                continue;
            }

            $record = $this->acquireNotificationRecord($candidate, $normalizedNumber, $existing);
            if ($record === null) {
                $duplicatesPrevented++;
                continue;
            }

            if ($haltedForCredits) {
                $record->update([
                    'status' => 'skipped',
                    'error_message' => 'Skipped due to insufficient Semaphore SMS credits earlier in this run; will retry automatically when credits are available.',
                ]);
                $skipped++;
                continue;
            }

            $result = $this->semaphore->sendMessage($normalizedNumber, $candidate['message']);

            if ($result['insufficient_credits']) {
                $haltedForCredits = true;
            }

            $record->update([
                'message' => $candidate['message'],
                'semaphore_message_id' => $result['semaphore_message_id'],
                'status' => $result['status'],
                'error_message' => $result['error_message'],
                'provider_response' => $result['provider_response'],
                'sent_at' => in_array($result['status'], ['queued', 'pending', 'sent'], true) ? now() : null,
            ]);

            if (in_array($result['status'], ['queued', 'pending', 'sent'], true)) {
                $sentOrQueued++;
            } elseif ($result['status'] === 'skipped') {
                $skipped++;
            } else {
                $failed++;
            }
        }

        return [
            'locked' => false,
            'dry_run' => false,
            'total_candidates' => $candidates->count(),
            'sent_or_queued' => $sentOrQueued,
            'skipped' => $skipped,
            'failed' => $failed,
            'duplicates_prevented' => $duplicatesPrevented,
            'halted_for_credits' => $haltedForCredits,
            'candidates' => $candidates,
        ];
    }

    private function acquireNotificationRecord(
        array $candidate,
        string $normalizedNumber,
        ?FranchiseSmsNotification $existing
    ): ?FranchiseSmsNotification {
        if ($existing) {
            if (!$existing->isRetryable()) {
                return null;
            }

            return DB::transaction(function () use ($existing, $candidate) {
                $locked = FranchiseSmsNotification::whereKey($existing->id)->lockForUpdate()->first();
                if (!$locked || !$locked->isRetryable()) {
                    return null;
                }

                $locked->increment('retry_count');
                $locked->update([
                    'message' => $candidate['message'],
                    'status' => 'pending',
                    'error_message' => null,
                ]);

                return $locked->fresh();
            });
        }

        try {
            return DB::transaction(function () use ($candidate, $normalizedNumber) {
                return FranchiseSmsNotification::create([
                    'franchise_id' => $candidate['franchise']->id,
                    'recipient_type' => $candidate['recipient_type'],
                    'recipient_id' => $candidate['recipient_id'],
                    'recipient_name' => $candidate['recipient_name'],
                    'recipient_number' => $normalizedNumber,
                    'message' => $candidate['message'],
                    'reminder_type' => $candidate['reminder_type'],
                    'target_expiration_date' => $candidate['target_expiration_date'],
                    'status' => 'pending',
                ]);
            });
        } catch (QueryException $e) {
            // Unique constraint collision from concurrent run
            return null;
        }
    }
}

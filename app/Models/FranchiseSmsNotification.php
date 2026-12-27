<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FranchiseSmsNotification extends Model
{
    public const REMINDER_TYPES = [
        '30_days' => '30 Days Before Expiration',
        '7_days' => '7 Days Before Expiration',
        '1_day' => '1 Day Before Expiration',
    ];

    public const STATUSES = [
        'skipped' => 'Skipped',
        'queued' => 'Queued',
        'pending' => 'Pending',
        'sent' => 'Sent',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ];

    protected $fillable = [
        'franchise_id',
        'recipient_type',
        'recipient_id',
        'recipient_name',
        'recipient_number',
        'message',
        'reminder_type',
        'target_expiration_date',
        'semaphore_message_id',
        'status',
        'error_message',
        'provider_response',
        'retry_count',
        'sent_at',
    ];

    protected $casts = [
        'target_expiration_date' => 'date',
        'provider_response' => 'array',
        'retry_count' => 'integer',
        'sent_at' => 'datetime',
    ];

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class)->withTrashed();
    }

    public function getReminderTypeLabelAttribute(): string
    {
        return self::REMINDER_TYPES[$this->reminder_type] ?? $this->reminder_type;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function isFinalizedSuccess(): bool
    {
        return in_array($this->status, ['queued', 'pending', 'sent'], true);
    }

    public function isRetryable(): bool
    {
        return in_array($this->status, ['skipped', 'failed', 'refunded'], true);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Franchise extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'franchise_number',
        'operator_id',
        'vehicle_id',
        'franchise_date',
        'expiration_date',
        'status',
        'processed_by',
    ];

    protected $casts = [
        'franchise_date' => 'date',
        'expiration_date' => 'date',
    ];

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(FranchiseRenewal::class)->orderBy('id', 'desc');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function mtopApplications(): HasMany
    {
        return $this->hasMany(MtopApplication::class)->orderByDesc('id');
    }

    public function mtopPermits(): HasMany
    {
        return $this->hasMany(MtopPermit::class)->orderByDesc('id');
    }

    /**
     * Get the name of the staff/admin who processed the franchise or latest renewal.
     * Displays 'Not Recorded' if no processor is recorded.
     */
    public function getProcessorNameAttribute(): string
    {
        // 1. If franchise has renewals, check the latest renewal's processor
        $latestRenewal = $this->renewals->first();
        if ($latestRenewal && $latestRenewal->processedBy) {
            return $latestRenewal->processedBy->name;
        }

        // 2. Otherwise check the franchise's recorded processor
        if ($this->processedBy) {
            return $this->processedBy->name;
        }

        // 3. Fallback for legacy records without recorded processor
        return 'Not Recorded';
    }

    /**
     * Get dynamically calculated status based on expiration date.
     * Matches DashboardController logic.
     */
    public function getCalculatedStatusAttribute(): string
    {
        if ($this->status === 'cancelled') {
            return 'Cancelled';
        }

        if ($this->status === 'expired') {
            return 'Inactive';
        }

        if (!$this->expiration_date) {
            return ucfirst($this->status);
        }

        $today = now()->startOfDay();
        $expiration = Carbon::parse($this->expiration_date)->startOfDay();

        if ($expiration->lt($today)) {
            return 'Inactive';
        }

        if ($today->diffInDays($expiration, false) <= 30) {
            return 'Expiring';
        }

        return 'Active';
    }

    /**
     * Get days remaining until expiration.
     */
    public function getDaysRemainingAttribute(): ?int
    {
        if (!$this->expiration_date) {
            return null;
        }

        $today = now()->startOfDay();
        $expiration = Carbon::parse($this->expiration_date)->startOfDay();

        return (int) $today->diffInDays($expiration, false);
    }

    /**
     * Get CSS badge style for status.
     */
    public function getStatusBadgeStyleAttribute(): string
    {
        $status = $this->calculated_status;

        return match ($status) {
            'Active' => 'background-color: #d1e7dd; color: #0f5132;',
            'Expiring' => 'background-color: #fff3cd; color: #664d03;',
            'Inactive', 'Expired' => 'background-color: #f8d7da; color: #842029;',
            'Cancelled' => 'background-color: #e2e3e5; color: #383d41;',
            default => 'background-color: #e2e3e5; color: #383d41;',
        };
    }
}
<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MtopApplication extends Model
{
    protected $fillable = [
        'application_number',
        'operator_id',
        'driver_id',
        'vehicle_id',
        'franchise_id',
        'previous_mtop_application_id',
        'is_operator_driver',
        'operator_name',
        'operator_birthdate',
        'operator_gender',
        'operator_address',
        'operator_barangay',
        'operator_contact_number',
        'toda_association',
        'driver_name',
        'driver_license_number',
        'driver_contact_number',
        'driver_address',
        'plate_number',
        'body_number',
        'make_model',
        'year_model',
        'engine_number',
        'chassis_number',
        'or_number',
        'cr_number',
        'insurance_expiration',
        'franchise_number',
        'mtop_number',
        'operating_zone',
        'date_issued',
        'expiration_date',
        'application_type',
        'status',
        'submitted_by',
        'reviewed_by',
        'reviewed_at',
        'approved_at',
        'rejected_at',
        'review_remarks',
    ];

    protected $casts = [
        'is_operator_driver' => 'boolean',
        'operator_birthdate' => 'date',
        'insurance_expiration' => 'date',
        'date_issued' => 'date',
        'expiration_date' => 'date',
        'reviewed_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    public function previousApplication(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_mtop_application_id');
    }

    public function permit(): HasOne
    {
        return $this->hasOne(MtopPermit::class, 'mtop_application_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(MtopDocument::class, 'mtop_application_id');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Dynamically compute the permit validity status for this individual record.
     */
    public function getValidityStatusAttribute(): string
    {
        if ($this->status === 'pending') {
            return 'Pending';
        }

        if ($this->status === 'rejected') {
            return 'Rejected';
        }

        if (!$this->expiration_date) {
            return 'Active';
        }

        $today = now()->startOfDay();
        $expiration = Carbon::parse($this->expiration_date)->startOfDay();
        $daysRemaining = (int) $today->diffInDays($expiration, false);

        if ($daysRemaining < 0) {
            return 'Expired';
        }

        if ($daysRemaining <= 30) {
            return 'Expiring Soon';
        }

        return 'Active';
    }

    public function getRemainingDaysAttribute(): ?int
    {
        if (!$this->expiration_date) {
            return null;
        }

        $today = now()->startOfDay();
        $expiration = Carbon::parse($this->expiration_date)->startOfDay();

        return (int) $today->diffInDays($expiration, false);
    }

    public static function badgeStyleForStatus(string $status): string
    {
        return match ($status) {
            'Active' => 'background-color: #d1e7dd; color: #0f5132;',
            'Expiring Soon' => 'background-color: #fff3cd; color: #664d03;',
            'Expired', 'Rejected' => 'background-color: #f8d7da; color: #842029;',
            'Pending' => 'background-color: #cfe2ff; color: #084298;',
            default => 'background-color: #e2e8f0; color: #475569;',
        };
    }

    public static function generateApplicationNumber(): string
    {
        $year = now()->year;
        $prefix = "MTOP-APP-{$year}-";
        $latest = self::where('application_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest->application_number, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public static function generateMtopNumber(): string
    {
        $year = now()->year;
        $prefix = "MTOP-{$year}-";
        $latest = self::where('mtop_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest->mtop_number, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}


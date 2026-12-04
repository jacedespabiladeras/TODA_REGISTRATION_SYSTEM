<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MtopPermit extends Model
{
    protected $fillable = [
        'mtop_application_id',
        'operator_id',
        'driver_id',
        'vehicle_id',
        'franchise_id',
        'mtop_number',
        'franchise_number',
        'operating_zone',
        'date_issued',
        'expiration_date',
        'permit_type',
        'status',
        'registered_by',
        'registered_at',
    ];

    protected $casts = [
        'date_issued' => 'date',
        'expiration_date' => 'date',
        'registered_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(MtopApplication::class, 'mtop_application_id');
    }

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

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function getValidityStatusAttribute(): string
    {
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
}


<?php

namespace App\Models;

use App\Models\Traits\HasMtopStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    use HasMtopStatus, SoftDeletes;

    protected $fillable = [
        'driver_id',
        'driver_id_number',
        'toda_association',
        'first_name',
        'middle_name',
        'last_name',
        'address',
        'contact_number',
        'license_number',
        'license_expiration',
        'status',
    ];

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class);
    }

    public function mtopApplications()
    {
        return $this->hasMany(MtopApplication::class)->orderByDesc('id');
    }

    public function mtopPermits()
    {
        return $this->hasMany(MtopPermit::class)->orderByDesc('id');
    }
}
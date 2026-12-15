<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'vehicle_id',
        'plate_number',
        'body_number',
        'franchise_number',
        'lto_number',
        'or_number',
        'cr_number',
        'make',
        'model',
        'year_model',
        'color',
        'motor_number',
        'chassis_number',
        'vehicle_type',
        'registration_expiration',
        'insurance_expiration',
        'status',
        'driver_id',
        'operator_id',
    ];

    protected $casts = [
        'registration_expiration' => 'date',
        'insurance_expiration' => 'date',
    ];

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    public function operator()
    {
        return $this->belongsTo(Operator::class);
    }

    public function franchises()
    {
        return $this->hasMany(Franchise::class);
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
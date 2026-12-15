<?php

namespace App\Models;

use App\Models\Traits\HasMtopStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Operator extends Model
{
    use HasMtopStatus, SoftDeletes;

    protected $fillable = [
        'operator_id',
        'toda_association',
        'first_name',
        'middle_name',
        'last_name',
        'birthdate',
        'gender',
        'address',
        'barangay',
        'contact_number',
        'email',
        'status',
    ];

    protected $casts = [
        'birthdate' => 'date',
    ];

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class);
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
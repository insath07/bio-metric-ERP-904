<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_no', 'name', 'department', 'position', 'email', 'phone',
        'contact_details', 'date_joined', 'status', 'biometric_type',
        'biometric_template_code', 'biometric_status', 'device_code',
        'biometric_registered_at',
    ];

    protected $casts = [
        'date_joined' => 'date',
        'biometric_registered_at' => 'datetime',
    ];

    public function biometricData(): HasOne
    {
        return $this->hasOne(BiometricData::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(EmployeeDevice::class);
    }

    public function activeDevice(): HasOne
    {
        return $this->hasOne(EmployeeDevice::class)
            ->where('status', 'active')
            ->where('biometric_enabled', true)
            ->latestOfMany();
    }

    public function biometricEnrollmentSessions(): HasMany
    {
        return $this->hasMany(BiometricEnrollmentSession::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }
}

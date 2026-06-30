<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BiometricLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'user_id',
        'qr_session_id',
        'enrollment_session_id',
        'attendance_id',
        'biometric_verified',
        'device_id',
        'device_name',
        'platform',
        'biometric_type',
        'ip_address',
        'user_agent',
        'latitude',
        'longitude',
        'status',
        'message',
    ];

    protected $casts = [
        'biometric_verified' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function qrSession(): BelongsTo
    {
        return $this->belongsTo(QrAttendanceSession::class, 'qr_session_id');
    }

    public function enrollmentSession(): BelongsTo
    {
        return $this->belongsTo(BiometricEnrollmentSession::class, 'enrollment_session_id');
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }
}

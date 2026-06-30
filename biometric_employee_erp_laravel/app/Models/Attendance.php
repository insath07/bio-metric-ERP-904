<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id', 'attendance_date', 'check_in_time', 'check_out_time',
        'working_minutes', 'status', 'method', 'device_name', 'notes',
        'qr_session_id', 'biometric_verified', 'device_id', 'platform',
        'latitude', 'longitude',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'check_in_time' => 'datetime',
        'check_out_time' => 'datetime',
        'biometric_verified' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function qrSession(): BelongsTo
    {
        return $this->belongsTo(QrAttendanceSession::class, 'qr_session_id');
    }

    public function biometricLogs(): HasMany
    {
        return $this->hasMany(BiometricLog::class);
    }

    public function getWorkingHoursAttribute(): string
    {
        $minutes = (int) $this->working_minutes;
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return sprintf('%02dh %02dm', $hours, $mins);
    }
}

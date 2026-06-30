<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QrAttendanceSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'token',
        'attendance_type',
        'expires_at',
        'status',
        'used_by',
        'used_at',
        'created_by',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function usedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'used_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'qr_session_id');
    }

    public function biometricLogs(): HasMany
    {
        return $this->hasMany(BiometricLog::class, 'qr_session_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return $this->status === 'active'
            && ! $this->used_at
            && ! $this->used_by
            && ! $this->isExpired();
    }
}

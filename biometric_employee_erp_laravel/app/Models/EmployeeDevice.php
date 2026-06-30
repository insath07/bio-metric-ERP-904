<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'user_id',
        'device_code',
        'device_id',
        'device_name',
        'platform',
        'biometric_type',
        'biometric_enabled',
        'status',
        'registered_at',
        'last_used_at',
    ];

    protected $casts = [
        'biometric_enabled' => 'boolean',
        'registered_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BiometricData extends Model
{
    use HasFactory;

    protected $table = 'biometric_data';

    protected $fillable = [
        'employee_id', 'biometric_type', 'biometric_template', 'device_code', 'registered_at',
    ];

    protected $casts = [
        'registered_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}

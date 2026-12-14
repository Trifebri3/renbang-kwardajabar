<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'type',
    'level',
    'method',
    'path',
    'status_code',
    'duration_ms',
    'memory_mb',
    'ip_address',
    'user_agent',
    'user_id',
    'message',
    'context',
    'created_at',
])]
class SystemTelemetryLog extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'duration_ms' => 'integer',
            'memory_mb' => 'float',
            'context' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

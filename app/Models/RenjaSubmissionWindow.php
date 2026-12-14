<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'periode_id',
    'tahun',
    'is_open',
    'deadline_at',
    'catatan',
    'opened_by',
])]
class RenjaSubmissionWindow extends Model
{
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'is_open' => 'boolean',
            'deadline_at' => 'datetime',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function isCurrentlyOpen(): bool
    {
        if (! $this->is_open) {
            return false;
        }

        if ($this->deadline_at !== null && now()->gt($this->deadline_at)) {
            return false;
        }

        return true;
    }
}

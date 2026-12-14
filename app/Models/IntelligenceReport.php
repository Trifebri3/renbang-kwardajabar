<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'periode_id',
    'tahun',
    'judul',
    'ai_provider',
    'raw_snapshot',
    'executive_summary',
    'strategic_achievement',
    'financial_performance',
    'program_performance',
    'challenges_findings',
    'strategic_recommendations',
    'next_year_planning',
    'cross_program_analysis',
    'trend_analysis',
    'status',
    'catatan_validasi',
    'created_by',
    'reviewed_by',
    'reviewed_at',
    'approved_by',
    'approved_at',
])]
class IntelligenceReport extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'raw_snapshot' => 'array',
            'cross_program_analysis' => 'array',
            'trend_analysis' => 'array',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

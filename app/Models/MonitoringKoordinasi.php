<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'periode_id',
    'tahun',
    'bidang_id',
    'rencana_program_id',
    'rencana_kegiatan_id',
    'kendala',
    'catatan_koordinasi',
    'tindak_lanjut',
    'pic',
    'batas_waktu',
    'status',
    'created_by',
])]
class MonitoringKoordinasi extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'batas_waktu' => 'date:Y-m-d',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(RencanaProgram::class, 'rencana_program_id');
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(RencanaKegiatan::class, 'rencana_kegiatan_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

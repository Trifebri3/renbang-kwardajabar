<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'rencana_program_id',
    'nama_kegiatan',
    'waktu',
    'lokasi',
    'wilayah',
    'peserta',
    'capaian_peserta',
    'output',
    'outcome',
    'anggaran_usulan',
    'bantuan_nphd',
    'realisasi_serap',
    'progres',
    'catatan_belanja',
    'status',
])]
class RencanaKegiatan extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'anggaran_usulan' => 'integer',
            'bantuan_nphd' => 'integer',
            'realisasi_serap' => 'integer',
            'progres' => 'integer',
            'capaian_peserta' => 'integer',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(RencanaProgram::class, 'rencana_program_id');
    }
}

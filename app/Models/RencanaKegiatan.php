<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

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
    'dokumentasi_path',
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

    protected $appends = [
        'dokumentasi_url',
    ];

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

    protected function dokumentasiUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->dokumentasi_path ? Storage::disk('public')->url($this->dokumentasi_path) : null,
        );
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(RencanaProgram::class, 'rencana_program_id');
    }
}

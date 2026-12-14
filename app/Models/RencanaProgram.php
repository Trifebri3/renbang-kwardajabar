<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'periode_id',
    'bidang_id',
    'tahun',
    'kode',
    'nama_program',
    'latar_belakang',
    'penanggung_jawab',
    'sumber_dana',
    'status',
])]
class RencanaProgram extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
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

    public function kegiatans(): HasMany
    {
        return $this->hasMany(RencanaKegiatan::class)->orderBy('id');
    }
}

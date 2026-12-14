<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kwarcab_form_id',
    'tahun',
    'kwarcab_nama',
    'nama_pengisi',
    'jabatan_pengisi',
    'email_pengisi',
    'answers',
    'gudep_count',
    'kegiatan_count',
    'anggaran_cabang',
    'realisasi_cabang',
    'progres_persen',
    'email_sent_at',
    'ip_address',
])]
class KwarcabSubmission extends Model
{
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'answers' => 'array',
            'gudep_count' => 'integer',
            'kegiatan_count' => 'integer',
            'anggaran_cabang' => 'integer',
            'realisasi_cabang' => 'integer',
            'progres_persen' => 'integer',
            'email_sent_at' => 'datetime',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(KwarcabForm::class, 'kwarcab_form_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'periode_id',
    'tahun',
    'judul',
    'subjudul',
    'instansi',
    'nomor_dokumen',
    'kota',
    'tanggal_terbit',
    'penandatangan_nama',
    'penandatangan_jabatan',
    'ai_provider',
    'focus_note',
    'raw_snapshot',
    'kata_pengantar',
    'executive_summary',
    'bab1_pendahuluan',
    'bab2_gambaran_umum',
    'bab3_capaian_kinerja',
    'bab4_realisasi_anggaran',
    'bab5_rekapitulasi',
    'bab6_permasalahan',
    'bab7_kesimpulan',
    'rekomendasi_items',
    'sections_config',
    'cover_image_path',
    'border_image_path',
    'primary_color',
    'accent_color',
    'status',
    'created_by',
    'updated_by',
    'approved_by',
    'approved_at',
])]
class MonevFinalReport extends Model
{
    use HasFactory;

    protected $appends = [
        'cover_image_url',
        'border_image_url',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'raw_snapshot' => 'array',
            'rekomendasi_items' => 'array',
            'sections_config' => 'array',
            'approved_at' => 'datetime',
        ];
    }

    protected function coverImageUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->cover_image_path ? Storage::disk('public')->url($this->cover_image_path) : null,
        );
    }

    protected function borderImageUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->border_image_path ? Storage::disk('public')->url($this->border_image_path) : null,
        );
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}

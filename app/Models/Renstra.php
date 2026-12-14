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
    'judul',
    'visi',
    'tagline',
    'misi',
    'tujuan',
    'sasaran_strategis',
    'isu_strategis',
    'pilar_strategi',
    'roadmap_data',
    'dokumen_path',
])]
class Renstra extends Model
{
    use HasFactory;

    protected $appends = [
        'dokumen_url',
    ];

    protected function casts(): array
    {
        return [
            'misi' => 'array',
            'tujuan' => 'array',
            'sasaran_strategis' => 'array',
            'isu_strategis' => 'array',
            'pilar_strategi' => 'array',
            'roadmap_data' => 'array',
        ];
    }

    protected function dokumenUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->dokumen_path ? Storage::disk('public')->url($this->dokumen_path) : null,
        );
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'periode_id',
    'user_id',
    'kode',
    'nama',
    'singkatan',
    'waka_bidang',
    'penanggung_jawab',
    'email',
    'telepon',
    'deskripsi',
    'warna',
    'banner_path',
    'logo_path',
    'is_active',
])]
class Bidang extends Model
{
    use HasFactory;

    protected $appends = [
        'banner_url',
        'logo_url',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected function bannerUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->banner_path ? Storage::disk('public')->url($this->banner_path) : null,
        );
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null,
        );
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subBidangs(): HasMany
    {
        return $this->hasMany(SubBidang::class)->orderBy('urutan')->orderBy('id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(BidangMember::class)->orderBy('urutan')->orderBy('id');
    }
}

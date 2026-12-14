<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'nama',
    'tahun_mulai',
    'tahun_selesai',
    'ketua_kwarda',
    'sk_nomor',
    'keterangan',
    'is_active',
])]
class Periode extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tahun_mulai' => 'integer',
            'tahun_selesai' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function renstra(): HasOne
    {
        return $this->hasOne(Renstra::class);
    }

    public function bidangs(): HasMany
    {
        return $this->hasMany(Bidang::class)->orderBy('id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'bidang_id',
    'kode',
    'nama',
    'deskripsi',
    'urutan',
])]
class SubBidang extends Model
{
    use HasFactory;

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(BidangMember::class)->orderBy('urutan')->orderBy('id');
    }
}

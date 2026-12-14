<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'periode_id',
    'tahun',
    'slug',
    'judul',
    'deskripsi',
    'kategori',
    'fields',
    'is_active',
    'send_email_copy',
    'created_by',
])]
class KwarcabForm extends Model
{
    /**
     * Official 27 Kabupaten/Kota in West Java matching GeoJSON feature names.
     *
     * @var list<string>
     */
    public const KWARCAB_LIST = [
        'Kabupaten Bandung',
        'Kabupaten Bandung Barat',
        'Kabupaten Bekasi',
        'Kabupaten Bogor',
        'Kabupaten Ciamis',
        'Kabupaten Cianjur',
        'Kabupaten Cirebon',
        'Kabupaten Garut',
        'Kabupaten Indramayu',
        'Kabupaten Karawang',
        'Kabupaten Kuningan',
        'Kabupaten Majalengka',
        'Kabupaten Pangandaran',
        'Kabupaten Purwakarta',
        'Kabupaten Subang',
        'Kabupaten Sukabumi',
        'Kabupaten Sumedang',
        'Kabupaten Tasikmalaya',
        'Kota Bandung',
        'Kota Banjar',
        'Kota Bekasi',
        'Kota Bogor',
        'Kota Cimahi',
        'Kota Cirebon',
        'Kota Depok',
        'Kota Sukabumi',
        'Kota Tasikmalaya',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'fields' => 'array',
            'is_active' => 'boolean',
            'send_email_copy' => 'boolean',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(KwarcabSubmission::class)->latest('id');
    }
}

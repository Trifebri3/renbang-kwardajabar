<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Periode;
use App\Models\RencanaProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicMapGeoResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_map_auto_detects_multiple_abbreviated_jabar_locations(): void
    {
        $periode = Periode::create([
            'nama' => 'Masa Bakti 2025–2030',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2030,
            'is_active' => true,
        ]);

        $bidang = Bidang::create([
            'periode_id' => $periode->id,
            'kode' => 'ABDIMAS',
            'nama' => 'Bidang Pengabdian Masyarakat',
            'is_active' => true,
        ]);

        $prog = RencanaProgram::create([
            'periode_id' => $periode->id,
            'bidang_id' => $bidang->id,
            'tahun' => 2026,
            'kode' => 'NPHD-V-ABDIMAS',
            'nama_program' => 'Pramuka SIGAP',
            'sumber_dana' => 'NPHD',
            'status' => 'Ditetapkan',
        ]);

        $prog->kegiatans()->create([
            'nama_kegiatan' => 'Aksi Tanggap Bencana Regional',
            'wilayah' => 'KBB, Kab. Bandung, Tasikmalaya, Ciamis, Bekasi, Karawang, Subang, Cirebon, Purwakarta, Indramayu, Kota Banjar',
            'lokasi' => 'Titik Posko Wilayah Jabar',
            'bantuan_nphd' => 150_000_000,
            'status' => 'Ditetapkan',
        ]);

        $res = $this->getJson('/api/public/map-locations?year=2026')->assertOk();

        $regencies = collect($res->json('data'))->pluck('regency')->all();

        $expected = [
            'Kabupaten Bandung Barat',
            'Kabupaten Bandung',
            'Kabupaten Tasikmalaya',
            'Kabupaten Ciamis',
            'Kabupaten Bekasi',
            'Kabupaten Karawang',
            'Kabupaten Subang',
            'Kabupaten Cirebon',
            'Kabupaten Purwakarta',
            'Kabupaten Indramayu',
            'Kota Banjar',
        ];

        $this->assertCount(11, $regencies);
        foreach ($expected as $name) {
            $this->assertContains($name, $regencies);
        }
    }
}

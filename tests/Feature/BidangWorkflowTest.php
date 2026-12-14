<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Bidang;
use App\Models\Periode;
use App\Models\RencanaProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BidangWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_bidang_user_can_view_and_update_only_their_own_kegiatan(): void
    {
        $periode = Periode::create([
            'nama' => 'Masa Bakti 2025–2030',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2030,
            'is_active' => true,
        ]);

        $bidangUser = User::factory()->create(['role' => UserRole::Bidang]);
        $otherUser = User::factory()->create(['role' => UserRole::Bidang]);

        $myBidang = Bidang::create([
            'periode_id' => $periode->id,
            'user_id' => $bidangUser->id,
            'kode' => 'ORG',
            'nama' => 'Bidang Organisasi dan Kelembagaan',
            'is_active' => true,
        ]);

        $otherBidang = Bidang::create([
            'periode_id' => $periode->id,
            'user_id' => $otherUser->id,
            'kode' => 'KERMA',
            'nama' => 'Bidang Kerjasama',
            'is_active' => true,
        ]);

        $myProgram = RencanaProgram::create([
            'periode_id' => $periode->id,
            'bidang_id' => $myBidang->id,
            'tahun' => 2026,
            'kode' => 'NPHD-I-ORG',
            'nama_program' => 'I. Organisasi',
            'status' => 'Ditetapkan',
        ]);

        $myKegiatan = $myProgram->kegiatans()->create([
            'nama_kegiatan' => 'B. Rapat Kerja Daerah',
            'bantuan_nphd' => 100_000_000,
            'status' => 'Ditetapkan',
        ]);

        $otherProgram = RencanaProgram::create([
            'periode_id' => $periode->id,
            'bidang_id' => $otherBidang->id,
            'tahun' => 2026,
            'kode' => 'NPHD-VI-KERMA',
            'nama_program' => 'VI. Kerjasama',
            'status' => 'Ditetapkan',
        ]);

        $otherKegiatan = $otherProgram->kegiatans()->create([
            'nama_kegiatan' => 'A. Evaluasi Kerjasama',
            'bantuan_nphd' => 67_075_000,
            'status' => 'Ditetapkan',
        ]);

        Sanctum::actingAs($bidangUser);

        $this->getJson('/api/bidang/dashboard?tahun=2026')
            ->assertOk()
            ->assertJsonPath('bidang.kode', 'ORG')
            ->assertJsonCount(1, 'programs')
            ->assertJsonPath('programs.0.kegiatans.0.id', $myKegiatan->id);

        $this->postJson("/api/bidang/kegiatan/{$myKegiatan->id}", [
            'waktu' => '21 Mei 2026',
            'lokasi' => 'Sekretariat Kwarda Jabar',
            'wilayah' => 'Kota Bandung',
            'peserta' => '399 orang',
            'realisasi_serap' => 95_000_000,
            'progres' => 100,
            'capaian_peserta' => 399,
            'output' => 'Terlaksananya Rakerda 2026',
            'outcome' => 'Program kerja 2026 ditetapkan bersama 27 Kwarcab',
        ])->assertOk();

        $this->assertDatabaseHas('rencana_kegiatans', [
            'id' => $myKegiatan->id,
            'realisasi_serap' => 95_000_000,
            'progres' => 100,
            'capaian_peserta' => 399,
            'output' => 'Terlaksananya Rakerda 2026',
            'status' => 'Selesai',
        ]);

        $this->postJson("/api/bidang/kegiatan/{$otherKegiatan->id}", [
            'realisasi_serap' => 10_000_000,
            'progres' => 50,
            'capaian_peserta' => 20,
        ])->assertForbidden();
    }
}

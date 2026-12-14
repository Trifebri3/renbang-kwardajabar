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

    public function test_bidang_renja_submission_respects_super_admin_window_deadline_and_acc_lock(): void
    {
        $periode = Periode::create([
            'nama' => 'Masa Bakti 2025–2030',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2030,
            'is_active' => true,
        ]);

        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $bidangUser = User::factory()->create(['role' => UserRole::Bidang]);

        $bidang = Bidang::create([
            'periode_id' => $periode->id,
            'user_id' => $bidangUser->id,
            'kode' => 'BINAMUDA',
            'nama' => 'Bidang Pembinaan Anggota Muda',
            'is_active' => true,
        ]);

        // 1. Window closed -> Bidang blocked
        Sanctum::actingAs($bidangUser);
        $this->postJson('/api/bidang/perencanaan/program', [
            'tahun' => 2027,
            'nama_program' => 'Program Raimuna Daerah',
            'nama_kegiatan' => 'Raimuna Jabar 2027',
            'anggaran_usulan' => 150_000_000,
        ])->assertStatus(422);

        // 2. Super Admin opens window with future deadline
        Sanctum::actingAs($superAdmin);
        $this->postJson('/api/super-admin/perencanaan/renja-window', [
            'periode_id' => $periode->id,
            'tahun' => 2027,
            'is_open' => true,
            'deadline_at' => now()->addDays(7)->toDateTimeString(),
            'catatan' => 'Silakan ajukan Renja 2027.',
        ])->assertOk();

        // 3. Bidang submits Program + Kegiatan
        Sanctum::actingAs($bidangUser);
        $createRes = $this->postJson('/api/bidang/perencanaan/program', [
            'tahun' => 2027,
            'nama_program' => 'Program Raimuna Daerah',
            'penanggung_jawab' => 'Waka Binamuda',
            'nama_kegiatan' => 'Persiapan Raimuna Jabar 2027',
            'waktu' => 'Juli 2027',
            'lokasi' => 'Bumi Perkemahan Kiara Payung',
            'wilayah' => 'Kabupaten Sumedang',
            'peserta' => '500 orang',
            'output' => 'Terlaksananya rapat persiapan',
            'outcome' => 'Kesiapan panitia 100%',
            'anggaran_usulan' => 150_000_000,
        ])->assertCreated();

        $programId = $createRes->json('data.id');
        $kegiatanId = $createRes->json('data.kegiatans.0.id');

        // 4. Bidang can add & edit perencanaan while Direncanakan
        $this->postJson("/api/bidang/perencanaan/program/{$programId}/kegiatan", [
            'nama_kegiatan' => 'Pelaksanaan Raimuna Jabar 2027',
            'anggaran_usulan' => 250_000_000,
        ])->assertCreated();

        // 5. Bidang cannot submit Isi Laporan before ACC
        $this->postJson("/api/bidang/kegiatan/{$kegiatanId}", [
            'realisasi_serap' => 10_000_000,
            'progres' => 20,
            'capaian_peserta' => 50,
        ])->assertStatus(422);

        // 6. Super Admin ACCs program -> status Ditetapkan
        Sanctum::actingAs($superAdmin);
        $this->postJson("/api/super-admin/perencanaan/program/{$programId}/tetapkan")
            ->assertOk();

        $this->assertDatabaseHas('rencana_programs', [
            'id' => $programId,
            'status' => 'Ditetapkan',
        ]);

        // 7. After ACC, Bidang is locked from editing planning
        Sanctum::actingAs($bidangUser);
        $this->putJson("/api/bidang/perencanaan/program/{$programId}", [
            'nama_program' => 'Ubah Nama Setelah ACC',
        ])->assertStatus(422);

        $this->postJson("/api/bidang/perencanaan/program/{$programId}/kegiatan", [
            'nama_kegiatan' => 'Tambah Setelah ACC',
            'anggaran_usulan' => 10_000_000,
        ])->assertStatus(422);

        $this->deleteJson("/api/bidang/perencanaan/kegiatan/{$kegiatanId}")
            ->assertStatus(422);

        // 8. After ACC, Bidang CAN submit Isi Laporan
        $this->postJson("/api/bidang/kegiatan/{$kegiatanId}", [
            'realisasi_serap' => 100_000_000,
            'progres' => 80,
            'capaian_peserta' => 450,
            'output' => 'Raimuna berjalan lancar',
        ])->assertOk();

        // 9. Past deadline blocks new submissions
        Sanctum::actingAs($superAdmin);
        $this->postJson('/api/super-admin/perencanaan/renja-window', [
            'periode_id' => $periode->id,
            'tahun' => 2027,
            'is_open' => true,
            'deadline_at' => now()->subMinute()->toDateTimeString(),
        ])->assertOk();

        Sanctum::actingAs($bidangUser);
        $this->postJson('/api/bidang/perencanaan/program', [
            'tahun' => 2027,
            'nama_program' => 'Program Terlambat',
        ])->assertStatus(422);
    }
}

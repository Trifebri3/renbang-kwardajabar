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

class MonevFinalReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_generate_intervene_regenerate_approve_and_export_monev_final_report(): void
    {
        $periode = Periode::create([
            'nama' => 'Masa Bakti 2025–2030',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2030,
            'is_active' => true,
        ]);

        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $bidang = Bidang::create([
            'periode_id' => $periode->id,
            'kode' => 'ORG',
            'nama' => 'Bidang Organisasi dan Kelembagaan',
            'is_active' => true,
        ]);

        $prog = RencanaProgram::create([
            'periode_id' => $periode->id,
            'bidang_id' => $bidang->id,
            'tahun' => 2026,
            'kode' => 'NPHD-I-ORG',
            'nama_program' => 'I. Organisasi',
            'status' => 'Ditetapkan',
        ]);

        $prog->kegiatans()->create([
            'nama_kegiatan' => 'Rakerda 2026',
            'bantuan_nphd' => 100_000_000,
            'realisasi_serap' => 75_000_000,
            'progres' => 80,
            'output' => 'Program kerja 2026 disahkan',
            'outcome' => 'Keselarasan kerja 27 Kwarcab',
            'status' => 'Berjalan',
        ]);

        Sanctum::actingAs($superAdmin);

        // 1. Generate Draft
        $genRes = $this->postJson('/api/super-admin/laporan-akhir/generate', [
            'tahun' => 2026,
            'focus_note' => 'Fokus efektivitas anggaran',
        ])->assertCreated();

        $reportId = $genRes->json('data.id');
        $this->assertNotEmpty($genRes->json('data.bab3_capaian_kinerja'));
        $this->assertNotEmpty($genRes->json('data.rekomendasi_items'));

        // 2. Flexible Human Intervention (edit judul, bab, rekomendasi, sections_config)
        $this->putJson("/api/super-admin/laporan-akhir/{$reportId}", [
            'judul' => 'LAPORAN MONITORING DAN EVALUASI KWARDA JABAR',
            'bab3_capaian_kinerja' => 'Teks hasil intervensi manual oleh Tim Renbang.',
            'primary_color' => '#1B4332',
            'accent_color' => '#C59B27',
            'sections_config' => [
                'show_cover' => true,
                'show_lampiran' => false,
            ],
        ])->assertOk()
            ->assertJsonPath('data.bab3_capaian_kinerja', 'Teks hasil intervensi manual oleh Tim Renbang.');

        // 3. Regenerate single section
        $this->postJson("/api/super-admin/laporan-akhir/{$reportId}/regenerate-section", [
            'section_key' => 'executive_summary',
            'instruction' => 'Ringkas untuk pimpinan',
        ])->assertOk()
            ->assertJsonPath('section_key', 'executive_summary');

        // 4. Approve
        $this->postJson("/api/super-admin/laporan-akhir/{$reportId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        // 5. Export PDF
        $pdfRes = $this->get("/api/super-admin/laporan-akhir/{$reportId}/pdf")->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
    }
}

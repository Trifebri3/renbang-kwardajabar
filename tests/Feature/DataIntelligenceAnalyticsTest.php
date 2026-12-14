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

class DataIntelligenceAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_intelligence_consolidation_includes_output_outcome_frequency_matrix_and_problems(): void
    {
        $periode = Periode::create([
            'nama' => 'Masa Bakti 2025–2030',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2030,
            'is_active' => true,
        ]);

        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $bidangOrg = Bidang::create([
            'periode_id' => $periode->id,
            'kode' => 'ORG',
            'nama' => 'Bidang Organisasi dan Kelembagaan',
            'is_active' => true,
        ]);

        $prog = RencanaProgram::create([
            'periode_id' => $periode->id,
            'bidang_id' => $bidangOrg->id,
            'tahun' => 2026,
            'kode' => 'NPHD-I-ORG',
            'nama_program' => 'I. Organisasi',
            'status' => 'Ditetapkan',
        ]);

        $prog->kegiatans()->create([
            'nama_kegiatan' => 'Bimtek Asesor Gugusdepan',
            'waktu' => 'Agustus 2026',
            'wilayah' => 'Kota Bandung',
            'bantuan_nphd' => 100_000_000,
            'realisasi_serap' => 80_000_000,
            'progres' => 100,
            'output' => '165 asesor tersertifikasi',
            'outcome' => 'Peningkatan mutu akreditasi Gudep se-Jabar',
            'status' => 'Selesai',
        ]);

        $prog->kegiatans()->create([
            'nama_kegiatan' => 'Rapat Kerja Daerah',
            'waktu' => 'Mei 2026',
            'wilayah' => 'Kota Bandung',
            'bantuan_nphd' => 100_000_000,
            'realisasi_serap' => 0,
            'progres' => 60,
            'output' => '',
            'outcome' => '',
            'status' => 'Berjalan',
        ]);

        Sanctum::actingAs($superAdmin);

        $res = $this->getJson('/api/super-admin/intelligence?tahun=2026')->assertOk();

        $res->assertJsonPath('consolidation.output_outcome.total_kegiatan', 2)
            ->assertJsonPath('consolidation.output_outcome.with_output_count', 1)
            ->assertJsonPath('consolidation.output_outcome.with_outcome_count', 1)
            ->assertJsonPath('consolidation.output_outcome.output_pct', 50)
            ->assertJsonPath('consolidation.frequency_analysis.by_wilayah.0.wilayah', 'Kota Bandung')
            ->assertJsonPath('consolidation.frequency_analysis.by_wilayah.0.kegiatan_count', 2)
            ->assertJsonPath('consolidation.performance_matrix.rows.0.kode', 'ORG')
            ->assertJsonPath('consolidation.performance_matrix.rows.0.quadrant', 'Fisik Cepat')
            ->assertJsonPath('consolidation.problem_analysis.detected_count', 2)
            ->assertJsonPath('consolidation.renstra_alignment.total_sasaran', 5)
            ->assertJsonPath('consolidation.renstra_alignment.sasaran_terpetakan', 1);
    }
}

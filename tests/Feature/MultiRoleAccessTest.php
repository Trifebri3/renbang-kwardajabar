<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Bidang;
use App\Models\Periode;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_can_only_access_its_own_dashboard_endpoint(): void
    {
        $roleEndpoints = [
            UserRole::SuperAdmin->value => '/api/super-admin/dashboard',
            UserRole::Admin->value => '/api/admin/dashboard',
            UserRole::Bidang->value => '/api/bidang/dashboard',
            UserRole::Pimpinan->value => '/api/pimpinan/dashboard',
        ];

        foreach ($roleEndpoints as $roleValue => $allowedEndpoint) {
            $user = User::factory()->create(['role' => UserRole::from($roleValue)]);

            $this->actingAs($user)
                ->getJson($allowedEndpoint)
                ->assertOk()
                ->assertJsonPath('role', $roleValue);

            foreach ($roleEndpoints as $otherRole => $otherEndpoint) {
                if ($otherRole === $roleValue) {
                    continue;
                }

                // Super Admin dapat langsung switch ke workspace Renbang (Admin)
                if ($roleValue === UserRole::SuperAdmin->value && $otherRole === UserRole::Admin->value) {
                    $this->actingAs($user)
                        ->getJson($otherEndpoint)
                        ->assertOk();

                    continue;
                }

                $this->actingAs($user)
                    ->getJson($otherEndpoint)
                    ->assertForbidden();
            }
        }
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/super-admin/dashboard')->assertUnauthorized();
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $this->getJson('/api/bidang/dashboard')->assertUnauthorized();
        $this->getJson('/api/pimpinan/dashboard')->assertUnauthorized();
    }

    public function test_database_seeder_creates_expected_dummy_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'tri@kwardajabar.id',
            'role' => UserRole::SuperAdmin->value,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'renbang@kwardajabar.id',
            'role' => UserRole::Admin->value,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'bidang@kwardajabar.id',
            'role' => UserRole::Bidang->value,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'pimpinan@kwardajabar.id',
            'role' => UserRole::Pimpinan->value,
        ]);
    }

    public function test_only_admin_and_super_admin_can_access_admin_monitoring_and_evaluasi_endpoints(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $bidang = User::factory()->create(['role' => UserRole::Bidang]);

        $this->actingAs($superAdmin)->getJson('/api/admin/monitoring')->assertOk();
        $this->actingAs($superAdmin)->getJson('/api/admin/perencanaan')->assertOk();
        $this->actingAs($superAdmin)->getJson('/api/admin/evaluasi-laporan')->assertOk();
        $this->actingAs($superAdmin)->getJson('/api/admin/operator')->assertOk();

        $this->actingAs($admin)
            ->getJson('/api/admin/monitoring')
            ->assertOk()
            ->assertJsonPath('role', UserRole::Admin->value);

        $this->actingAs($admin)
            ->getJson('/api/admin/perencanaan')
            ->assertOk()
            ->assertJsonPath('role', UserRole::Admin->value);

        $this->actingAs($admin)
            ->getJson('/api/admin/evaluasi-laporan')
            ->assertOk()
            ->assertJsonPath('role', UserRole::Admin->value);

        $this->actingAs($bidang)->getJson('/api/admin/monitoring')->assertForbidden();
        $this->actingAs($bidang)->getJson('/api/admin/perencanaan')->assertForbidden();
        $this->actingAs($bidang)->getJson('/api/admin/evaluasi-laporan')->assertForbidden();
    }

    public function test_admin_endpoints_filter_data_by_year(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->getJson('/api/admin/monitoring?tahun=2027')
            ->assertOk()
            ->assertJsonPath('tahun', 2027)
            ->assertJsonPath('available_years', [2025, 2026, 2027, 2028, 2029, 2030])
            ->assertJsonPath('kpi.anggaran_pagu', 0);

        $this->actingAs($admin)
            ->getJson('/api/admin/perencanaan?tahun=2028')
            ->assertOk()
            ->assertJsonPath('tahun', 2028);

        $this->actingAs($admin)
            ->getJson('/api/admin/evaluasi-laporan?tahun=2029')
            ->assertOk()
            ->assertJsonPath('tahun', 2029);
    }

    public function test_super_admin_can_crud_bidang_and_other_roles_are_forbidden(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $payload = [
            'kode' => 'kominfo',
            'nama' => 'Bidang Hubungan Masyarakat dan Informatika',
            'singkatan' => 'Huminfo',
            'waka_bidang' => 'Waka Bidang Kominfo',
            'penanggung_jawab' => 'Kak Huminfo',
            'email' => 'huminfo@kwardajabar.id',
            'telepon' => '0812-3333-4444',
            'deskripsi' => 'Mengelola komunikasi publik dan sistem informasi Kwarda.',
            'warna' => 'sky',
            'is_active' => true,
        ];

        $this->actingAs($admin)
            ->postJson('/api/super-admin/bidang', $payload)
            ->assertForbidden();

        $createResponse = $this->actingAs($superAdmin)
            ->postJson('/api/super-admin/bidang', $payload)
            ->assertCreated()
            ->assertJsonPath('data.kode', 'KOMINFO');

        $bidangId = $createResponse->json('data.id');

        $this->actingAs($superAdmin)
            ->getJson('/api/super-admin/bidang')
            ->assertOk()
            ->assertJsonFragment(['kode' => 'KOMINFO']);

        $this->actingAs($superAdmin)
            ->putJson("/api/super-admin/bidang/{$bidangId}", [
                ...$payload,
                'nama' => 'Bidang Kominfo & Humas',
            ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Bidang Kominfo & Humas');

        $this->actingAs($superAdmin)
            ->deleteJson("/api/super-admin/bidang/{$bidangId}")
            ->assertOk();

        $this->assertDatabaseMissing('bidangs', ['id' => $bidangId]);
    }

    public function test_super_admin_can_upload_bidang_media_and_manage_sub_bidang_and_members(): void
    {
        Storage::fake('public');
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $res = $this->actingAs($superAdmin)
            ->post('/api/super-admin/bidang', [
                'kode' => 'TESTBID',
                'nama' => 'Bidang Uji Coba',
                'is_active' => '1',
                'banner' => UploadedFile::fake()->image('banner.jpg', 1200, 400),
                'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
            ])
            ->assertCreated();

        $bidang = Bidang::findOrFail($res->json('data.id'));
        Storage::disk('public')->assertExists($bidang->banner_path);
        Storage::disk('public')->assertExists($bidang->logo_path);

        $subRes = $this->actingAs($superAdmin)
            ->postJson("/api/super-admin/bidang/{$bidang->id}/sub-bidang", [
                'kode' => 'a',
                'nama' => 'Seksi Kajian',
            ])
            ->assertCreated();

        $subId = $subRes->json('data.id');

        $memberRes = $this->actingAs($superAdmin)
            ->postJson("/api/super-admin/bidang/{$bidang->id}/anggota", [
                'nama' => 'Dr. Uji Coba',
                'jabatan' => 'Andalan',
                'sub_bidang_id' => $subId,
            ])
            ->assertCreated();

        $memberId = $memberRes->json('data.id');

        $this->actingAs($superAdmin)
            ->deleteJson("/api/super-admin/bidang/{$bidang->id}/anggota/{$memberId}")
            ->assertOk();

        $this->actingAs($superAdmin)
            ->deleteJson("/api/super-admin/bidang/{$bidang->id}/sub-bidang/{$subId}")
            ->assertOk();
    }

    public function test_super_admin_can_manage_periode_and_renstra(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->postJson('/api/super-admin/periode', [
                'nama' => 'Masa Bakti 2030-2035',
                'tahun_mulai' => 2030,
                'tahun_selesai' => 2035,
            ])
            ->assertForbidden();

        $res = $this->actingAs($superAdmin)
            ->postJson('/api/super-admin/periode', [
                'nama' => 'Masa Bakti 2030-2035',
                'tahun_mulai' => 2030,
                'tahun_selesai' => 2035,
                'ketua_kwarda' => 'Ketua Baru',
                'is_active' => true,
            ])
            ->assertCreated();

        $periodeId = $res->json('data.id');

        $this->actingAs($superAdmin)
            ->postJson("/api/super-admin/periode/{$periodeId}/renstra", [
                'judul' => 'Renstra 2030-2035',
                'visi' => 'Pramuka Jabar Maju',
                'misi' => [['kode' => 'MISI 1', 'judul' => 'SDM', 'deskripsi' => 'Penguatan SDM']],
            ])
            ->assertOk()
            ->assertJsonPath('data.renstra.visi', 'Pramuka Jabar Maju');

        $this->actingAs($superAdmin)
            ->deleteJson("/api/super-admin/periode/{$periodeId}")
            ->assertOk();
    }

    public function test_bidang_is_scoped_to_periode_and_can_be_copied_to_new_periode(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $p1 = Periode::create(['nama' => '2025-2030', 'tahun_mulai' => 2025, 'tahun_selesai' => 2030, 'is_active' => true]);
        $p2 = Periode::create(['nama' => '2030-2035', 'tahun_mulai' => 2030, 'tahun_selesai' => 2035, 'is_active' => false]);

        $bidangP1 = Bidang::create(['periode_id' => $p1->id, 'kode' => 'ORG', 'nama' => 'Organisasi 2025']);
        $bidangP1->subBidangs()->create(['kode' => 'a', 'nama' => 'Penataan Organisasi']);

        // Same kode ORG allowed in different periode
        $this->actingAs($superAdmin)
            ->postJson('/api/super-admin/bidang/copy-from-periode', [
                'source_periode_id' => $p1->id,
                'target_periode_id' => $p2->id,
            ])
            ->assertOk()
            ->assertJsonPath('copied', 1);

        $this->assertDatabaseHas('bidangs', ['periode_id' => $p2->id, 'kode' => 'ORG']);
        $this->assertSame(1, Bidang::where('periode_id', $p2->id)->first()->subBidangs()->count());
    }

    public function test_admin_can_create_nphd_program_and_kegiatan_per_bidang_and_tahun(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $periode = Periode::create(['nama' => '2025-2030', 'tahun_mulai' => 2025, 'tahun_selesai' => 2030, 'is_active' => true]);
        $bidang = Bidang::create(['periode_id' => $periode->id, 'kode' => 'RENBANG', 'nama' => 'Bidang Perencanaan dan Pengembangan']);

        $progRes = $this->actingAs($admin)
            ->postJson('/api/admin/perencanaan/program', [
                'bidang_id' => $bidang->id,
                'tahun' => 2026,
                'nama_program' => 'Rakerda 2026',
                'sumber_dana' => 'NPHD / Hibah Pemerintah',
            ])
            ->assertCreated();

        $programId = $progRes->json('data.id');

        $this->actingAs($admin)
            ->postJson("/api/admin/perencanaan/program/{$programId}/kegiatan", [
                'nama_kegiatan' => 'Pelaksanaan Rakerda',
                'anggaran_usulan' => 100000000,
                'bantuan_nphd' => 100000000,
                'catatan_belanja' => 'Belanja NPHD Rakerda',
            ])
            ->assertCreated();

        $this->actingAs($admin)
            ->postJson("/api/admin/perencanaan/program/{$programId}/tetapkan")
            ->assertOk()
            ->assertJsonPath('data.status', 'Ditetapkan');

        $this->actingAs($admin)
            ->getJson('/api/admin/monitoring?tahun=2026')
            ->assertOk()
            ->assertJsonPath('kpi.anggaran_pagu', 100000000);
    }

    public function test_super_admin_can_crud_perencanaan_and_belanja_per_periode(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $periode = Periode::create(['nama' => '2025-2030', 'tahun_mulai' => 2025, 'tahun_selesai' => 2030, 'is_active' => true]);
        $bidang = Bidang::create(['periode_id' => $periode->id, 'kode' => 'ORG', 'nama' => 'Organisasi']);

        $progRes = $this->actingAs($superAdmin)
            ->postJson('/api/super-admin/perencanaan/program', [
                'periode_id' => $periode->id,
                'bidang_id' => $bidang->id,
                'tahun' => 2027,
                'nama_program' => 'Hari Pramuka 2027',
            ])
            ->assertCreated();

        $programId = $progRes->json('data.id');

        $this->actingAs($superAdmin)
            ->putJson("/api/super-admin/perencanaan/program/{$programId}", [
                'bidang_id' => $bidang->id,
                'tahun' => 2027,
                'nama_program' => 'Hari Pramuka Jabar 2027',
            ])
            ->assertOk()
            ->assertJsonPath('data.nama_program', 'Hari Pramuka Jabar 2027');

        $kegRes = $this->actingAs($superAdmin)
            ->postJson("/api/super-admin/perencanaan/program/{$programId}/kegiatan", [
                'nama_kegiatan' => 'Upacara & Resepsi',
                'anggaran_usulan' => 150000000,
                'bantuan_nphd' => 150000000,
            ])
            ->assertCreated();

        $kegiatanId = $kegRes->json('data.id');

        $this->actingAs($superAdmin)
            ->putJson("/api/super-admin/perencanaan/kegiatan/{$kegiatanId}", [
                'nama_kegiatan' => 'Upacara & Resepsi Terpadu',
                'anggaran_usulan' => 180000000,
                'bantuan_nphd' => 180000000,
            ])
            ->assertOk()
            ->assertJsonPath('data.bantuan_nphd', 180000000);

        $this->actingAs($superAdmin)
            ->deleteJson("/api/super-admin/perencanaan/kegiatan/{$kegiatanId}")
            ->assertOk();

        $this->actingAs($superAdmin)
            ->deleteJson("/api/super-admin/perencanaan/program/{$programId}")
            ->assertOk();
    }

    public function test_excel_template_import_partial_and_export_work(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $periode = Periode::create(['nama' => '2025-2030', 'tahun_mulai' => 2025, 'tahun_selesai' => 2030, 'is_active' => true]);
        $bidang = Bidang::create(['periode_id' => $periode->id, 'kode' => 'RENBANG', 'nama' => 'Bidang Renbang']);

        $this->actingAs($superAdmin)
            ->get("/api/super-admin/perencanaan/template?periode_id={$periode->id}")
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // CSV with 1 full row and 1 partial row (only tahun, kode_bidang, nama_program)
        $csvContent = implode("\n", [
            'tahun,kode_bidang,nama_program,nama_kegiatan,anggaran_usulan,bantuan_nphd',
            '2026,RENBANG,Program Lengkap,Kegiatan A,50000000,50000000',
            '2027,RENBANG,Program Parsial,,,',
        ]);
        $csvFile = UploadedFile::fake()->createWithContent('rencana.csv', $csvContent);

        $this->actingAs($superAdmin)
            ->post('/api/super-admin/perencanaan/import', [
                'file' => $csvFile,
                'periode_id' => $periode->id,
            ])
            ->assertOk()
            ->assertJsonPath('result.programs_created', 2)
            ->assertJsonPath('result.kegiatans_created', 1);

        $this->assertDatabaseHas('rencana_programs', ['bidang_id' => $bidang->id, 'tahun' => 2026, 'nama_program' => 'Program Lengkap']);
        $this->assertDatabaseHas('rencana_programs', ['bidang_id' => $bidang->id, 'tahun' => 2027, 'nama_program' => 'Program Parsial']);

        // Full export & Filtered export
        $this->actingAs($superAdmin)
            ->get("/api/super-admin/perencanaan/export?periode_id={$periode->id}")
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get("/api/super-admin/perencanaan/export?periode_id={$periode->id}&tahun=2026")
            ->assertOk();
    }

    public function test_super_admin_can_create_and_manage_bidang_access_account(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);

        $response = $this->actingAs($superAdmin)->postJson('/api/super-admin/bidang', [
            'kode' => 'BINAMUDA',
            'nama' => 'Bidang Pembinaan Anggota Muda',
            'penanggung_jawab' => 'Kak Binamuda',
            'email' => 'binamuda@kwardajabar.id',
            'buat_akun' => true,
            'akun_email' => 'binamuda@kwardajabar.id',
            'akun_nama' => 'Admin Binamuda',
            'akun_password' => 'rahasia123',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user.email', 'binamuda@kwardajabar.id')
            ->assertJsonPath('data.user.name', 'Admin Binamuda');

        $bidangId = $response->json('data.id');

        $this->assertDatabaseHas('users', [
            'email' => 'binamuda@kwardajabar.id',
            'role' => UserRole::Bidang->value,
        ]);

        $this->actingAs($superAdmin)
            ->postJson("/api/super-admin/bidang/{$bidangId}/akun", [
                'email' => 'binamuda.baru@kwardajabar.id',
                'name' => 'Admin Binamuda Baru',
                'password' => 'baru1234',
            ])
            ->assertOk()
            ->assertJsonPath('data.user.email', 'binamuda.baru@kwardajabar.id');

        $bidangUser = User::where('email', 'binamuda.baru@kwardajabar.id')->firstOrFail();
        $this->actingAs($bidangUser)->getJson('/api/bidang/dashboard')->assertOk();
    }

    public function test_operator_can_input_realisasi_and_import_export_excel(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $periode = Periode::create([
            'nama' => 'Masa Bakti 2025–2030',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2030,
            'is_active' => true,
        ]);
        $bidang = Bidang::create([
            'periode_id' => $periode->id,
            'kode' => 'ORG',
            'nama' => 'Bidang Organisasi',
            'is_active' => true,
        ]);
        $program = \App\Models\RencanaProgram::create([
            'periode_id' => $periode->id,
            'bidang_id' => $bidang->id,
            'tahun' => 2026,
            'kode' => 'NPHD-I-ORG',
            'nama_program' => 'Program Organisasi',
            'status' => 'Ditetapkan',
        ]);
        $kegiatan = \App\Models\RencanaKegiatan::create([
            'rencana_program_id' => $program->id,
            'nama_kegiatan' => 'Rakerda 2026',
            'peserta' => '300 Orang',
            'anggaran_usulan' => 100000000,
            'bantuan_nphd' => 100000000,
            'status' => 'Ditetapkan',
        ]);

        // Direct UI update
        $this->actingAs($admin)
            ->putJson("/api/admin/operator/kegiatan/{$kegiatan->id}", [
                'realisasi_serap' => 60000000,
                'progres' => 60,
                'capaian_peserta' => 180,
                'status' => 'Berjalan',
            ])
            ->assertOk()
            ->assertJsonPath('data.realisasi_serap', 60000000)
            ->assertJsonPath('data.capaian_peserta', 180);

        $this->assertDatabaseHas('rencana_programs', ['id' => $program->id, 'status' => 'Berjalan']);

        // Template & Export
        $this->actingAs($admin)
            ->get('/api/admin/operator/template?tahun=2026')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)
            ->get('/api/admin/operator/export?tahun=2026')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Import bulk realization
        $csv = implode("\n", [
            'id_kegiatan,tahun,kode_bidang,nama_kegiatan,realisasi_serap,progres,capaian_peserta,status',
            "{$kegiatan->id},2026,ORG,Rakerda 2026,100000000,100,300,Selesai",
        ]);
        $file = UploadedFile::fake()->createWithContent('realisasi.csv', $csv);

        $this->actingAs($admin)
            ->post('/api/admin/operator/import', ['file' => $file])
            ->assertOk()
            ->assertJsonPath('result.updated', 1);

        $this->assertDatabaseHas('rencana_programs', ['id' => $program->id, 'status' => 'Selesai']);

        // Monitoring reflects updated realization & participant count
        $this->actingAs($admin)
            ->getJson('/api/admin/monitoring?tahun=2026')
            ->assertOk()
            ->assertJsonPath('kpi.anggaran_serapan', 100000000)
            ->assertJsonPath('kpi.capaian_peserta', 300);
    }

    public function test_coordination_and_data_intelligence_workflow_publishes_to_evaluasi_laporan(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $periode = Periode::create([
            'nama' => 'Masa Bakti 2025–2030',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2030,
            'is_active' => true,
        ]);
        $bidang = Bidang::create([
            'periode_id' => $periode->id,
            'kode' => 'ABDIMAS',
            'nama' => 'Bidang Abdimas',
            'is_active' => true,
        ]);
        $program = \App\Models\RencanaProgram::create([
            'periode_id' => $periode->id,
            'bidang_id' => $bidang->id,
            'tahun' => 2026,
            'kode' => 'NPHD-VII-ABDIMAS',
            'nama_program' => 'Pramuka SIGAP',
            'status' => 'Berjalan',
        ]);
        \App\Models\RencanaKegiatan::create([
            'rencana_program_id' => $program->id,
            'nama_kegiatan' => 'Pelatihan Rescue',
            'peserta' => '200 Orang',
            'capaian_peserta' => 150,
            'anggaran_usulan' => 100000000,
            'bantuan_nphd' => 100000000,
            'realisasi_serap' => 75000000,
            'progres' => 60,
            'status' => 'Berjalan',
        ]);

        // Layer 2: Coordination issue recorded by Operator
        $koorRes = $this->actingAs($admin)
            ->postJson('/api/admin/koordinasi', [
                'tahun' => 2026,
                'bidang_id' => $bidang->id,
                'rencana_program_id' => $program->id,
                'kendala' => 'Jadwal peserta tertunda hujan',
                'tindak_lanjut' => 'Jadwal ulang minggu berikutnya',
                'pic' => 'Sekretaris Abdimas',
            ])
            ->assertCreated();

        $koorId = $koorRes->json('data.id');
        $this->actingAs($admin)
            ->putJson("/api/admin/koordinasi/{$koorId}", ['status' => 'selesai'])
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        // Layer 3: Super Admin Data Intelligence generates, reviews, and approves
        $genRes = $this->actingAs($superAdmin)
            ->postJson('/api/super-admin/intelligence/generate', [
                'tahun' => 2026,
                'focus_note' => 'Evaluasi serapan vs progres fisik',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.raw_snapshot.serapan_persen', 75)
            ->assertJsonPath('data.raw_snapshot.progres_fisik_persen', 60);

        $reportId = $genRes->json('data.id');

        $this->actingAs($superAdmin)
            ->putJson("/api/super-admin/intelligence/{$reportId}", [
                'executive_summary' => 'Ringkasan tervalidasi TA 2026.',
                'strategic_achievement' => 'Capaian strategis baik.',
                'financial_performance' => 'Serapan 75%.',
                'program_performance' => 'Fisik 60%.',
                'challenges_findings' => '1 kendala selesai.',
                'strategic_recommendations' => 'Lanjutkan akselerasi.',
                'next_year_planning' => 'Baseline 2027 siap.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'reviewed');

        $this->actingAs($superAdmin)
            ->postJson("/api/super-admin/intelligence/{$reportId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        // Layer 4: Evaluasi & Laporan displays approved report & downloads PDF with charts
        $this->actingAs($admin)
            ->getJson('/api/admin/evaluasi-laporan?tahun=2026')
            ->assertOk()
            ->assertJsonPath('annual_review.is_approved', true)
            ->assertJsonPath('annual_review.components.executive_summary', 'Ringkasan tervalidasi TA 2026.');

        $this->actingAs($superAdmin)
            ->get("/api/super-admin/intelligence/{$reportId}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get('/api/admin/evaluasi-laporan/pdf?tahun=2026')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_super_admin_can_impersonate_any_account_and_leave_impersonation(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $bidangUser = User::factory()->create(['role' => UserRole::Bidang]);
        $adminUser = User::factory()->create(['role' => UserRole::Admin]);

        // Non-super-admin cannot impersonate
        $this->actingAs($adminUser)
            ->postJson("/api/super-admin/impersonate/{$bidangUser->id}")
            ->assertForbidden();

        $this->app['auth']->forgetGuards();

        // Super Admin impersonates Bidang user (with stateful SPA Referer header)
        $this->actingAs($superAdmin, 'web')
            ->withHeaders(['Referer' => 'http://localhost'])
            ->postJson("/api/super-admin/impersonate/{$bidangUser->id}")
            ->assertOk()
            ->assertJsonPath('user.id', $bidangUser->id)
            ->assertJsonPath('user.impersonating', true);

        $this->app['auth']->forgetGuards();

        $this->withHeaders(['Referer' => 'http://localhost'])
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $bidangUser->id)
            ->assertJsonPath('impersonating', true);

        $this->withHeaders(['Referer' => 'http://localhost'])
            ->getJson('/api/bidang/dashboard')
            ->assertOk();

        // Leave impersonation restores Super Admin
        $this->withHeaders(['Referer' => 'http://localhost'])
            ->postJson('/api/impersonate/leave')
            ->assertOk()
            ->assertJsonPath('user.id', $superAdmin->id)
            ->assertJsonPath('user.impersonating', false);

        $this->app['auth']->forgetGuards();

        $this->withHeaders(['Referer' => 'http://localhost'])
            ->getJson('/api/super-admin/dashboard')
            ->assertOk();
    }

    public function test_it_tools_requires_access_code_records_telemetry_and_expires_session(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $headers = ['Referer' => 'http://localhost'];

        // Locked by default
        $this->actingAs($superAdmin)
            ->withHeaders($headers)
            ->getJson('/api/super-admin/it-tools')
            ->assertStatus(423);

        // Wrong code logs security warning
        $this->actingAs($superAdmin)
            ->withHeaders($headers)
            ->postJson('/api/super-admin/it-tools/unlock', ['code' => '999999'])
            ->assertUnprocessable();

        $this->assertDatabaseHas('system_telemetry_logs', [
            'type' => 'security',
            'level' => 'warning',
        ]);

        // Correct code (030204) unlocks session with TTL
        $this->actingAs($superAdmin)
            ->withHeaders($headers)
            ->postJson('/api/super-admin/it-tools/unlock', ['code' => '030204'])
            ->assertOk()
            ->assertJsonPath('unlocked', true)
            ->assertJsonPath('expires_in_seconds', 900);

        $this->actingAs($superAdmin)
            ->withHeaders($headers)
            ->getJson('/api/super-admin/it-tools')
            ->assertOk()
            ->assertJsonStructure([
                'unlocked',
                'expires_in_seconds',
                'system' => ['php_version', 'laravel_version', 'db_status'],
                'metrics' => ['total_recorded', 'avg_duration_ms', 'security_count', 'error_count'],
                'security_logs',
                'error_logs',
                'performance_logs',
            ]);

        // Manual lock immediately locks access again
        $this->actingAs($superAdmin)
            ->withHeaders($headers)
            ->postJson('/api/super-admin/it-tools/lock')
            ->assertOk()
            ->assertJsonPath('unlocked', false);

        $this->actingAs($superAdmin)
            ->withHeaders($headers)
            ->getJson('/api/super-admin/it-tools')
            ->assertStatus(423);
    }

    public function test_admin_can_create_public_kwarcab_form_submit_sends_email_copy_and_syncs_monitoring_map(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $formRes = $this->actingAs($admin)
            ->postJson('/api/admin/kwarcab/forms', [
                'tahun' => 2026,
                'judul' => 'Laporan Realisasi Kwarcab 2026',
                'kategori' => 'laporan_realisasi',
                'send_email_copy' => true,
                'fields' => [
                    ['id' => 'keg', 'label' => 'Jumlah Kegiatan', 'type' => 'number', 'required' => true, 'metric_key' => 'kegiatan_count'],
                    ['id' => 'gudep', 'label' => 'Jumlah Gudep', 'type' => 'number', 'required' => true, 'metric_key' => 'gudep_count'],
                    ['id' => 'angg', 'label' => 'Anggaran Cabang', 'type' => 'number', 'required' => true, 'metric_key' => 'anggaran_cabang'],
                    ['id' => 'progres', 'label' => 'Progres (%)', 'type' => 'number', 'required' => true, 'metric_key' => 'progres_persen'],
                ],
            ])
            ->assertCreated();

        $slug = $formRes->json('data.slug');

        // Public fetch without auth
        $this->app['auth']->forgetGuards();
        $this->getJson("/api/public/forms/{$slug}")
            ->assertOk()
            ->assertJsonCount(27, 'kwarcab_list');

        // Public submission without auth
        $this->postJson("/api/public/forms/{$slug}/submit", [
            'kwarcab_nama' => 'Kota Cimahi',
            'nama_pengisi' => 'Kak Cimahi',
            'email_pengisi' => 'cimahi@kwardajabar.id',
            'answers' => [
                'keg' => 12,
                'gudep' => 145,
                'angg' => 250000000,
                'progres' => 85,
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('email_sent', true)
            ->assertJsonPath('data.kwarcab_nama', 'Kota Cimahi');

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\KwarcabSubmissionCopyMail::class);

        // Layer Kwarcab in Monitoring reflects submission
        $this->actingAs($admin)
            ->getJson('/api/admin/monitoring?tahun=2026')
            ->assertOk()
            ->assertJsonPath('kwarcab_stats.Kota Cimahi.kegiatan', 12)
            ->assertJsonPath('kwarcab_stats.Kota Cimahi.gudep', 145)
            ->assertJsonPath('kwarcab_stats.Kota Cimahi.kategori', 'lumpat');

        // Migrated Kwarcab 2026 seeder populates 8 responses across 7 Kab/Kota
        $this->seed(\Database\Seeders\KwarcabForm2026Seeder::class);
        $this->assertDatabaseHas('kwarcab_forms', ['slug' => 'evaluasi-program-kerja-kwarcab-2026']);
        $this->assertEquals(8, \App\Models\KwarcabSubmission::whereHas('form', fn ($q) => $q->where('slug', 'evaluasi-program-kerja-kwarcab-2026'))->count());
    }
}

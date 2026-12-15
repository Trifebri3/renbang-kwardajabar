<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monev_final_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->nullable()->constrained('periodes')->nullOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->string('judul')->default('LAPORAN MONITORING DAN EVALUASI');
            $table->string('subjudul')->default('Evaluasi Capaian Kinerja, Pelaksanaan Program, dan Realisasi Anggaran');
            $table->string('instansi')->default('KWARTIR DAERAH GERAKAN PRAMUKA JAWA BARAT');
            $table->string('nomor_dokumen')->nullable();
            $table->string('kota')->default('Bandung');
            $table->string('tanggal_terbit')->nullable();
            $table->string('penandatangan_nama')->nullable();
            $table->string('penandatangan_jabatan')->default('Ketua Kwartir Daerah Gerakan Pramuka Jawa Barat');
            $table->string('ai_provider')->default('structured_engine');
            $table->text('focus_note')->nullable();
            $table->json('raw_snapshot')->nullable();
            $table->longText('kata_pengantar')->nullable();
            $table->longText('executive_summary')->nullable();
            $table->longText('bab1_pendahuluan')->nullable();
            $table->longText('bab2_gambaran_umum')->nullable();
            $table->longText('bab3_capaian_kinerja')->nullable();
            $table->longText('bab4_realisasi_anggaran')->nullable();
            $table->longText('bab5_rekapitulasi')->nullable();
            $table->longText('bab6_permasalahan')->nullable();
            $table->longText('bab7_kesimpulan')->nullable();
            $table->json('rekomendasi_items')->nullable();
            $table->json('sections_config')->nullable();
            $table->string('cover_image_path')->nullable();
            $table->string('border_image_path')->nullable();
            $table->string('primary_color', 20)->default('#1B4332');
            $table->string('accent_color', 20)->default('#C59B27');
            $table->string('status', 30)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monev_final_reports');
    }
};

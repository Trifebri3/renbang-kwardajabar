<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kwarcab_forms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('periode_id')->nullable()->constrained('periodes')->nullOnDelete();
            $table->unsignedSmallInteger('tahun')->default(2026);
            $table->string('slug', 120)->unique();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->string('kategori', 40)->default('rencana_program'); // rencana_program | laporan_realisasi | angket_survey
            $table->json('fields');
            $table->boolean('is_active')->default(true);
            $table->boolean('send_email_copy')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('kwarcab_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kwarcab_form_id')->constrained('kwarcab_forms')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun')->default(2026);
            $table->string('kwarcab_nama', 120)->index();
            $table->string('nama_pengisi', 150);
            $table->string('jabatan_pengisi', 150)->nullable();
            $table->string('email_pengisi', 180);
            $table->json('answers');
            $table->unsignedInteger('gudep_count')->default(0);
            $table->unsignedInteger('kegiatan_count')->default(0);
            $table->unsignedBigInteger('anggaran_cabang')->default(0);
            $table->unsignedBigInteger('realisasi_cabang')->default(0);
            $table->unsignedTinyInteger('progres_persen')->default(0);
            $table->timestamp('email_sent_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kwarcab_submissions');
        Schema::dropIfExists('kwarcab_forms');
    }
};

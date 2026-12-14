<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rencana_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rencana_program_id')->constrained('rencana_programs')->cascadeOnDelete();
            $table->string('nama_kegiatan');
            $table->string('waktu', 80)->nullable();
            $table->string('lokasi')->nullable();
            $table->string('wilayah', 120)->nullable();
            $table->string('peserta', 80)->nullable();
            $table->unsignedBigInteger('anggaran_usulan')->default(0);
            $table->unsignedBigInteger('bantuan_nphd')->default(0);
            $table->unsignedBigInteger('realisasi_serap')->default(0);
            $table->unsignedTinyInteger('progres')->default(0);
            $table->text('catatan_belanja')->nullable();
            $table->string('status', 40)->default('Direncanakan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rencana_kegiatans');
    }
};

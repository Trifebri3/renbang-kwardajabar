<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rencana_programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periodes')->cascadeOnDelete();
            $table->foreignId('bidang_id')->constrained('bidangs')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun')->index();
            $table->string('kode', 30);
            $table->string('nama_program');
            $table->text('latar_belakang')->nullable();
            $table->string('penanggung_jawab')->nullable();
            $table->string('sumber_dana', 100)->default('NPHD / Hibah Pemerintah');
            $table->string('status', 40)->default('Direncanakan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rencana_programs');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('renstras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->unique()->constrained('periodes')->cascadeOnDelete();
            $table->string('judul');
            $table->text('visi');
            $table->string('tagline')->nullable();
            $table->json('misi')->nullable();
            $table->json('tujuan')->nullable();
            $table->json('sasaran_strategis')->nullable();
            $table->json('isu_strategis')->nullable();
            $table->json('pilar_strategi')->nullable();
            $table->string('dokumen_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('renstras');
    }
};

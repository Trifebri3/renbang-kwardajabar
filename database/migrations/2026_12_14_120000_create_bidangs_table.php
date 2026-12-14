<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bidangs', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->string('singkatan', 60)->nullable();
            $table->string('waka_bidang')->nullable();
            $table->string('penanggung_jawab')->nullable();
            $table->string('email')->nullable();
            $table->string('telepon', 30)->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('warna', 20)->default('slate');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bidangs');
    }
};

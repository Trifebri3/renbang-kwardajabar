<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_kegiatans', function (Blueprint $table): void {
            $table->unsignedInteger('capaian_peserta')->default(0)->after('peserta');
        });
    }

    public function down(): void
    {
        Schema::table('rencana_kegiatans', function (Blueprint $table): void {
            $table->dropColumn('capaian_peserta');
        });
    }
};

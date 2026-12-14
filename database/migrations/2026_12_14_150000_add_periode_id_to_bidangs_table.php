<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bidangs', function (Blueprint $table) {
            $table->foreignId('periode_id')
                ->nullable()
                ->after('id')
                ->constrained('periodes')
                ->cascadeOnDelete();
        });

        $activePeriodeId = DB::table('periodes')
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->value('id');

        if ($activePeriodeId) {
            DB::table('bidangs')
                ->whereNull('periode_id')
                ->update(['periode_id' => $activePeriodeId]);
        }

        Schema::table('bidangs', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->unique(['periode_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::table('bidangs', function (Blueprint $table) {
            $table->dropUnique(['periode_id', 'kode']);
            $table->unique('kode');
            $table->dropConstrainedForeignId('periode_id');
        });
    }
};

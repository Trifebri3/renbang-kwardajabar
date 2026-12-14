<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_kegiatans', function (Blueprint $table) {
            if (! Schema::hasColumn('rencana_kegiatans', 'output')) {
                $table->text('output')->nullable()->after('peserta');
            }
            if (! Schema::hasColumn('rencana_kegiatans', 'outcome')) {
                $table->text('outcome')->nullable()->after('output');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rencana_kegiatans', function (Blueprint $table) {
            $cols = array_filter(['output', 'outcome'], fn ($c) => Schema::hasColumn('rencana_kegiatans', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};

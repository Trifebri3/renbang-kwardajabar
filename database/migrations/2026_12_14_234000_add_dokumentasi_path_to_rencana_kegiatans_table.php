<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_kegiatans', function (Blueprint $table) {
            if (! Schema::hasColumn('rencana_kegiatans', 'dokumentasi_path')) {
                $table->string('dokumentasi_path')->nullable()->after('outcome');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rencana_kegiatans', function (Blueprint $table) {
            if (Schema::hasColumn('rencana_kegiatans', 'dokumentasi_path')) {
                $table->dropColumn('dokumentasi_path');
            }
        });
    }
};

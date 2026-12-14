<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('renstras', function (Blueprint $table) {
            $table->json('roadmap_data')->nullable()->after('pilar_strategi');
        });
    }

    public function down(): void
    {
        Schema::table('renstras', function (Blueprint $table) {
            $table->dropColumn('roadmap_data');
        });
    }
};

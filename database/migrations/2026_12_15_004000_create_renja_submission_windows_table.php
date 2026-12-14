<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('renja_submission_windows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_id')->constrained('periodes')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->boolean('is_open')->default(false);
            $table->timestamp('deadline_at')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['periode_id', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('renja_submission_windows');
    }
};

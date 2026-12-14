<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitoring_koordinasis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('periode_id')->nullable()->constrained('periodes')->nullOnDelete();
            $table->unsignedSmallInteger('tahun')->default(2026);
            $table->foreignId('bidang_id')->nullable()->constrained('bidangs')->nullOnDelete();
            $table->foreignId('rencana_program_id')->nullable()->constrained('rencana_programs')->nullOnDelete();
            $table->foreignId('rencana_kegiatan_id')->nullable()->constrained('rencana_kegiatans')->nullOnDelete();
            $table->text('kendala');
            $table->text('catatan_koordinasi')->nullable();
            $table->text('tindak_lanjut');
            $table->string('pic', 150);
            $table->date('batas_waktu')->nullable();
            $table->string('status', 30)->default('terbuka'); // terbuka | dalam_proses | selesai
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('intelligence_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('periode_id')->nullable()->constrained('periodes')->nullOnDelete();
            $table->unsignedSmallInteger('tahun')->default(2026);
            $table->string('judul');
            $table->string('ai_provider', 60)->default('structured_engine');
            $table->json('raw_snapshot');
            $table->longText('executive_summary');
            $table->longText('strategic_achievement');
            $table->longText('financial_performance');
            $table->longText('program_performance');
            $table->longText('challenges_findings');
            $table->longText('strategic_recommendations');
            $table->longText('next_year_planning');
            $table->json('cross_program_analysis')->nullable();
            $table->json('trend_analysis')->nullable();
            $table->string('status', 30)->default('draft'); // draft | reviewed | approved
            $table->text('catatan_validasi')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intelligence_reports');
        Schema::dropIfExists('monitoring_koordinasis');
    }
};

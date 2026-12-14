<script setup>
import SuperAdminLayout from '../layouts/SuperAdminLayout.vue';
import DataIntelligencePanel from '@/components/DataIntelligencePanel.vue';
</script>

<template>
    <SuperAdminLayout>
        <div class="space-y-6">
            <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-purple-950 text-white p-5 sm:p-6 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-200">
                    Super Admin · Data Intelligence Center
                </p>
                <h1 class="text-xl sm:text-2xl font-bold mt-1">
                    Konsolidasi Data, Analisis AI/LLM &amp; Validasi Laporan
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl">
                    Olah data Renstra, NPHD, realisasi, dan koordinasi menjadi evaluasi &amp; rekomendasi strategis tervalidasi untuk Dashboard Evaluasi dan Pimpinan.
                </p>
            </div>

            <DataIntelligencePanel api-prefix="/api/super-admin" />
        </div>
    </SuperAdminLayout>
</template>

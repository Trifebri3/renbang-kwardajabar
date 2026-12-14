<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useToastStore } from '@/stores/toast';

defineProps({
    items: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['filter-bidang']);
const router = useRouter();
const toast = useToastStore();
const viewMode = ref('cards');

function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount || 0);
}

const cardStyles = {
    lumpat: {
        card: 'border-emerald-200/90 bg-emerald-50/15',
        badge: 'bg-emerald-600 text-white',
        bar: 'bg-emerald-500',
        box: 'border-emerald-200 bg-white',
    },
    lempang: {
        card: 'border-amber-200/90 bg-amber-50/15',
        badge: 'bg-amber-500 text-white',
        bar: 'bg-amber-500',
        box: 'border-amber-200 bg-white',
    },
    ngorondang: {
        card: 'border-rose-200/90 bg-rose-50/15',
        badge: 'bg-rose-600 text-white',
        bar: 'bg-rose-500',
        box: 'border-rose-200 bg-white',
    },
    nihil: {
        card: 'border-slate-200/80 bg-white',
        badge: 'bg-slate-100 text-slate-500',
        bar: 'bg-slate-200',
        box: 'border-dashed border-slate-200 bg-slate-50',
    },
};

function goToReport(bidangName) {
    toast.info('Membuka Laporan Monev', `Menampilkan evaluasi & laporan untuk ${bidangName}.`);
    router.push('/admin/evaluasi-laporan');
}
</script>

<template>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-5">
        <!-- Header + Switcher -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider">
                    <span class="rounded-md bg-slate-100 text-slate-700 px-2 py-0.5">
                        Evaluasi Multi-Bidang
                    </span>
                    <span class="text-slate-400">· {{ items.length }} Bidang Terdaftar</span>
                </div>
                <h2 class="text-lg font-bold text-slate-900 mt-1.5">
                    Laju Kinerja &amp; Animasi per Bidang Pelaksana
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pantau kecepatan pelaksanaan, serapan anggaran, dan maskot kinerja Sunda (Lumpat / Lempang / Ngorondang) masing-masing bidang.
                </p>
            </div>

            <div class="flex items-center gap-1 bg-slate-100 rounded-xl p-1 self-start sm:self-auto shrink-0">
                <button
                    type="button"
                    @click="viewMode = 'cards'"
                    :class="[
                        'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition',
                        viewMode === 'cards'
                            ? 'bg-white text-slate-900 shadow-2xs'
                            : 'text-slate-600 hover:text-slate-900',
                    ]"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Kartu Animasi</span>
                </button>
                <button
                    type="button"
                    @click="viewMode = 'table'"
                    :class="[
                        'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition',
                        viewMode === 'table'
                            ? 'bg-white text-slate-900 shadow-2xs'
                            : 'text-slate-600 hover:text-slate-900',
                    ]"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    <span>Tabel Matriks</span>
                </button>
            </div>
        </div>

        <!-- MODE 1: KARTU ANIMASI -->
        <div v-if="viewMode === 'cards'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
                v-for="item in items"
                :key="item.kode"
                class="rounded-2xl border p-5 flex flex-col justify-between gap-4 transition hover:shadow-sm"
                :class="(cardStyles[item.kategori] || cardStyles.nihil).card"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <span class="inline-flex items-center rounded-md bg-slate-900 text-white px-2 py-0.5 text-[10px] font-bold tracking-wider">
                            {{ item.kode }}
                        </span>
                        <h3 class="text-sm font-bold text-slate-900 mt-2 leading-snug">
                            {{ item.nama }}
                        </h3>
                    </div>

                    <div
                        class="w-16 h-16 rounded-xl border flex items-center justify-center shrink-0 overflow-hidden"
                        :class="(cardStyles[item.kategori] || cardStyles.nihil).box"
                    >
                        <img
                            v-if="item.animasi"
                            :src="item.animasi"
                            :alt="`Animasi ${item.kategori_label}`"
                            class="w-full h-full object-contain p-1"
                        />
                        <span v-else class="text-[11px] font-medium text-slate-400">Nihil</span>
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider"
                            :class="(cardStyles[item.kategori] || cardStyles.nihil).badge"
                        >
                            {{ item.kategori_label }}
                        </span>
                        <span class="text-xs font-bold text-slate-800 tabular-nums">
                            {{ item.has_activity ? `Skor: ${item.skor}%` : '-' }}
                        </span>
                    </div>

                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="text-slate-500">Monev Terlapor</span>
                            <span class="font-semibold text-slate-800 tabular-nums">
                                {{ item.kegiatan_selesai }} / {{ item.kegiatan_total }} ({{ item.monev_persen }}%)
                            </span>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div
                                class="h-full rounded-full transition-all"
                                :class="(cardStyles[item.kategori] || cardStyles.nihil).bar"
                                :style="{ width: `${item.monev_persen}%` }"
                            />
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="text-slate-500">Serapan Anggaran</span>
                            <span class="font-semibold text-slate-800 tabular-nums">{{ item.serapan_persen }}%</span>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div
                                class="h-full rounded-full transition-all"
                                :class="(cardStyles[item.kategori] || cardStyles.nihil).bar"
                                :style="{ width: `${item.serapan_persen}%` }"
                            />
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1.5 tabular-nums">
                            Realisasi: {{ formatRupiah(item.realisasi) }}
                        </p>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <button
                        v-if="item.has_activity"
                        type="button"
                        @click="emit('filter-bidang', item.nama)"
                        class="font-semibold text-slate-800 hover:text-purple-700 transition"
                    >
                        Filter Peta Bidang Ini &rarr;
                    </button>
                    <span v-else class="text-slate-400">Tidak ada kegiatan</span>

                    <button
                        type="button"
                        @click="goToReport(item.nama)"
                        class="inline-flex items-center gap-1 font-medium text-slate-500 hover:text-slate-900 transition"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Laporan Monev</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- MODE 2: TABEL MATRIKS -->
        <div v-else class="overflow-x-auto border border-slate-100 rounded-xl">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Bidang Pelaksana</th>
                        <th class="py-3 px-4">Monev Terlapor</th>
                        <th class="py-3 px-4">Serapan</th>
                        <th class="py-3 px-4">Realisasi</th>
                        <th class="py-3 px-4 text-right">Skor</th>
                        <th class="py-3 px-4 text-right">Kategori</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <tr v-for="item in items" :key="item.kode" class="hover:bg-slate-50/60 transition">
                        <td class="py-3 px-4 font-mono text-xs font-bold text-slate-700">{{ item.kode }}</td>
                        <td class="py-3 px-4 font-medium text-slate-900">{{ item.nama }}</td>
                        <td class="py-3 px-4 text-slate-600 tabular-nums">
                            {{ item.kegiatan_selesai }} / {{ item.kegiatan_total }} ({{ item.monev_persen }}%)
                        </td>
                        <td class="py-3 px-4 text-slate-600 tabular-nums">{{ item.serapan_persen }}%</td>
                        <td class="py-3 px-4 text-slate-700 font-medium tabular-nums">{{ formatRupiah(item.realisasi) }}</td>
                        <td class="py-3 px-4 text-right font-semibold text-slate-900 tabular-nums">
                            {{ item.has_activity ? `${item.skor}%` : '-' }}
                        </td>
                        <td class="py-3 px-4 text-right">
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider"
                                :class="(cardStyles[item.kategori] || cardStyles.nihil).badge"
                            >
                                {{ item.kategori_label }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { useAuthStore } from '@/stores/auth';
import { useGuideStore } from '@/stores/guide';
import { useToastStore } from '@/stores/toast';

const auth = useAuthStore();
const guide = useGuideStore();
const toast = useToastStore();
const route = useRoute();
const router = useRouter();
const sidebarOpen = ref(false);
const confirmLogoutOpen = ref(false);

const menuItems = [
    {
        name: 'super-admin.dashboard',
        to: '/super-admin/dashboard',
        label: 'DASHBOARD',
        subtitle: 'Ringkasan Sistem & Pengguna',
        icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
    },
    {
        name: 'super-admin.bidang',
        to: '/super-admin/bidang',
        label: 'MANAJEMEN BIDANG',
        subtitle: 'Buat & Kelola Detail Bidang',
        icon: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
    },
    {
        name: 'super-admin.periode',
        to: '/super-admin/periode',
        label: 'PERIODE & RENSTRA',
        subtitle: 'Acuan 1 Periode Kepengurusan',
        icon: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    },
    {
        name: 'super-admin.perencanaan',
        to: '/super-admin/perencanaan',
        label: 'RENCANA & BELANJA',
        subtitle: 'CRUD Program & NPHD per Periode',
        icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    },
    {
        name: 'super-admin.intelligence',
        to: '/super-admin/intelligence',
        label: 'DATA INTELLIGENCE',
        subtitle: 'AI Analisis, Validasi & Koordinasi',
        icon: 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z',
    },
    {
        name: 'super-admin.laporan-akhir',
        to: '/super-admin/laporan-akhir',
        label: 'LAPORAN AKHIR',
        subtitle: 'AI Monev, Intervensi & PDF',
        icon: 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
    },
    {
        name: 'super-admin.tutorial',
        to: '/super-admin/tutorial',
        label: 'PANDUAN & PRESENTASI',
        subtitle: 'Tutorial Rinci, SOP & Suara',
        icon: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
    },
    {
        name: 'super-admin.it-tools',
        to: '/super-admin/it-tools',
        label: 'IT TOOLS',
        subtitle: 'Terkunci · Debug, Log & Keamanan',
        icon: 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',
    },
];

const currentSectionLabel = computed(() => {
    const found = menuItems.find((item) => item.name === route.name);
    if (!found) return 'Dashboard';
    return found.label
        .toLowerCase()
        .replace(/\b\w/g, (c) => c.toUpperCase());
});

function isActive(item) {
    return route.name === item.name;
}

function switchToRenbang() {
    sidebarOpen.value = false;
    toast.info('Beralih ke Workspace Renbang', 'Anda mengakses panel Admin Renbang sebagai Super Admin.');
    router.push('/admin/monitoring');
}

async function handleLogout() {
    await auth.logout();
    confirmLogoutOpen.value = false;
    router.push('/login');
}
</script>

<template>
    <div class="min-h-screen bg-slate-50 flex text-slate-900">
        <!-- Mobile backdrop -->
        <div
            v-if="sidebarOpen"
            @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-slate-900/30 backdrop-blur-xs lg:hidden"
        />

        <!-- Sidebar -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200/80 flex flex-col transition-transform duration-200 lg:static lg:translate-x-0',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
            ]"
        >
            <div class="h-16 px-4 border-b border-slate-200/80 flex items-center gap-3">
                <img
                    src="/logo.png"
                    alt="Logo Gerakan Pramuka Kwarda Jawa Barat"
                    class="w-9 h-9 object-contain shrink-0"
                />
                <div class="min-w-0">
                    <span class="font-bold text-xs tracking-tight text-slate-900 block leading-tight truncate">
                        SUPER ADMIN
                    </span>
                    <span class="text-[11px] text-slate-500 block leading-tight mt-0.5 truncate">
                        Kwarda Jawa Barat
                    </span>
                </div>
            </div>

            <div class="px-4 pt-6 pb-2">
                <span class="text-[10px] font-semibold uppercase tracking-widest text-slate-400">
                    Workspace Menu
                </span>
            </div>

            <nav class="flex-1 px-3 space-y-1.5">
                <RouterLink
                    v-for="item in menuItems"
                    :key="item.name"
                    :to="item.to"
                    @click="sidebarOpen = false"
                    :class="[
                        'flex items-start gap-3 rounded-xl px-3 py-3 transition',
                        isActive(item)
                            ? 'bg-slate-900 text-white shadow-sm'
                            : 'text-slate-700 hover:bg-slate-100',
                    ]"
                >
                    <svg
                        class="w-4 h-4 shrink-0 mt-0.5"
                        :class="isActive(item) ? 'text-purple-300' : 'text-slate-400'"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.8"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" :d="item.icon" />
                    </svg>
                    <div class="min-w-0">
                        <span class="block text-xs font-bold tracking-wide leading-tight">
                            {{ item.label }}
                        </span>
                        <span
                            class="block text-[11px] leading-snug mt-0.5 truncate"
                            :class="isActive(item) ? 'text-slate-300' : 'text-slate-400'"
                        >
                            {{ item.subtitle }}
                        </span>
                    </div>
                </RouterLink>
            </nav>

            <div class="px-3 pb-3">
                <button
                    type="button"
                    @click="switchToRenbang"
                    class="w-full flex items-center justify-between gap-2.5 rounded-xl border border-purple-200 bg-purple-50/80 px-3 py-2.5 text-left hover:bg-purple-100/80 hover:border-purple-300 transition"
                >
                    <div class="min-w-0">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-purple-700">
                            Switch Workspace
                        </span>
                        <span class="block text-xs font-bold text-slate-900 truncate mt-0.5">
                            Buka Panel Renbang
                        </span>
                    </div>
                    <svg class="w-4 h-4 text-purple-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </button>
            </div>

            <div class="p-4 border-t border-slate-200/80">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-purple-700 text-white text-xs font-semibold flex items-center justify-center shrink-0">
                        {{ (auth.user?.name || 'S').charAt(0).toUpperCase() }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-slate-900 truncate">{{ auth.user?.name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ auth.user?.email }}</p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex-1 min-w-0 flex flex-col">
            <header class="h-16 bg-white border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = !sidebarOpen"
                        class="lg:hidden rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50"
                        aria-label="Buka menu"
                    >
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900 truncate">
                            Bidang Perencanaan dan Pengembangan
                            <span class="text-slate-300 mx-1.5 font-normal">/</span>
                            <span class="text-purple-700">{{ currentSectionLabel }}</span>
                        </p>
                        <p class="text-xs text-slate-500 truncate">
                            Gerakan Pramuka Kwarda Jawa Barat
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        data-guide-ignore="true"
                        @click="guide.toggleHoverGuide()"
                        title="Aktifkan/Matikan Panduan Kursor (sorot menu/chart untuk penjelasan & suara)"
                        class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                        :class="guide.hoverGuideEnabled ? 'border-emerald-500 bg-emerald-600 text-white shadow-xs' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'"
                    >
                        <span class="hidden md:inline">{{ guide.hoverGuideEnabled ? 'Panduan Kursor: ON' : 'Panduan Kursor' }}</span>
                        <span class="md:hidden">Panduan</span>
                    </button>
                    <button
                        type="button"
                        data-guide-ignore="true"
                        @click="guide.tourActive ? guide.stopTour() : guide.startTour(router, 'super_admin')"
                        title="Jalankan Auto-Jelajah semua fitur RENBANG dengan narasi suara"
                        class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                        :class="guide.tourActive ? 'border-rose-500 bg-rose-600 text-white' : 'border-indigo-200 bg-indigo-50 text-indigo-800 hover:bg-indigo-100'"
                    >
                        <span class="hidden md:inline">{{ guide.tourActive ? 'Hentikan Tur' : 'Auto-Jelajah' }}</span>
                        <span class="md:hidden">{{ guide.tourActive ? 'Stop' : 'Tur' }}</span>
                    </button>
                    <button
                        type="button"
                        @click="switchToRenbang"
                        title="Buka Workspace Admin Renbang"
                        class="inline-flex items-center gap-2 rounded-lg border border-purple-200 bg-purple-50 px-3.5 py-1.5 text-sm font-medium text-purple-800 hover:bg-purple-100 hover:border-purple-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-purple-500 transition"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                        <span class="hidden sm:inline">Switch ke Renbang</span>
                        <span class="sm:hidden">Renbang</span>
                    </button>

                    <button
                        type="button"
                        @click="confirmLogoutOpen = true"
                        :disabled="auth.loading"
                        title="Keluar dari akun"
                        class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-red-50/70 px-3.5 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100 hover:border-red-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 disabled:opacity-60 transition shrink-0"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
                            />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </div>
            </header>

            <ConfirmDialog
                :open="confirmLogoutOpen"
                title="Konfirmasi Keluar"
                message="Apakah Anda yakin ingin mengakhiri sesi dan keluar dari platform?"
                confirm-text="Ya, Keluar"
                cancel-text="Batal"
                :loading="auth.loading"
                @confirm="handleLogout"
                @cancel="confirmLogoutOpen = false"
            />

            <main class="flex-1 p-5 sm:p-8 max-w-7xl w-full mx-auto">
                <slot />
            </main>

            <footer class="px-4 sm:px-8 pb-6">
                <p class="text-center text-xs text-slate-400">
                    &copy; {{ new Date().getFullYear() }} Bidang Perencanaan dan Pengembangan Gerakan Pramuka Kwarda Jawa Barat
                </p>
            </footer>
        </div>
    </div>
</template>

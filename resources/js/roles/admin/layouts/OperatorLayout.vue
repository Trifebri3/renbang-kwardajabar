<script setup>
import { computed, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const auth = useAuthStore();
const toast = useToastStore();
const route = useRoute();
const router = useRouter();
const sidebarOpen = ref(false);
const confirmLogoutOpen = ref(false);
const isSuperAdmin = computed(() => auth.user?.role === 'super_admin');

const menuItems = [
    {
        tab: 'realisasi',
        to: '/admin/operator?tab=realisasi',
        label: 'INPUT REALISASI NPHD',
        subtitle: 'Input & Excel Ketercapaian',
        icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
    },
    {
        tab: 'bidang',
        to: '/admin/operator?tab=bidang',
        label: 'KESIAPAN BIDANG',
        subtitle: '13 Bidang & Akun Login',
        icon: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
    },
    {
        tab: 'koordinasi',
        to: '/admin/operator?tab=koordinasi',
        label: 'KOORDINASI & TINDAK LANJUT',
        subtitle: 'Kendala, PIC & Batas Waktu',
        icon: 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
    },
    {
        tab: 'intelligence',
        to: '/admin/operator?tab=intelligence',
        label: 'DATA INTELLIGENCE (AI)',
        subtitle: 'Konsolidasi, LLM & Validasi',
        icon: 'M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z',
    },
];

const activeTab = computed(() => {
    const t = String(route.query.tab || 'realisasi');
    return menuItems.some((m) => m.tab === t) ? t : 'realisasi';
});

const currentSectionLabel = computed(() => {
    const found = menuItems.find((item) => item.tab === activeTab.value);
    if (!found) return 'Dashboard Operator';
    return found.label
        .toLowerCase()
        .replace(/\b\w/g, (c) => c.toUpperCase());
});

function isActive(item) {
    return route.name === 'admin.operator' && activeTab.value === item.tab;
}

function switchToRenbang() {
    sidebarOpen.value = false;
    toast.info('Kembali ke Renbang', 'Anda kembali ke workspace Monitoring & Perencanaan Renbang.');
    router.push('/admin/monitoring');
}

function switchToSuperAdmin() {
    sidebarOpen.value = false;
    toast.info('Kembali ke Super Admin', 'Anda kembali ke panel utama Super Admin.');
    router.push('/super-admin/dashboard');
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

        <!-- Clean Isolated Operator Sidebar -->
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
                        OPERATOR RENBANG
                    </span>
                    <span class="text-[11px] text-purple-700 font-medium block leading-tight mt-0.5 truncate">
                        Kwarda Jawa Barat
                    </span>
                </div>
            </div>

            <div class="px-4 pt-6 pb-2">
                <span class="text-[10px] font-semibold uppercase tracking-widest text-slate-400">
                    Operator Menu
                </span>
            </div>

            <nav class="flex-1 px-3 space-y-1.5">
                <RouterLink
                    v-for="item in menuItems"
                    :key="item.tab"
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

            <!-- Switch Workspace Controls -->
            <div class="px-3 pb-3 space-y-2">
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
                            Kembali ke Renbang
                        </span>
                    </div>
                    <svg class="w-4 h-4 text-purple-700 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5m0 0l5-5m-5 5h12" />
                    </svg>
                </button>

                <button
                    v-if="isSuperAdmin"
                    type="button"
                    @click="switchToSuperAdmin"
                    class="w-full flex items-center justify-between gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left hover:bg-slate-100 transition"
                >
                    <span class="text-xs font-semibold text-slate-700 truncate">
                        Panel Super Admin
                    </span>
                    <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 17l-5-5m0 0l5-5m-5 5h12" />
                    </svg>
                </button>
            </div>

            <div class="p-4 border-t border-slate-200/80">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-full bg-purple-700 text-white text-xs font-semibold flex items-center justify-center shrink-0">
                        {{ (auth.user?.name || 'O').charAt(0).toUpperCase() }}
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
                            Mode Operator Renbang
                            <span class="text-slate-300 mx-1.5 font-normal">/</span>
                            <span class="text-purple-700">{{ currentSectionLabel }}</span>
                        </p>
                        <p class="text-xs text-slate-500 truncate">
                            Bidang Perencanaan dan Pengembangan Gerakan Pramuka Kwarda Jawa Barat
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="switchToRenbang"
                        title="Kembali ke Workspace Renbang"
                        class="inline-flex items-center gap-2 rounded-lg border border-purple-200 bg-purple-50 px-3 py-1.5 text-xs sm:text-sm font-medium text-purple-800 hover:bg-purple-100 hover:border-purple-300 transition"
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
                        class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-red-50/70 px-3 py-1.5 text-xs sm:text-sm font-medium text-red-700 hover:bg-red-100 hover:border-red-300 disabled:opacity-60 transition shrink-0"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
                            />
                        </svg>
                        <span class="hidden sm:inline">Keluar</span>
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

            <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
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

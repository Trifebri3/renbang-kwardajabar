<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import SuperAdminLayout from '../layouts/SuperAdminLayout.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();

const unlocked = ref(false);
const checking = ref(true);
const loading = ref(false);
const accessCode = ref('');
const showCode = ref(false);
const remainingSeconds = ref(0);
const activeTab = ref('security');
const itData = ref(null);

let timerHandle = null;

const formattedCountdown = computed(() => {
    const mins = Math.floor(remainingSeconds.value / 60);
    const secs = remainingSeconds.value % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

function stopCountdown() {
    if (timerHandle) {
        clearInterval(timerHandle);
        timerHandle = null;
    }
}

function startCountdown(seconds) {
    stopCountdown();
    remainingSeconds.value = Math.max(0, Number(seconds || 0));
    if (remainingSeconds.value <= 0) {
        handleSessionExpired();
        return;
    }
    timerHandle = setInterval(() => {
        remainingSeconds.value -= 1;
        if (remainingSeconds.value <= 0) {
            handleSessionExpired();
        }
    }, 1000);
}

function handleSessionExpired() {
    stopCountdown();
    unlocked.value = false;
    itData.value = null;
    remainingSeconds.value = 0;
    toast.warning('Sesi IT Tools Berakhir', 'Akses IT Tools otomatis dikunci demi keamanan.');
}

async function checkStatus() {
    checking.value = true;
    try {
        const { data } = await api.get('/api/super-admin/it-tools/status');
        unlocked.value = Boolean(data.unlocked);
        if (unlocked.value) {
            startCountdown(data.expires_in_seconds);
            await fetchItData();
        }
    } catch {
        unlocked.value = false;
    } finally {
        checking.value = false;
    }
}

async function submitUnlock() {
    if (!accessCode.value.trim()) return;
    loading.value = true;
    try {
        const { data } = await api.post('/api/super-admin/it-tools/unlock', {
            code: accessCode.value.trim(),
        });
        accessCode.value = '';
        unlocked.value = true;
        toast.success('IT Tools Terbuka', data.message);
        startCountdown(data.expires_in_seconds);
        await fetchItData();
    } catch (error) {
        toast.error('Akses Ditolak', error.response?.data?.message || 'Kode akses salah.');
        accessCode.value = '';
    } finally {
        loading.value = false;
    }
}

async function lockNow() {
    stopCountdown();
    try {
        await api.post('/api/super-admin/it-tools/lock');
    } catch {
        // ignore
    }
    unlocked.value = false;
    itData.value = null;
    remainingSeconds.value = 0;
    toast.info('IT Tools Dikunci', 'Sesi debug & telemetri telah ditutup.');
}

async function fetchItData() {
    loading.value = true;
    try {
        const { data } = await api.get('/api/super-admin/it-tools');
        itData.value = data;
        startCountdown(data.expires_in_seconds);
    } catch (error) {
        if (error.response?.status === 423) {
            handleSessionExpired();
        } else {
            toast.error('Gagal memuat data teknis', error.response?.data?.message || 'Terjadi kesalahan.');
        }
    } finally {
        loading.value = false;
    }
}

async function clearLogs(target) {
    loading.value = true;
    try {
        const { data } = await api.post('/api/super-admin/it-tools/clear-logs', { target });
        toast.success('Log Dibersihkan', data.message);
        await fetchItData();
    } catch (error) {
        if (error.response?.status === 423) {
            handleSessionExpired();
        } else {
            toast.error('Gagal membersihkan log', error.response?.data?.message || 'Terjadi kesalahan.');
        }
    } finally {
        loading.value = false;
    }
}

onMounted(checkStatus);
onBeforeUnmount(stopCountdown);
</script>

<template>
    <SuperAdminLayout>
        <!-- LOADING CHECK -->
        <div v-if="checking" class="bg-white rounded-2xl border border-slate-200/80 p-8 text-center text-sm text-slate-500">
            Memeriksa status kunci keamanan IT Tools...
        </div>

        <!-- LOCK SCREEN -->
        <div v-else-if="!unlocked" class="max-w-md mx-auto mt-8 bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-5">
            <div class="w-12 h-12 rounded-2xl bg-slate-900 text-purple-300 flex items-center justify-center mx-auto">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>

            <div class="text-center space-y-1">
                <p class="text-[11px] font-bold uppercase tracking-widest text-purple-700">Restricted Access</p>
                <h1 class="text-xl font-bold text-slate-900">IT Tools &amp; System Telemetry</h1>
                <p class="text-xs text-slate-500">
                    Masukkan kode akses khusus untuk membuka log keamanan, error, performa, dan debug sistem. Sesi otomatis keluar setelah 15 menit.
                </p>
            </div>

            <form @submit.prevent="submitUnlock" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode Akses IT</label>
                    <div class="relative">
                        <input
                            v-model="accessCode"
                            :type="showCode ? 'text' : 'password'"
                            required
                            autocomplete="off"
                            placeholder="••••••"
                            class="w-full rounded-xl border border-slate-300 px-4 py-2.5 pr-16 text-sm tracking-widest font-mono focus:border-purple-700 focus:outline-none focus:ring-2 focus:ring-purple-700/15"
                        />
                        <button
                            type="button"
                            @click="showCode = !showCode"
                            class="absolute inset-y-0 right-3 text-xs font-medium text-slate-500 hover:text-slate-700"
                        >
                            {{ showCode ? 'Sembunyikan' : 'Lihat' }}
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full rounded-xl bg-slate-900 py-2.5 text-sm font-semibold text-white hover:bg-purple-700 disabled:opacity-60 transition"
                >
                    {{ loading ? 'Memverifikasi...' : 'Buka IT Tools' }}
                </button>
            </form>
        </div>

        <!-- UNLOCKED IT TOOLS DASHBOARD -->
        <div v-else class="space-y-6">
            <!-- Header + Countdown Timer -->
            <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-purple-950 text-white p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-200">
                        IT Tools · Debug, Log Keamanan, Error &amp; Performa
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold mt-1">
                        System Telemetry &amp; Diagnostics
                    </h1>
                    <p class="text-xs text-slate-300 mt-1">
                        Rekaman teknis request API, status keamanan (401/403/impersonate/unlock), error sistem, dan performa server.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <div class="rounded-xl bg-white/10 border border-white/15 px-3.5 py-2 text-xs font-mono">
                        Auto-Lock: <strong class="text-purple-200">{{ formattedCountdown }}</strong>
                    </div>
                    <button
                        type="button"
                        @click="fetchItData"
                        :disabled="loading"
                        class="rounded-xl bg-purple-700 hover:bg-purple-600 px-3.5 py-2 text-xs font-semibold text-white transition"
                    >
                        {{ loading ? 'Memuat...' : 'Segarkan' }}
                    </button>
                    <button
                        type="button"
                        @click="lockNow"
                        class="rounded-xl bg-white text-slate-900 hover:bg-slate-100 px-3.5 py-2 text-xs font-semibold transition"
                    >
                        Kunci Sekarang
                    </button>
                </div>
            </div>

            <!-- 5 Metrics Cards -->
            <div v-if="itData?.metrics" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Rekaman</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ itData.metrics.total_recorded }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Avg Latency</p>
                    <p class="text-2xl font-bold text-purple-700 mt-1 tabular-nums">{{ itData.metrics.avg_duration_ms }} ms</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Max Latency</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ itData.metrics.max_duration_ms }} ms</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Event Keamanan</p>
                    <p class="text-2xl font-bold text-amber-700 mt-1 tabular-nums">{{ itData.metrics.security_count }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Event Error</p>
                    <p class="text-2xl font-bold text-rose-700 mt-1 tabular-nums">{{ itData.metrics.error_count }}</p>
                </div>
            </div>

            <!-- Tabs -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-1.5 shadow-2xs flex flex-nowrap sm:flex-wrap overflow-x-auto gap-1">
                <button
                    type="button"
                    @click="activeTab = 'security'"
                    :class="activeTab === 'security' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-3.5 py-2 text-xs font-semibold transition whitespace-nowrap shrink-0"
                >
                    Keamanan &amp; Audit ({{ itData?.security_logs?.length || 0 }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'errors'"
                    :class="activeTab === 'errors' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-3.5 py-2 text-xs font-semibold transition whitespace-nowrap shrink-0"
                >
                    Errors &amp; laravel.log ({{ itData?.error_logs?.length || 0 }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'performance'"
                    :class="activeTab === 'performance' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-3.5 py-2 text-xs font-semibold transition whitespace-nowrap shrink-0"
                >
                    Performa &amp; Request ({{ itData?.performance_logs?.length || 0 }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'system'"
                    :class="activeTab === 'system' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-3.5 py-2 text-xs font-semibold transition whitespace-nowrap shrink-0"
                >
                    Sistem &amp; Server
                </button>
            </div>

            <!-- TAB: SECURITY / ERRORS / PERFORMANCE TABLE -->
            <div v-if="activeTab !== 'system'" class="space-y-5">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">
                            {{
                                activeTab === 'security'
                                    ? 'Rekaman Keamanan & Audit Akses'
                                    : activeTab === 'errors'
                                      ? 'Rekaman Error (4xx / 5xx)'
                                      : 'Rekaman Performa & Latency Request'
                            }}
                        </h2>
                        <button
                            type="button"
                            @click="clearLogs('telemetry')"
                            class="text-xs font-semibold text-rose-600 hover:text-rose-700"
                        >
                            Bersihkan Telemetri
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/70 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="py-2.5 px-4">Waktu</th>
                                    <th class="py-2.5 px-4">Level</th>
                                    <th class="py-2.5 px-4">Pesan / Endpoint</th>
                                    <th class="py-2.5 px-4">Pengguna / IP</th>
                                    <th class="py-2.5 px-4 text-right">Performa</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="log in activeTab === 'security'
                                        ? itData?.security_logs || []
                                        : activeTab === 'errors'
                                          ? itData?.error_logs || []
                                          : itData?.performance_logs || []"
                                    :key="log.id"
                                    class="hover:bg-slate-50/70"
                                >
                                    <td class="py-2.5 px-4 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                        {{ new Date(log.created_at).toLocaleString('id-ID') }}
                                    </td>
                                    <td class="py-2.5 px-4 whitespace-nowrap">
                                        <span
                                            class="rounded px-2 py-0.5 text-[10px] font-bold uppercase"
                                            :class="
                                                log.level === 'critical' || log.level === 'error'
                                                    ? 'bg-rose-50 text-rose-700'
                                                    : log.level === 'warning'
                                                      ? 'bg-amber-50 text-amber-800'
                                                      : 'bg-slate-100 text-slate-700'
                                            "
                                        >
                                            {{ log.level }} · {{ log.status_code ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-4 font-mono text-[11px] text-slate-900">
                                        {{ log.message }}
                                    </td>
                                    <td class="py-2.5 px-4 text-[11px] text-slate-600 whitespace-nowrap">
                                        {{ log.user?.email || 'Guest' }} · {{ log.ip_address || '-' }}
                                    </td>
                                    <td class="py-2.5 px-4 text-right font-mono text-[11px] text-purple-700 whitespace-nowrap">
                                        {{ log.duration_ms }} ms · {{ log.memory_mb }} MB
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Laravel.log Tail when on Errors tab -->
                <div v-if="activeTab === 'errors'" class="bg-slate-900 text-slate-100 rounded-2xl p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-purple-200">
                            Tail: storage/logs/laravel.log (60 baris terakhir)
                        </h3>
                        <button type="button" @click="clearLogs('laravel')" class="text-xs text-rose-300 hover:text-rose-200 font-semibold">
                            Kosongkan laravel.log
                        </button>
                    </div>
                    <pre class="text-[11px] font-mono overflow-x-auto max-h-72 leading-relaxed text-slate-300">{{ (itData?.laravel_log_tail || []).join('\n') || 'Log kosong / bersih.' }}</pre>
                </div>
            </div>

            <!-- TAB: SYSTEM & SERVER -->
            <div v-else-if="itData?.system" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 space-y-2">
                    <h3 class="font-bold text-slate-900">Runtime &amp; Framework</h3>
                    <p class="text-slate-600">PHP: <strong class="text-slate-900">{{ itData.system.php_version }}</strong></p>
                    <p class="text-slate-600">Laravel: <strong class="text-slate-900">{{ itData.system.laravel_version }}</strong></p>
                    <p class="text-slate-600">Environment: <strong class="text-purple-700">{{ itData.system.app_env }}</strong> (Debug: {{ itData.system.app_debug ? 'ON' : 'OFF' }})</p>
                    <p class="text-slate-600 truncate">URL: <strong class="text-slate-900">{{ itData.system.app_url }}</strong></p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 space-y-2">
                    <h3 class="font-bold text-slate-900">Database &amp; Drivers</h3>
                    <p class="text-slate-600">DB: <strong class="text-slate-900">{{ itData.system.db_connection }}</strong> ({{ itData.system.db_status }} · {{ itData.system.db_latency_ms }} ms)</p>
                    <p class="text-slate-600">Session: <strong class="text-slate-900">{{ itData.system.session_driver }}</strong></p>
                    <p class="text-slate-600">Cache: <strong class="text-slate-900">{{ itData.system.cache_driver }}</strong></p>
                    <p class="text-slate-600">Queue: <strong class="text-slate-900">{{ itData.system.queue_driver }}</strong></p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 space-y-2">
                    <h3 class="font-bold text-slate-900">Resource &amp; Kapasitas</h3>
                    <p class="text-slate-600">Memory Limit: <strong class="text-slate-900">{{ itData.system.memory_limit }}</strong></p>
                    <p class="text-slate-600">Peak Memory Request: <strong class="text-purple-700">{{ itData.system.memory_peak_mb }} MB</strong></p>
                    <p class="text-slate-600">Disk Free / Total: <strong class="text-slate-900">{{ itData.system.disk_free_gb ?? '-' }} GB / {{ itData.system.disk_total_gb ?? '-' }} GB</strong></p>
                </div>
            </div>
        </div>
    </SuperAdminLayout>
</template>

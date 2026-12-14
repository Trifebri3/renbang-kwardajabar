import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import api, { ensureCsrfCookie } from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);
    const initialized = ref(false);
    const loading = ref(false);
    const errors = ref({});
    const statusMessage = ref('');

    const isAuthenticated = computed(() => Boolean(user.value));

    function clearFeedback() {
        errors.value = {};
        statusMessage.value = '';
    }

    function extractErrors(error) {
        if (error.response?.status === 422 && error.response.data?.errors) {
            errors.value = error.response.data.errors;
            const firstField = Object.values(error.response.data.errors)[0];
            return Array.isArray(firstField) ? firstField[0] : 'Periksa kembali data yang Anda masukkan.';
        }
        const message = error.response?.data?.message || 'Terjadi kesalahan. Silakan coba lagi.';
        errors.value = { general: [message] };
        return message;
    }

    async function fetchUser() {
        try {
            const { data } = await api.get('/api/user');
            user.value = data;
        } catch {
            user.value = null;
        } finally {
            initialized.value = true;
        }
    }

    async function login(credentials) {
        const toast = useToastStore();
        clearFeedback();
        loading.value = true;
        try {
            await ensureCsrfCookie();
            await api.post('/login', credentials);
            await fetchUser();
            if (!user.value) {
                const msg = 'Sesi login tidak terbaca. Periksa APP_URL, SANCTUM_STATEFUL_DOMAINS, dan konfigurasi cookie HTTPS di .env server.';
                errors.value = { general: [msg] };
                toast.error('Sesi tidak aktif', msg);
                return false;
            }
            toast.success('Berhasil masuk', `Selamat datang, ${user.value.name}.`);
            return true;
        } catch (error) {
            const message = extractErrors(error);
            toast.error('Gagal masuk', message);
            return false;
        } finally {
            loading.value = false;
        }
    }

    async function register(payload) {
        const toast = useToastStore();
        clearFeedback();
        loading.value = true;
        try {
            await ensureCsrfCookie();
            await api.post('/register', payload);
            await fetchUser();
            if (!user.value) {
                const msg = 'Akun dibuat tetapi sesi tidak terbaca. Periksa konfigurasi Sanctum/cookie di .env server.';
                errors.value = { general: [msg] };
                toast.error('Sesi tidak aktif', msg);
                return false;
            }
            toast.success('Pendaftaran berhasil', 'Akun Anda telah dibuat dan aktif.');
            return true;
        } catch (error) {
            const message = extractErrors(error);
            toast.error('Pendaftaran gagal', message);
            return false;
        } finally {
            loading.value = false;
        }
    }

    async function logout() {
        const toast = useToastStore();
        loading.value = true;
        try {
            await ensureCsrfCookie();
            await api.post('/logout');
            toast.info('Anda telah keluar', 'Sesi Anda berhasil diakhiri.');
        } catch (error) {
            const message = extractErrors(error);
            toast.error('Gagal keluar', message);
        } finally {
            user.value = null;
            loading.value = false;
        }
    }

    async function forgotPassword(email) {
        const toast = useToastStore();
        clearFeedback();
        loading.value = true;
        try {
            await ensureCsrfCookie();
            const { data } = await api.post('/forgot-password', { email });
            const msg = data.status || 'Tautan reset kata sandi telah dikirim ke email Anda.';
            statusMessage.value = msg;
            toast.success('Tautan terkirim', msg);
            return true;
        } catch (error) {
            const message = extractErrors(error);
            toast.error('Gagal mengirim tautan', message);
            return false;
        } finally {
            loading.value = false;
        }
    }

    async function resetPassword(payload) {
        const toast = useToastStore();
        clearFeedback();
        loading.value = true;
        try {
            await ensureCsrfCookie();
            const { data } = await api.post('/reset-password', payload);
            const msg = data.status || 'Kata sandi berhasil diperbarui. Silakan masuk.';
            statusMessage.value = msg;
            toast.success('Kata sandi diperbarui', msg);
            return true;
        } catch (error) {
            const message = extractErrors(error);
            toast.error('Gagal memperbarui kata sandi', message);
            return false;
        } finally {
            loading.value = false;
        }
    }

    async function impersonateUser(userId) {
        const toast = useToastStore();
        loading.value = true;
        try {
            await ensureCsrfCookie();
            const { data } = await api.post(`/api/super-admin/impersonate/${userId}`);
            user.value = data.user;
            toast.success('Mode Impersonate Aktif', data.message);
            return data.user;
        } catch (error) {
            const message = error.response?.data?.message || 'Gagal melakukan impersonate akun.';
            toast.error('Gagal Impersonate', message);
            return null;
        } finally {
            loading.value = false;
        }
    }

    async function leaveImpersonation() {
        const toast = useToastStore();
        loading.value = true;
        try {
            await ensureCsrfCookie();
            const { data } = await api.post('/api/impersonate/leave');
            user.value = data.user;
            toast.info('Kembali ke Super Admin', data.message);
            return data.user;
        } catch (error) {
            const message = error.response?.data?.message || 'Gagal keluar dari mode impersonate.';
            toast.error('Gagal Keluar Impersonate', message);
            return null;
        } finally {
            loading.value = false;
        }
    }

    return {
        user,
        initialized,
        loading,
        errors,
        statusMessage,
        isAuthenticated,
        clearFeedback,
        fetchUser,
        login,
        register,
        logout,
        forgotPassword,
        resetPassword,
        impersonateUser,
        leaveImpersonation,
    };
});

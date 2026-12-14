<script setup>
import { reactive } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const form = reactive({
    token: String(route.params.token || ''),
    email: typeof route.query.email === 'string' ? route.query.email : '',
    password: '',
    password_confirmation: '',
});

async function handleSubmit() {
    const ok = await auth.resetPassword(form);
    if (ok) {
        router.push('/login');
    }
}
</script>

<template>
    <AuthLayout>
        <div class="mb-6">
            <h2 class="text-xl font-semibold text-slate-900">Atur Ulang Kata Sandi</h2>
            <p class="text-sm text-slate-500 mt-1">Masukkan kata sandi baru untuk akun Anda.</p>
        </div>

        <div
            v-if="auth.errors.general"
            class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700"
        >
            {{ auth.errors.general[0] }}
        </div>

        <form @submit.prevent="handleSubmit" class="space-y-4">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Email
                </label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20"
                />
                <p v-if="auth.errors.email" class="mt-1.5 text-xs text-red-600">
                    {{ auth.errors.email[0] }}
                </p>
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Kata Sandi Baru
                </label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20"
                />
                <p v-if="auth.errors.password" class="mt-1.5 text-xs text-red-600">
                    {{ auth.errors.password[0] }}
                </p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Konfirmasi Kata Sandi
                </label>
                <input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20"
                />
            </div>

            <button
                type="submit"
                :disabled="auth.loading"
                class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed transition"
            >
                {{ auth.loading ? 'Menyimpan...' : 'Simpan Kata Sandi' }}
            </button>
        </form>
    </AuthLayout>
</template>

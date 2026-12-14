<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { getRoleDashboardPath } from '@/roles';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const showPassword = ref(false);
const form = reactive({
    email: '',
    password: '',
    remember: false,
});

async function handleSubmit() {
    const ok = await auth.login(form);
    if (ok) {
        const defaultPath = getRoleDashboardPath(auth.user?.role);
        const redirect = typeof route.query.redirect === 'string' && route.query.redirect !== '/dashboard'
            ? route.query.redirect
            : defaultPath;
        router.push(redirect);
    }
}
</script>

<template>
    <AuthLayout>
        <div class="mb-6">
            <h2 class="text-xl font-semibold text-slate-900">Masuk ke Akun</h2>
            <p class="text-sm text-slate-500 mt-1">Masukkan email dan kata sandi Anda untuk melanjutkan.</p>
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
                    autocomplete="email"
                    required
                    placeholder="nama@kwardajabar.id"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20"
                />
                <p v-if="auth.errors.email" class="mt-1.5 text-xs text-red-600">
                    {{ auth.errors.email[0] }}
                </p>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-sm font-medium text-slate-700">
                        Kata Sandi
                    </label>
                    <RouterLink
                        to="/forgot-password"
                        class="text-xs font-medium text-amber-700 hover:text-amber-800"
                    >
                        Lupa kata sandi?
                    </RouterLink>
                </div>
                <div class="relative">
                    <input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        autocomplete="current-password"
                        required
                        placeholder="••••••••"
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 pr-16 text-sm text-slate-900 placeholder:text-slate-400 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-500/20"
                    />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        class="absolute inset-y-0 right-3 flex items-center text-xs font-medium text-slate-500 hover:text-slate-700"
                    >
                        {{ showPassword ? 'Tutup' : 'Lihat' }}
                    </button>
                </div>
                <p v-if="auth.errors.password" class="mt-1.5 text-xs text-red-600">
                    {{ auth.errors.password[0] }}
                </p>
            </div>

            <div class="flex items-center">
                <input
                    id="remember"
                    v-model="form.remember"
                    type="checkbox"
                    class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                />
                <label for="remember" class="ml-2 text-sm text-slate-600">
                    Ingat saya
                </label>
            </div>

            <button
                type="submit"
                :disabled="auth.loading"
                class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed transition"
            >
                {{ auth.loading ? 'Memproses...' : 'Masuk' }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-500">
            Belum punya akun?
            <RouterLink to="/register" class="font-semibold text-amber-700 hover:text-amber-800">
                Daftar sekarang
            </RouterLink>
        </p>
    </AuthLayout>
</template>

<script setup>
import { ref } from 'vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const email = ref('');

async function handleSubmit() {
    await auth.forgotPassword(email.value);
}
</script>

<template>
    <AuthLayout>
        <div class="mb-6">
            <h2 class="text-xl font-semibold text-slate-900">Lupa Kata Sandi</h2>
            <p class="text-sm text-slate-500 mt-1">
                Masukkan email Anda untuk menerima tautan reset kata sandi.
            </p>
        </div>

        <div
            v-if="auth.statusMessage"
            class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700"
        >
            {{ auth.statusMessage }}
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
                    v-model="email"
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

            <button
                type="submit"
                :disabled="auth.loading"
                class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed transition"
            >
                {{ auth.loading ? 'Mengirim...' : 'Kirim Tautan Reset' }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-500">
            <RouterLink to="/login" class="font-semibold text-amber-700 hover:text-amber-800">
                Kembali ke halaman login
            </RouterLink>
        </p>
    </AuthLayout>
</template>

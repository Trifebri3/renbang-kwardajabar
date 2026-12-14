<script setup>
defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: 'Konfirmasi' },
    message: { type: String, default: '' },
    confirmText: { type: String, default: 'Ya, Lanjutkan' },
    cancelText: { type: String, default: 'Batal' },
    loading: { type: Boolean, default: false },
});

const emit = defineEmits(['confirm', 'cancel']);
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
        >
            <div
                @click="!loading && emit('cancel')"
                class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"
            />
            <div class="relative z-10 w-full max-w-sm rounded-2xl bg-white border border-slate-200 p-6 shadow-xl">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
                            />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">{{ title }}</h3>
                        <p v-if="message" class="text-sm text-slate-600 mt-1 leading-relaxed">
                            {{ message }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        @click="emit('cancel')"
                        :disabled="loading"
                        class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-60 transition"
                    >
                        {{ cancelText }}
                    </button>
                    <button
                        type="button"
                        @click="emit('confirm')"
                        :disabled="loading"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60 transition"
                    >
                        {{ loading ? 'Memproses...' : confirmText }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();

const styles = {
    success: {
        container: 'bg-white border-emerald-200 shadow-lg shadow-emerald-950/5',
        iconWrap: 'bg-emerald-50 text-emerald-600',
        title: 'text-slate-900',
        path: 'M5 13l4 4L19 7',
    },
    error: {
        container: 'bg-white border-red-200 shadow-lg shadow-red-950/5',
        iconWrap: 'bg-red-50 text-red-600',
        title: 'text-slate-900',
        path: 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
    },
    warning: {
        container: 'bg-white border-amber-200 shadow-lg shadow-amber-950/5',
        iconWrap: 'bg-amber-50 text-amber-600',
        title: 'text-slate-900',
        path: 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    info: {
        container: 'bg-white border-slate-200 shadow-lg shadow-slate-950/5',
        iconWrap: 'bg-slate-100 text-slate-700',
        title: 'text-slate-900',
        path: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    },
};
</script>

<template>
    <div
        aria-live="polite"
        aria-atomic="true"
        class="fixed top-4 right-4 z-50 flex flex-col gap-2.5 w-full max-w-sm pointer-events-none px-4 sm:px-0"
    >
        <TransitionGroup
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-4"
            enter-to-class="translate-y-0 opacity-100 sm:translate-x-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-for="item in toast.items"
                :key="item.id"
                role="alert"
                class="pointer-events-auto rounded-xl border p-4 flex items-start gap-3"
                :class="styles[item.type]?.container || styles.info.container"
            >
                <div
                    class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                    :class="styles[item.type]?.iconWrap || styles.info.iconWrap"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            :d="styles[item.type]?.path || styles.info.path"
                        />
                    </svg>
                </div>

                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold" :class="styles[item.type]?.title || 'text-slate-900'">
                        {{ item.title }}
                    </p>
                    <p v-if="item.message" class="text-xs text-slate-600 mt-0.5 leading-relaxed">
                        {{ item.message }}
                    </p>
                </div>

                <button
                    type="button"
                    @click="toast.remove(item.id)"
                    class="rounded-lg p-1 text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition shrink-0"
                    aria-label="Tutup notifikasi"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>

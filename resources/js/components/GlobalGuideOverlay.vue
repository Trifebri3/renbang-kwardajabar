<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useGuideStore } from '@/stores/guide';

const guide = useGuideStore();
const router = useRouter();

const cursorX = ref(0);
const cursorY = ref(0);
let lastSpokenTitle = '';
let speakDebounceTimer = null;

function handleMouseMove(e) {
    if (!guide.hoverGuideEnabled || guide.tourActive) return;

    cursorX.value = e.clientX;
    cursorY.value = e.clientY;

    const resolved = guide.resolveElementGuide(e.target);
    if (!resolved) {
        guide.hoverTargetRect = null;
        guide.hoverInfo = null;
        return;
    }

    const rect = resolved.el.getBoundingClientRect();
    guide.hoverTargetRect = {
        top: rect.top,
        left: rect.left,
        width: rect.width,
        height: rect.height,
    };

    const changed = guide.hoverInfo?.title !== resolved.title;
    guide.hoverInfo = {
        badge: resolved.badge,
        title: resolved.title,
        description: resolved.description,
    };

    if (changed && guide.voiceEnabled) {
        if (speakDebounceTimer) clearTimeout(speakDebounceTimer);
        speakDebounceTimer = setTimeout(() => {
            if (guide.hoverGuideEnabled && guide.hoverInfo?.title === resolved.title && lastSpokenTitle !== resolved.title) {
                lastSpokenTitle = resolved.title;
                guide.speak(`${resolved.title}. ${resolved.description}`);
            }
        }, 550);
    }
}

const tooltipStyle = computed(() => {
    const pad = 16;
    const width = 320;
    const estHeight = 140;
    let left = cursorX.value + pad;
    let top = cursorY.value + pad;

    if (typeof window !== 'undefined') {
        if (left + width > window.innerWidth - 12) {
            left = Math.max(12, cursorX.value - width - pad);
        }
        if (top + estHeight > window.innerHeight - 90) {
            top = Math.max(12, cursorY.value - estHeight - pad);
        }
    }

    return {
        left: `${left}px`,
        top: `${top}px`,
        width: `${width}px`,
    };
});

watch(
    () => guide.hoverGuideEnabled,
    (val) => {
        if (!val) {
            lastSpokenTitle = '';
            if (speakDebounceTimer) clearTimeout(speakDebounceTimer);
        }
    },
);

onMounted(() => {
    window.addEventListener('mousemove', handleMouseMove, { passive: true });
    guide.loadVoices();
    if (typeof window !== 'undefined' && 'speechSynthesis' in window) {
        window.speechSynthesis.onvoiceschanged = guide.loadVoices;
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('mousemove', handleMouseMove);
    if (speakDebounceTimer) clearTimeout(speakDebounceTimer);
});
</script>

<template>
    <Teleport to="body">
        <!-- Hover Highlight Ring (pointer-events-none so user can still click normally) -->
        <div
            v-if="guide.hoverGuideEnabled && !guide.tourActive && guide.hoverTargetRect"
            class="fixed z-[90] pointer-events-none rounded-xl border-2 border-purple-600 bg-purple-500/10 shadow-[0_0_0_4px_rgba(147,51,234,0.18)] transition-all duration-150"
            :style="{
                top: `${guide.hoverTargetRect.top - 2}px`,
                left: `${guide.hoverTargetRect.left - 2}px`,
                width: `${guide.hoverTargetRect.width + 4}px`,
                height: `${guide.hoverTargetRect.height + 4}px`,
            }"
        />

        <!-- Floating Hover Tooltip near Cursor -->
        <div
            v-if="guide.hoverGuideEnabled && !guide.tourActive && guide.hoverInfo"
            class="fixed z-[95] pointer-events-none rounded-2xl border border-purple-200 bg-white/95 backdrop-blur-md p-3.5 shadow-xl text-slate-900"
            :style="tooltipStyle"
        >
            <div class="flex items-center justify-between gap-2 mb-1">
                <span class="inline-flex rounded-full bg-purple-100 px-2 py-0.5 text-[10px] font-bold text-purple-800">
                    {{ guide.hoverInfo.badge }}
                </span>
                <span v-if="guide.isSpeaking" class="text-[10px] font-semibold text-emerald-700 animate-pulse">
                    Membacakan...
                </span>
            </div>
            <p class="text-xs font-bold text-slate-900 leading-snug">{{ guide.hoverInfo.title }}</p>
            <p class="text-[11px] text-slate-600 mt-1 leading-relaxed">{{ guide.hoverInfo.description }}</p>
        </div>

        <!-- Tour Spotlight Highlight -->
        <div
            v-if="guide.tourActive && guide.tourTargetRect"
            class="fixed z-[88] pointer-events-none rounded-2xl border-2 border-purple-500 shadow-[0_0_0_9999px_rgba(15,23,42,0.38)] transition-all duration-300"
            :style="{
                top: `${guide.tourTargetRect.top}px`,
                left: `${guide.tourTargetRect.left}px`,
                width: `${guide.tourTargetRect.width}px`,
                height: `${guide.tourTargetRect.height}px`,
            }"
        />

        <!-- Floating Bottom Control Dock -->
        <div
            v-if="guide.hoverGuideEnabled || guide.tourActive"
            data-guide-ignore="true"
            class="fixed bottom-4 left-1/2 -translate-x-1/2 z-[100] w-[95vw] max-w-4xl rounded-2xl border border-slate-700/80 bg-slate-900/95 backdrop-blur-md text-white px-4 py-3 shadow-2xl"
        >
            <!-- Auto-Tour Mode Dock -->
            <div v-if="guide.tourActive && guide.currentTourStep" class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="inline-flex rounded-full bg-purple-600 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider shrink-0">
                            {{ guide.currentTourStep.badge }} ({{ guide.tourStepIndex + 1 }}/{{ guide.tourSteps.length }})
                        </span>
                        <p class="text-xs sm:text-sm font-bold truncate">{{ guide.currentTourStep.title }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                        <button
                            type="button"
                            @click="guide.prevStep(router)"
                            :disabled="guide.tourStepIndex === 0"
                            class="rounded-lg bg-white/10 hover:bg-white/20 disabled:opacity-40 px-2.5 py-1 text-[11px] font-semibold"
                        >
                            &larr; Prev
                        </button>
                        <button
                            type="button"
                            @click="guide.tourPaused ? guide.resumeTour(router) : guide.pauseTour()"
                            class="rounded-lg px-3 py-1 text-[11px] font-bold"
                            :class="guide.tourPaused ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-amber-500 hover:bg-amber-600 text-slate-950'"
                        >
                            {{ guide.tourPaused ? 'Lanjutkan' : 'Jeda' }}
                        </button>
                        <button
                            type="button"
                            @click="guide.nextStep(router)"
                            :disabled="guide.tourStepIndex === guide.tourSteps.length - 1"
                            class="rounded-lg bg-white/10 hover:bg-white/20 disabled:opacity-40 px-2.5 py-1 text-[11px] font-semibold"
                        >
                            Next &rarr;
                        </button>
                        <button
                            type="button"
                            @click="guide.voiceEnabled = !guide.voiceEnabled; !guide.voiceEnabled && guide.stopSpeech()"
                            class="rounded-lg border border-white/20 px-2.5 py-1 text-[11px] font-semibold"
                            :class="guide.voiceEnabled ? 'bg-purple-600/40 text-purple-100' : 'bg-white/5 text-slate-400'"
                        >
                            {{ guide.voiceEnabled ? 'Suara: ON' : 'Suara: OFF' }}
                        </button>
                        <button
                            type="button"
                            @click="guide.stopTour()"
                            class="rounded-lg bg-rose-600 hover:bg-rose-700 px-2.5 py-1 text-[11px] font-semibold"
                        >
                            Tutup Tur
                        </button>
                    </div>
                </div>
                <p class="text-[11px] text-slate-200 leading-relaxed">
                    <span v-if="guide.isSpeaking" class="text-emerald-300 font-bold mr-1">[Membacakan]</span>
                    {{ guide.currentTourStep.narration }}
                </p>
            </div>

            <!-- Hover Guide Mode Dock -->
            <div v-else class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex rounded-full bg-emerald-500/20 border border-emerald-400/30 px-2.5 py-0.5 text-[10px] font-bold text-emerald-300">
                            Mode Panduan Kursor Aktif
                        </span>
                        <span v-if="guide.isSpeaking" class="text-[10px] text-purple-300 font-semibold animate-pulse">
                            Sedang membacakan...
                        </span>
                    </div>
                    <p class="text-xs text-slate-200 mt-1 truncate">
                        {{ guide.hoverInfo ? `${guide.hoverInfo.title}: ${guide.hoverInfo.description}` : 'Arahkan kursor ke menu, grafik/chart, tabel, atau tombol untuk melihat & mendengar penjelasannya.' }}
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="guide.voiceEnabled = !guide.voiceEnabled; !guide.voiceEnabled && guide.stopSpeech()"
                        class="rounded-lg border border-white/20 px-2.5 py-1.5 text-[11px] font-semibold"
                        :class="guide.voiceEnabled ? 'bg-purple-600/40 text-purple-100' : 'bg-white/5 text-slate-400'"
                    >
                        {{ guide.voiceEnabled ? 'Suara: ON' : 'Suara: OFF' }}
                    </button>
                    <button
                        type="button"
                        @click="guide.toggleHoverGuide(false)"
                        class="rounded-lg bg-rose-600 hover:bg-rose-700 px-3 py-1.5 text-[11px] font-semibold"
                    >
                        Matikan Panduan
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const route = useRoute();
const toast = useToastStore();

const loading = ref(true);
const submitting = ref(false);
const submitted = ref(false);
const emailSent = ref(false);
const errorMessage = ref('');
const formMeta = ref(null);
const kwarcabList = ref([]);

const payload = reactive({
    kwarcab_nama: '',
    nama_pengisi: '',
    jabatan_pengisi: '',
    email_pengisi: '',
    answers: {},
});

async function loadForm() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const { data } = await api.get(`/api/public/forms/${route.params.slug}`);
        formMeta.value = data.form;
        kwarcabList.value = data.kwarcab_list || [];
        (data.form?.fields || []).forEach((f) => {
            payload.answers[f.id] = f.type === 'number' ? 0 : '';
        });
    } catch (error) {
        errorMessage.value = error.response?.data?.message || 'Formulir tidak tersedia.';
    } finally {
        loading.value = false;
    }
}

async function handleSubmit() {
    submitting.value = true;
    try {
        const { data } = await api.post(`/api/public/forms/${route.params.slug}/submit`, payload);
        submitted.value = true;
        emailSent.value = Boolean(data.email_sent);
        toast.success('Berhasil Dikirim', data.message);
    } catch (error) {
        const firstMsg = error.response?.data?.errors
            ? Object.values(error.response.data.errors)[0]?.[0]
            : error.response?.data?.message;
        toast.error('Gagal mengirim formulir', firstMsg || 'Periksa kembali isian Anda.');
    } finally {
        submitting.value = false;
    }
}

onMounted(loadForm);
</script>

<template>
    <div class="min-h-screen bg-slate-50 py-8 px-4 sm:px-6 text-slate-900">
        <div class="max-w-2xl mx-auto space-y-5">
            <!-- Official Brand Header -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs border-t-4 border-t-purple-700 flex items-center gap-4">
                <img src="/logo.png" alt="Logo Kwarda Jabar" class="w-12 h-12 object-contain shrink-0" />
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">
                        Bidang Perencanaan dan Pengembangan · Kwarda Jawa Barat
                    </p>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900 mt-0.5">
                        {{ formMeta?.judul || 'Formulir Publik Kwarcab' }}
                    </h1>
                    <p v-if="formMeta?.deskripsi" class="text-xs sm:text-sm text-slate-500 mt-1">
                        {{ formMeta.deskripsi }}
                    </p>
                </div>
            </div>

            <div v-if="loading" class="bg-white rounded-2xl border border-slate-200/80 p-8 text-center text-sm text-slate-500">
                Memuat formulir...
            </div>

            <div v-else-if="errorMessage" class="bg-white rounded-2xl border border-rose-200 p-8 text-center space-y-2">
                <p class="text-base font-bold text-rose-700">Formulir Tidak Tersedia</p>
                <p class="text-sm text-slate-600">{{ errorMessage }}</p>
            </div>

            <div v-else-if="submitted" class="bg-white rounded-2xl border border-emerald-200 p-8 text-center space-y-3 shadow-2xs">
                <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-700 flex items-center justify-center mx-auto text-xl font-bold">
                    ✓
                </div>
                <h2 class="text-lg font-bold text-slate-900">Terima kasih, Jawaban Telah Diterima</h2>
                <p class="text-sm text-slate-600">
                    Data dari <strong>{{ payload.kwarcab_nama }}</strong> telah tersimpan dan otomatis tersinkron ke Peta Monitoring Kwarda Jawa Barat.
                </p>
                <p v-if="emailSent" class="text-xs font-medium text-purple-700">
                    Salinan jawaban telah dikirim ke email <strong>{{ payload.email_pengisi }}</strong>.
                </p>
            </div>

            <form v-else @submit.prevent="handleSubmit" class="space-y-4">
                <!-- Identitas Perwakilan Kwarcab -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs space-y-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-purple-700">
                        Identitas Perwakilan Kwartir Cabang
                    </h2>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kwartir Cabang (Kabupaten/Kota) *</label>
                        <select v-model="payload.kwarcab_nama" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm focus:border-purple-700 focus:outline-none">
                            <option value="" disabled>-- Pilih Kabupaten / Kota --</option>
                            <option v-for="k in kwarcabList" :key="k" :value="k">{{ k }}</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Pengisi *</label>
                            <input v-model="payload.nama_pengisi" type="text" required placeholder="Nama perwakilan Kwarcab" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Jabatan</label>
                            <input v-model="payload.jabatan_pengisi" type="text" placeholder="Misal: Sekretaris / Waka Renbang" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Email (untuk menerima salinan jawaban) *
                        </label>
                        <input v-model="payload.email_pengisi" type="email" required placeholder="nama@email.com" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none" />
                    </div>
                </div>

                <!-- Dynamic Form Fields -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs space-y-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-purple-700">
                        Isian Formulir (TA {{ formMeta?.tahun }})
                    </h2>

                    <div v-for="field in formMeta?.fields || []" :key="field.id">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ field.label }} <span v-if="field.required" class="text-rose-600">*</span>
                        </label>

                        <textarea
                            v-if="field.type === 'textarea'"
                            v-model="payload.answers[field.id]"
                            :required="field.required"
                            rows="3"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                        />

                        <select
                            v-else-if="field.type === 'select'"
                            v-model="payload.answers[field.id]"
                            :required="field.required"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                        >
                            <option value="" disabled>-- Pilih Jawaban --</option>
                            <option v-for="opt in field.options || []" :key="opt" :value="opt">{{ opt }}</option>
                        </select>

                        <input
                            v-else-if="field.type === 'number'"
                            v-model.number="payload.answers[field.id]"
                            type="number"
                            min="0"
                            :required="field.required"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                        />

                        <input
                            v-else
                            v-model="payload.answers[field.id]"
                            :type="field.type || 'text'"
                            :required="field.required"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                        />
                    </div>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="w-full sm:w-auto rounded-xl bg-purple-700 px-6 py-3 text-sm font-semibold text-white hover:bg-purple-800 disabled:opacity-60 transition"
                    >
                        {{ submitting ? 'Mengirim...' : 'Kirim Jawaban & Salinan Email' }}
                    </button>
                </div>
            </form>

            <p class="text-center text-xs text-slate-400 pt-2">
                &copy; {{ new Date().getFullYear() }} Bidang Perencanaan dan Pengembangan Gerakan Pramuka Kwarda Jawa Barat
            </p>
        </div>
    </div>
</template>

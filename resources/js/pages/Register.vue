<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../api';

const router = useRouter();

const form = ref({
    company_name: '',
    email: '',
    phone: '',
    npwp: '',
    business_field: '',
    classification: '',
    address: '',
    city: '',
    pic_name: '',
    password: '',
    password_confirmation: '',
});

const error = ref('');
const loading = ref(false);

const submit = async () => {
    error.value = '';
    loading.value = true;
    try {
        await api.post('/register', form.value);
        router.push({ path: '/login', query: { registered: '1' } });
    } catch (e) {
        const data = e.response?.data;
        error.value = data?.message
            || (data?.errors ? Object.values(data.errors).flat().join(' ') : 'Registrasi gagal.');
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-slate-900 p-4">
        <div class="w-full max-w-2xl">
            <div class="mb-5 text-center">
                <h1 class="text-2xl font-bold text-white">Registrasi Vendor</h1>
                <p class="mt-1 text-sm text-slate-400">
                    Daftarkan perusahaan Anda untuk mengikuti pengadaan. Setelah diverifikasi, Anda dapat mengikuti RFQ &amp; tender.
                </p>
            </div>

            <form class="card p-6" @submit.prevent="submit">
                <div v-if="error" class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ error }}
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label">Nama Perusahaan *</label>
                        <input v-model="form.company_name" class="input" placeholder="PT Contoh Abadi" required />
                    </div>
                    <div>
                        <label class="label">Email Perusahaan *</label>
                        <input v-model="form.email" type="email" class="input" placeholder="vendor@perusahaan.co.id" required />
                    </div>
                    <div>
                        <label class="label">Telepon</label>
                        <input v-model="form.phone" class="input" placeholder="021-5551234" />
                    </div>
                    <div>
                        <label class="label">NPWP</label>
                        <input v-model="form.npwp" class="input" placeholder="01.234.567.8-099.000" />
                    </div>
                    <div>
                        <label class="label">Klasifikasi</label>
                        <select v-model="form.classification" class="input">
                            <option value="">— pilih —</option>
                            <option>Kecil</option>
                            <option>Menengah</option>
                            <option>Besar</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Bidang Usaha</label>
                        <input v-model="form.business_field" class="input" placeholder="Perdagangan Umum & Perangkat IT" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Alamat</label>
                        <textarea v-model="form.address" class="input" rows="2" placeholder="Jalan, nomor, kelurahan"></textarea>
                    </div>
                    <div>
                        <label class="label">Kota</label>
                        <input v-model="form.city" class="input" placeholder="Jakarta" />
                    </div>
                    <div>
                        <label class="label">Nama PIC *</label>
                        <input v-model="form.pic_name" class="input" placeholder="Nama penanggung jawab" required />
                    </div>
                    <div>
                        <label class="label">Password *</label>
                        <input v-model="form.password" type="password" class="input" minlength="8" required />
                    </div>
                    <div>
                        <label class="label">Ulangi Password *</label>
                        <input v-model="form.password_confirmation" type="password" class="input" minlength="8" required />
                    </div>
                </div>

                <div class="mt-5 flex items-center justify-between">
                    <RouterLink to="/login" class="text-sm text-slate-500 hover:text-slate-700">← Kembali masuk</RouterLink>
                    <button type="submit" class="btn-primary" :disabled="loading">
                        {{ loading ? 'Mendaftar…' : 'Daftar Sekarang' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

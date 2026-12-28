<script setup>
import { ref, onMounted } from 'vue';
import api from '@/api';
import { rupiah, tanggal } from '@/utils';
import Modal from '../../components/Modal.vue';

const vendor = ref(null);
const user = ref(null);
const documents = ref([]);
const loading = ref(true);
const saving = ref(false);
const saved = ref(false);
const uploadMsg = ref('');

const form = ref({
    company_name: '', npwp: '', business_field: '', classification: '',
    address: '', city: '', province: '', postal_code: '', phone: '', website: '',
    pic_name: '', pic_phone: '', bank_name: '', bank_account_no: '',
    bank_account_name: '', user_name: '',
});

const docForm = ref({ doc_type: '', doc_number: '', valid_until: '' });
const docFile = ref(null);
const showUpload = ref(false);

const DOC_TYPES = ['NIB', 'NPWP', 'SIUP', 'Akta Pendirian', 'Sertifikat', 'Lainnya'];

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get('/portal/profile');
        vendor.value = data.vendor;
        user.value = data.user;
        documents.value = data.documents || [];
        Object.assign(form.value, {
            company_name: data.vendor.company_name || '',
            npwp: data.vendor.npwp || '',
            business_field: data.vendor.business_field || '',
            classification: data.vendor.classification || '',
            address: data.vendor.address || '',
            city: data.vendor.city || '',
            province: data.vendor.province || '',
            postal_code: data.vendor.postal_code || '',
            phone: data.vendor.phone || '',
            website: data.vendor.website || '',
            pic_name: data.vendor.pic_name || '',
            pic_phone: data.vendor.pic_phone || '',
            bank_name: data.vendor.bank_name || '',
            bank_account_no: data.vendor.bank_account_no || '',
            bank_account_name: data.vendor.bank_account_name || '',
            user_name: data.user?.name || '',
        });
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat profil');
    } finally {
        loading.value = false;
    }
};

const save = async () => {
    saving.value = true;
    saved.value = false;
    try {
        const { data } = await api.put('/portal/profile', form.value);
        vendor.value = data;
        saved.value = true;
        setTimeout(() => (saved.value = false), 3000);
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menyimpan');
    } finally {
        saving.value = false;
    }
};

const upload = async () => {
    if (!docFile.value) { uploadMsg.value = 'Pilih file terlebih dahulu.'; return; }
    const fd = new FormData();
    fd.append('file', docFile.value);
    fd.append('doc_type', docForm.value.doc_type);
    if (docForm.value.doc_number) fd.append('doc_number', docForm.value.doc_number);
    if (docForm.value.valid_until) fd.append('valid_until', docForm.value.valid_until);
    try {
        await api.post('/portal/documents', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
        showUpload.value = false;
        docFile.value = null;
        docForm.value = { doc_type: '', doc_number: '', valid_until: '' };
        uploadMsg.value = '';
        await load();
    } catch (e) {
        uploadMsg.value = e.response?.data?.message || 'Upload gagal.';
    }
};

onMounted(load);
</script>

<template>
    <div>
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-xl font-bold text-slate-800">Profil &amp; Legalitas Vendor</h2>
            <span class="badge" :class="vendor?.status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'">
                {{ vendor?.status === 'approved' ? 'Vendor Terverifikasi' : 'Menunggu Verifikasi' }}
            </span>
        </div>

        <div v-if="loading" class="card p-8 text-center text-slate-400">Memuat…</div>

        <template v-else-if="vendor">
            <!-- Ringkasan -->
            <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="card p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Skor Kinerja</p>
                    <p class="mt-1 text-3xl font-bold text-emerald-600">{{ vendor.score || 0 }}</p>
                </div>
                <div class="card p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Klasifikasi</p>
                    <p class="mt-1 text-xl font-semibold text-slate-800">{{ vendor.classification || '-' }}</p>
                    <p class="text-xs text-slate-400">{{ vendor.business_field || '-' }}</p>
                </div>
                <div class="card p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kode Vendor</p>
                    <p class="mt-1 font-mono text-xl font-semibold text-slate-800">{{ vendor.code }}</p>
                    <p class="text-xs text-slate-400">{{ vendor.city || '-' }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <!-- Form profil -->
                <form class="card p-5" @submit.prevent="save">
                    <h3 class="mb-4 font-semibold text-slate-800">Data Perusahaan</h3>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="label">Nama Perusahaan</label>
                            <input v-model="form.company_name" class="input" />
                        </div>
                        <div>
                            <label class="label">NPWP</label>
                            <input v-model="form.npwp" class="input" />
                        </div>
                        <div>
                            <label class="label">Telepon</label>
                            <input v-model="form.phone" class="input" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">Bidang Usaha</label>
                            <input v-model="form.business_field" class="input" />
                        </div>
                        <div>
                            <label class="label">Klasifikasi</label>
                            <select v-model="form.classification" class="input">
                                <option value="">— pilih —</option>
                                <option>Kecil</option><option>Menengah</option><option>Besar</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Website</label>
                            <input v-model="form.website" class="input" placeholder="https://" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">Alamat</label>
                            <textarea v-model="form.address" class="input" rows="2"></textarea>
                        </div>
                        <div>
                            <label class="label">Kota</label>
                            <input v-model="form.city" class="input" />
                        </div>
                        <div>
                            <label class="label">Provinsi</label>
                            <input v-model="form.province" class="input" />
                        </div>
                        <div>
                            <label class="label">Kode Pos</label>
                            <input v-model="form.postal_code" class="input" />
                        </div>
                        <div>
                            <label class="label">Nama PIC</label>
                            <input v-model="form.pic_name" class="input" />
                        </div>
                        <div>
                            <label class="label">Telepon PIC</label>
                            <input v-model="form.pic_phone" class="input" />
                        </div>
                        <div>
                            <label class="label">Nama Bank</label>
                            <input v-model="form.bank_name" class="input" />
                        </div>
                        <div>
                            <label class="label">No. Rekening</label>
                            <input v-model="form.bank_account_no" class="input" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">Atas Nama Rekening</label>
                            <input v-model="form.bank_account_name" class="input" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label">Nama Akun Login</label>
                            <input v-model="form.user_name" class="input" />
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-3">
                        <button type="submit" class="btn-primary" :disabled="saving">
                            {{ saving ? 'Menyimpan…' : 'Simpan Perubahan' }}
                        </button>
                        <span v-if="saved" class="text-sm text-emerald-600">✓ Tersimpan</span>
                    </div>
                </form>

                <!-- Dokumen legalitas -->
                <div class="card p-5">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-semibold text-slate-800">Dokumen Legalitas</h3>
                        <button class="btn-primary btn-sm" @click="showUpload = true">+ Upload Dokumen</button>
                    </div>

                    <ul class="space-y-2">
                        <li
                            v-for="doc in documents"
                            :key="doc.id"
                            class="flex items-center justify-between rounded-lg border border-slate-200 px-4 py-3"
                        >
                            <div>
                                <p class="text-sm font-semibold text-slate-700">{{ doc.doc_type }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ doc.doc_number || '-' }}
                                    <template v-if="doc.valid_until"> · berlaku s/d {{ tanggal(doc.valid_until) }}</template>
                                </p>
                            </div>
                            <span
                                class="badge"
                                :class="doc.status === 'verified' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                            >{{ doc.status === 'verified' ? 'Terverifikasi' : 'Menunggu' }}</span>
                        </li>
                        <li v-if="!documents.length" class="py-6 text-center text-sm text-slate-400">
                            Belum ada dokumen. Upload legalitas agar akun Anda diverifikasi.
                        </li>
                    </ul>
                </div>
            </div>
        </template>

        <!-- Modal upload -->
        <Modal :show="showUpload" title="Upload Dokumen Legalitas" @close="showUpload = false">
            <div v-if="uploadMsg" class="mb-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-600">{{ uploadMsg }}</div>
            <div class="mb-3">
                <label class="label">Jenis Dokumen *</label>
                <select v-model="docForm.doc_type" class="input" required>
                    <option value="">— pilih —</option>
                    <option v-for="t in DOC_TYPES" :key="t">{{ t }}</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="label">Nomor Dokumen</label>
                <input v-model="docForm.doc_number" class="input" />
            </div>
            <div class="mb-3">
                <label class="label">Berlaku Sampai</label>
                <input v-model="docForm.valid_until" type="date" class="input" />
            </div>
            <div class="mb-3">
                <label class="label">File (PDF/JPG, maks 5 MB) *</label>
                <input type="file" class="input" accept=".pdf,.jpg,.jpeg,.png" @change="docFile = $event.target.files[0]" />
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showUpload = false">Batal</button>
                <button class="btn-primary" @click="upload">Upload</button>
            </template>
        </Modal>
    </div>
</template>

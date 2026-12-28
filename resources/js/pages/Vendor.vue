<script setup>
import { ref, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../components/DataTable.vue';
import Modal from '../components/Modal.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { rupiah, tanggal } from '../utils';

const rows = ref([]);
const loading = ref(false);
const page = ref(1);
const lastPage = ref(1);
const q = ref('');
const tab = ref('all'); // all | avl | expiring

const load = async () => {
    loading.value = true;
    try {
        if (tab.value === 'avl') {
            const { data } = await api.get('/vendors/avl', { params: { q: q.value } });
            rows.value = data.data || data;
            lastPage.value = 1;
        } else if (tab.value === 'expiring') {
            const { data } = await api.get('/vendors/expiring-documents');
            rows.value = data.data || data;
            lastPage.value = 1;
        } else {
            const { data } = await api.get('/vendors', {
                params: { page: page.value, q: q.value },
            });
            rows.value = data.data || data;
            lastPage.value = data.last_page || 1;
        }
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat data vendor');
    } finally {
        loading.value = false;
    }
};

const switchTab = (t) => {
    tab.value = t;
    page.value = 1;
    load();
};

const goPage = (p) => {
    if (p < 1 || p > lastPage.value) return;
    page.value = p;
    load();
};

const showForm = ref(false);
const saving = ref(false);
const editingId = ref(null);

const emptyForm = () => ({
    company_name: '',
    npwp: '',
    business_license_no: '',
    business_type: 'pt',
    business_field: '',
    classification: '',
    address: '',
    city: '',
    province: '',
    postal_code: '',
    phone: '',
    email: '',
    pic_name: '',
    pic_phone: '',
    pic_email: '',
    bank_name: '',
    bank_account_no: '',
    bank_account_name: '',
    status: 'registered',
});

const form = ref(emptyForm());

const openAdd = () => {
    editingId.value = null;
    form.value = emptyForm();
    showForm.value = true;
};

const openEdit = (row) => {
    editingId.value = row.id;
    form.value = { ...emptyForm(), ...row };
    showForm.value = true;
};

const save = async () => {
    if (!form.value.company_name) {
        alert('Nama perusahaan wajib diisi.');
        return;
    }
    saving.value = true;
    try {
        if (editingId.value) {
            await api.put(`/vendors/${editingId.value}`, form.value);
        } else {
            await api.post('/vendors', form.value);
        }
        showForm.value = false;
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menyimpan vendor');
    } finally {
        saving.value = false;
    }
};

const remove = async (row) => {
    if (!confirm(`Hapus vendor "${row.company_name}"?`)) return;
    try {
        await api.delete(`/vendors/${row.id}`);
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghapus vendor');
    }
};

const showDetail = ref(false);
const detail = ref(null);
const detailDocs = ref([]);
const detailTx = ref(null);
const detailLoading = ref(false);

const openDetail = async (row) => {
    detail.value = row;
    showDetail.value = true;
    detailLoading.value = true;
    try {
        const [docs, tx] = await Promise.all([
            api.get(`/vendors/${row.id}/documents`),
            api.get(`/vendors/${row.id}/transactions`),
        ]);
        detailDocs.value = docs.data.data || docs.data;
        detailTx.value = tx.data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat detail vendor');
    } finally {
        detailLoading.value = false;
    }
};

const showDocs = ref(false);
const docVendor = ref(null);
const fileInput = ref(null);
const uploading = ref(false);

const openDocs = async (row) => {
    docVendor.value = row;
    showDocs.value = true;
    try {
        const { data } = await api.get(`/vendors/${row.id}/documents`);
        docVendor.value = { ...row, documents: data.data || data };
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat dokumen vendor');
    }
};

const pickFile = () => fileInput.value?.click();

const uploadDoc = async (e) => {
    const file = e.target.files?.[0];
    if (!file || !docVendor.value) return;
    uploading.value = true;
    try {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('doc_type', 'lainnya');
        const { data } = await api.post(`/vendors/${docVendor.value.id}/documents`, fd);
        docVendor.value.documents = [...(docVendor.value.documents || []), data];
        e.target.value = '';
    } catch (err) {
        alert(err.response?.data?.message || 'Gagal mengunggah dokumen');
    } finally {
        uploading.value = false;
    }
};

const deleteDoc = async (doc) => {
    if (!confirm(`Hapus dokumen "${doc.doc_number || doc.doc_type}"?`)) return;
    try {
        await api.delete(`/vendors/${docVendor.value.id}/documents/${doc.id}`);
        docVendor.value.documents = (docVendor.value.documents || []).filter((d) => d.id !== doc.id);
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghapus dokumen');
    }
};

const showVerify = ref(false);
const verifyRow = ref(null);
const verifyStatus = ref('approved');
const verifyNotes = ref('');
const verifySaving = ref(false);

const openVerify = (row) => {
    verifyRow.value = row;
    verifyStatus.value = 'approved';
    verifyNotes.value = '';
    showVerify.value = true;
};

const doVerify = async () => {
    verifySaving.value = true;
    try {
        await api.post(`/vendors/${verifyRow.value.id}/verify`, {
            status: verifyStatus.value,
            notes: verifyNotes.value,
        });
        showVerify.value = false;
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memverifikasi vendor');
    } finally {
        verifySaving.value = false;
    }
};

const showBlacklist = ref(false);
const blacklistRow = ref(null);
const blacklistReason = ref('');
const blacklistSaving = ref(false);

const openBlacklist = (row) => {
    blacklistRow.value = row;
    blacklistReason.value = '';
    showBlacklist.value = true;
};

const doBlacklist = async () => {
    if (!blacklistReason.value) {
        alert('Alasan blacklist wajib diisi.');
        return;
    }
    blacklistSaving.value = true;
    try {
        await api.post(`/vendors/${blacklistRow.value.id}/blacklist`, {
            reason: blacklistReason.value,
        });
        showBlacklist.value = false;
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memblacklist vendor');
    } finally {
        blacklistSaving.value = false;
    }
};

const columns = [
    { key: 'code', label: 'Kode' },
    { key: 'company_name', label: 'Nama Perusahaan' },
    { key: 'classification', label: 'Klasifikasi' },
    { key: 'business_field', label: 'Bidang Usaha' },
    { key: 'status', label: 'Status' },
    { key: 'score', label: 'Skor', class: 'text-right' },
    { key: 'is_blacklisted', label: 'Blacklist' },
];

const tabClass = (active) =>
    active
        ? 'border-b-2 border-blue-600 px-4 py-2 text-sm font-semibold text-blue-600'
        : 'border-b-2 border-transparent px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700';

onMounted(load);
</script>

<template>
    <div>
        <!-- Header -->
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Vendor Management</h2>
                <p class="text-sm text-slate-500">Pendaftaran, verifikasi, dan pengelolaan AVL vendor.</p>
            </div>
            <button class="btn-primary" @click="openAdd">+ Tambah Vendor</button>
        </div>

        <!-- Tab -->
        <div class="mb-4 flex border-b border-slate-200">
            <button :class="tabClass(tab === 'all')" @click="switchTab('all')">Semua Vendor</button>
            <button :class="tabClass(tab === 'avl')" @click="switchTab('avl')">AVL (Approved)</button>
            <button :class="tabClass(tab === 'expiring')" @click="switchTab('expiring')">
                Dokumen Kedaluwarsa
            </button>
        </div>

        <!-- Pencarian -->
        <div class="card mb-4 flex flex-wrap items-end gap-3 p-4">
            <div class="grow">
                <label class="label">Pencarian</label>
                <input
                    v-model="q"
                    class="input"
                    placeholder="Kode, nama perusahaan, NPWP, bidang usaha…"
                    @keyup.enter="(page = 1), load()"
                />
            </div>
            <button class="btn-secondary" @click="(page = 1), load()">Cari</button>
        </div>

        <!-- Tabel -->
        <div class="card overflow-hidden">
            <DataTable :columns="columns" :rows="rows" :loading="loading" empty="Tidak ada data vendor.">
                <template #cell-code="{ row }">
                    <span class="font-mono text-sm font-semibold text-slate-700">{{ row.code || '-' }}</span>
                </template>
                <template #cell-company_name="{ row }">
                    <div>
                        <p class="font-medium text-slate-800">{{ row.company_name }}</p>
                        <p class="text-xs text-slate-400">{{ row.city || '-' }} · {{ row.npwp || 'NPWP -' }}</p>
                    </div>
                </template>
                <template #cell-classification="{ row }">
                    <span class="badge bg-slate-100 text-slate-600">{{ row.classification || '-' }}</span>
                </template>
                <template #cell-business_field="{ row }">{{ row.business_field || '-' }}</template>
                <template #cell-status="{ row }">
                    <StatusBadge :status="row.status" />
                </template>
                <template #cell-score="{ row }">
                    <span class="badge bg-emerald-100 text-emerald-700">{{ row.score ?? 0 }}</span>
                </template>
                <template #cell-is_blacklisted="{ row }">
                    <span
                        v-if="row.is_blacklisted"
                        class="badge bg-red-200 text-red-800"
                    >Ya</span>
                    <span v-else class="text-slate-400">Tidak</span>
                </template>
                <template #actions="{ row }">
                    <div class="flex flex-wrap justify-end gap-2">
                        <button class="btn-secondary btn-sm" @click="openDetail(row)">Detail</button>
                        <button
                            v-if="['registered', 'pending_verification'].includes(row.status)"
                            class="btn-success btn-sm"
                            @click="openVerify(row)"
                        >
                            Verifikasi
                        </button>
                        <button
                            v-if="!row.is_blacklisted"
                            class="btn-danger btn-sm"
                            @click="openBlacklist(row)"
                        >
                            Blacklist
                        </button>
                        <button class="btn-secondary btn-sm" @click="openEdit(row)">Ubah</button>
                        <button class="btn-danger btn-sm" @click="remove(row)">Hapus</button>
                    </div>
                </template>
            </DataTable>

            <div v-if="lastPage > 1" class="flex items-center justify-between border-t border-slate-200 px-4 py-3 text-sm">
                <button class="btn-secondary btn-sm" :disabled="page <= 1" @click="goPage(page - 1)">Sebelumnya</button>
                <span class="text-slate-500">Halaman {{ page }} dari {{ lastPage }}</span>
                <button class="btn-secondary btn-sm" :disabled="page >= lastPage" @click="goPage(page + 1)">Berikutnya</button>
            </div>
        </div>

        <!-- Modal tambah / ubah -->
        <Modal :show="showForm" :title="editingId ? 'Ubah Vendor' : 'Tambah Vendor'" wide @close="showForm = false">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">Nama Perusahaan *</label>
                    <input v-model="form.company_name" class="input" placeholder="PT Contoh Pengadaan" />
                </div>
                <div>
                    <label class="label">NPWP</label>
                    <input v-model="form.npwp" class="input" />
                </div>
                <div>
                    <label class="label">No. NIB / Izin Usaha</label>
                    <input v-model="form.business_license_no" class="input" />
                </div>
                <div>
                    <label class="label">Badan Usaha</label>
                    <select v-model="form.business_type" class="input">
                        <option value="individual">Perorangan</option>
                        <option value="pt">PT</option>
                        <option value="cv">CV</option>
                        <option value="commanditaire">Commanditaire</option>
                        <option value="cooperative">Koperasi</option>
                        <option value="other">Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="label">Klasifikasi</label>
                    <input v-model="form.classification" class="input" placeholder="mis. Kecil, Menengah, Besar" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Bidang Usaha</label>
                    <input v-model="form.business_field" class="input" placeholder="mis. Teknologi Informasi" />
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
                    <label class="label">Telepon</label>
                    <input v-model="form.phone" class="input" />
                </div>
                <div>
                    <label class="label">Email</label>
                    <input v-model="form.email" type="email" class="input" />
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
                    <label class="label">Bank</label>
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
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showForm = false">Batal</button>
                <button class="btn-primary" :disabled="saving" @click="save">
                    {{ saving ? 'Menyimpan…' : 'Simpan' }}
                </button>
            </template>
        </Modal>

        <!-- Modal detail -->
        <Modal :show="showDetail" title="Detail Vendor" wide @close="showDetail = false">
            <template v-if="detail">
                <div v-if="detailLoading" class="py-6 text-center text-slate-400">Memuat detail…</div>
                <template v-else>
                    <!-- Profil -->
                    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">Kode</p>
                            <p class="font-mono font-semibold text-slate-800">{{ detail.code || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">Status</p>
                            <StatusBadge :status="detail.status" />
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">Nama Perusahaan</p>
                            <p class="text-sm font-medium text-slate-800">{{ detail.company_name }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">NPWP</p>
                            <p class="text-sm text-slate-700">{{ detail.npwp || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">Klasifikasi</p>
                            <p class="text-sm text-slate-700">{{ detail.classification || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">Bidang Usaha</p>
                            <p class="text-sm text-slate-700">{{ detail.business_field || '-' }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="text-xs uppercase tracking-wide text-slate-400">Alamat</p>
                            <p class="text-sm text-slate-700">
                                {{ detail.address || '-' }}<span v-if="detail.city">, {{ detail.city }}</span>
                                <span v-if="detail.province">, {{ detail.province }}</span>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">PIC</p>
                            <p class="text-sm text-slate-700">
                                {{ detail.pic_name || '-' }}
                                <span v-if="detail.pic_phone">· {{ detail.pic_phone }}</span>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">Bank</p>
                            <p class="text-sm text-slate-700">
                                {{ detail.bank_name || '-' }}
                                <span v-if="detail.bank_account_no">· {{ detail.bank_account_no }}</span>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">Skor</p>
                            <span class="badge bg-emerald-100 text-emerald-700">{{ detail.score ?? 0 }}</span>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">Blacklist</p>
                            <span
                                class="badge"
                                :class="detail.is_blacklisted ? 'bg-red-200 text-red-800' : 'bg-slate-100 text-slate-600'"
                            >
                                {{ detail.is_blacklisted ? 'Ya' : 'Tidak' }}
                            </span>
                        </div>
                    </div>

                    <!-- Dokumen -->
                    <div class="mb-4">
                        <h4 class="mb-2 text-sm font-semibold text-slate-700">Dokumen</h4>
                        <ul class="space-y-1.5">
                            <li
                                v-for="doc in detailDocs"
                                :key="doc.id"
                                class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-slate-700">
                                        {{ doc.doc_type }} — {{ doc.doc_number || '-' }}
                                    </p>
                                    <p class="text-xs text-slate-400">
                                        Berlaku s.d. {{ tanggal(doc.valid_until) }}
                                    </p>
                                </div>
                                <StatusBadge :status="doc.status" />
                            </li>
                            <li v-if="!detailDocs.length" class="py-2 text-sm text-slate-400">
                                Belum ada dokumen.
                            </li>
                        </ul>
                        <button class="btn-secondary btn-sm mt-2" @click="openDocs(detail)">Kelola Dokumen</button>
                    </div>

                    <!-- Transaksi -->
                    <div>
                        <h4 class="mb-2 text-sm font-semibold text-slate-700">Transaksi Terakhir</h4>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-lg bg-slate-50 p-3 text-center">
                                <p class="text-lg font-bold text-slate-800">{{ detailTx?.purchase_orders?.length || 0 }}</p>
                                <p class="text-xs text-slate-500">Purchase Order</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3 text-center">
                                <p class="text-lg font-bold text-slate-800">{{ detailTx?.contracts?.length || 0 }}</p>
                                <p class="text-xs text-slate-500">Kontrak</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3 text-center">
                                <p class="text-lg font-bold text-slate-800">{{ detailTx?.invoices?.length || 0 }}</p>
                                <p class="text-xs text-slate-500">Invoice</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 p-3 text-center">
                                <p class="text-lg font-bold text-slate-800">{{ detailTx?.assessments?.length || 0 }}</p>
                                <p class="text-xs text-slate-500">Penilaian</p>
                            </div>
                        </div>
                        <ul v-if="detailTx?.purchase_orders?.length" class="mt-3 space-y-1">
                            <li v-for="po in detailTx.purchase_orders.slice(0, 5)" :key="po.id" class="flex justify-between text-sm">
                                <span class="text-slate-600">{{ po.number || po.title || 'PO' }}</span>
                                <span class="text-slate-500">{{ rupiah(po.total_amount) }}</span>
                            </li>
                        </ul>
                    </div>
                </template>
            </template>
            <template #footer>
                <button class="btn-secondary" @click="showDetail = false">Tutup</button>
            </template>
        </Modal>

        <!-- Modal dokumen -->
        <Modal :show="showDocs" title="Kelola Dokumen Vendor" @close="showDocs = false">
            <template v-if="docVendor">
                <p class="mb-3 text-sm text-slate-500">
                    Dokumen <strong class="text-slate-700">{{ docVendor.company_name }}</strong>
                </p>
                <input ref="fileInput" type="file" class="hidden" @change="uploadDoc" />
                <button class="btn-secondary mb-4" :disabled="uploading" @click="pickFile">
                    {{ uploading ? 'Mengunggah…' : '+ Pilih File untuk Unggah' }}
                </button>
                <ul class="space-y-2">
                    <li
                        v-for="doc in docVendor.documents"
                        :key="doc.id"
                        class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-700">
                                {{ doc.doc_type }} — {{ doc.doc_number || '-' }}
                            </p>
                            <p class="text-xs text-slate-400">Berlaku s.d. {{ tanggal(doc.valid_until) }}</p>
                        </div>
                        <button class="text-xs font-medium text-red-500 hover:text-red-700" @click="deleteDoc(doc)">
                            Hapus
                        </button>
                    </li>
                    <li v-if="!docVendor.documents?.length" class="py-4 text-center text-sm text-slate-400">
                        Belum ada dokumen.
                    </li>
                </ul>
            </template>
            <template #footer>
                <button class="btn-secondary" @click="showDocs = false">Tutup</button>
            </template>
        </Modal>

        <!-- Modal verifikasi -->
        <Modal :show="showVerify" title="Verifikasi Vendor" @close="showVerify = false">
            <template v-if="verifyRow">
                <p class="mb-4 text-sm text-slate-600">
                    Verifikasi vendor <strong class="text-slate-800">{{ verifyRow.company_name }}</strong>
                </p>
                <label class="label">Keputusan</label>
                <select v-model="verifyStatus" class="input mb-4">
                    <option value="approved">Setujui (Approved)</option>
                    <option value="rejected">Tolak (Rejected)</option>
                </select>
                <label class="label">Catatan</label>
                <textarea v-model="verifyNotes" class="input" rows="3" placeholder="Catatan verifikasi (opsional)"></textarea>
            </template>
            <template #footer>
                <button class="btn-secondary" @click="showVerify = false">Batal</button>
                <button class="btn-success" :disabled="verifySaving" @click="doVerify">
                    {{ verifySaving ? 'Menyimpan…' : 'Simpan Keputusan' }}
                </button>
            </template>
        </Modal>

        <!-- Modal blacklist -->
        <Modal :show="showBlacklist" title="Blacklist Vendor" @close="showBlacklist = false">
            <template v-if="blacklistRow">
                <p class="mb-4 text-sm text-slate-600">
                    Blacklist vendor <strong class="text-slate-800">{{ blacklistRow.company_name }}</strong>.
                    Vendor tidak akan muncul di AVL.
                </p>
                <label class="label">Alasan *</label>
                <textarea
                    v-model="blacklistReason"
                    class="input"
                    rows="3"
                    placeholder="Alasan blacklist…"
                ></textarea>
            </template>
            <template #footer>
                <button class="btn-secondary" @click="showBlacklist = false">Batal</button>
                <button class="btn-danger" :disabled="blacklistSaving" @click="doBlacklist">
                    {{ blacklistSaving ? 'Menyimpan…' : 'Blacklist' }}
                </button>
            </template>
        </Modal>
    </div>
</template>

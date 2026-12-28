<script setup>
import { ref, reactive, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../components/DataTable.vue';
import Modal from '../components/Modal.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { rupiah, tanggal } from '../utils';

const rows = ref([]);
const loading = ref(false);
const error = ref('');
const notice = ref('');
const search = ref('');
const filterStatus = ref('');
const expiring = ref([]);
const showExpiring = ref(true);

const columns = [
    { key: 'number', label: 'Nomor' },
    { key: 'title', label: 'Judul' },
    { key: 'vendor', label: 'Vendor', class: 'hidden md:table-cell' },
    { key: 'value', label: 'Nilai', class: 'text-right' },
    { key: 'end_date', label: 'Berlaku Hingga' },
    { key: 'status', label: 'Status' },
];

const listOf = (d) => (Array.isArray(d) ? d : d?.data ?? []);
const msg = (e) => e.response?.data?.message || e.message || 'Terjadi kesalahan.';
const flash = (text) => {
    notice.value = text;
    setTimeout(() => {
        if (notice.value === text) notice.value = '';
    }, 4000);
};

const load = async () => {
    loading.value = true;
    error.value = '';
    try {
        const res = await api.get('/contracts', {
            params: { q: search.value, status: filterStatus.value, per_page: 50 },
        });
        rows.value = listOf(res.data);
    } catch (e) {
        error.value = msg(e);
    } finally {
        loading.value = false;
    }
};

const loadExpiring = async () => {
    try {
        const res = await api.get('/contracts/expiring', { params: { days: 30 } });
        expiring.value = listOf(res.data);
    } catch (e) {
        error.value = msg(e);
    }
};

const vendors = ref([]);
const divisions = ref([]);

const loadMasters = async () => {
    try {
        const [v, d] = await Promise.all([
            api.get('/vendors', { params: { per_page: 100 } }),
            api.get('/divisions', { params: { per_page: 100 } }),
        ]);
        vendors.value = listOf(v.data);
        divisions.value = listOf(d.data);
    } catch (e) {
        error.value = msg(e);
    }
};

onMounted(() => {
    load();
    loadExpiring();
    loadMasters();
});

const emptyMilestone = () => ({ name: '', amount: 0, percentage: 0, due_date: '' });

const emptyForm = () => ({
    title: '',
    description: '',
    vendor_id: '',
    division_id: '',
    contract_type: 'new',
    value: 0,
    start_date: '',
    end_date: '',
    payment_terms: '',
    retention_rate: 0,
    obligations: '',
    notes: '',
    milestones: [emptyMilestone()],
});

const showForm = ref(false);
const saving = ref(false);
const editId = ref(null);
const form = reactive(emptyForm());

const openCreate = () => {
    Object.assign(form, emptyForm());
    editId.value = null;
    showForm.value = true;
};

const openEdit = (row) => {
    Object.assign(form, {
        title: row.title ?? '',
        description: row.description ?? '',
        vendor_id: row.vendor_id ?? '',
        division_id: row.division_id ?? '',
        contract_type: row.contract_type ?? 'new',
        value: Number(row.value || 0),
        start_date: row.start_date ? String(row.start_date).slice(0, 10) : '',
        end_date: row.end_date ? String(row.end_date).slice(0, 10) : '',
        payment_terms: row.payment_terms ?? '',
        retention_rate: Number(row.retention_rate || 0),
        obligations: row.obligations ?? '',
        notes: row.notes ?? '',
        milestones: (row.milestones ?? []).length
            ? row.milestones.map((m) => ({
                  name: m.name,
                  amount: Number(m.amount),
                  percentage: Number(m.percentage ?? 0),
                  due_date: m.due_date ? String(m.due_date).slice(0, 10) : '',
              }))
            : [emptyMilestone()],
    });
    editId.value = row.id;
    showForm.value = true;
};

const saveForm = async () => {
    saving.value = true;
    error.value = '';
    try {
        const payload = {
            ...form,
            vendor_id: Number(form.vendor_id),
            division_id: Number(form.division_id),
            start_date: form.start_date || null,
            end_date: form.end_date || null,
            milestones: form.milestones
                .filter((m) => m.name.trim())
                .map((m) => ({
                    name: m.name,
                    amount: Number(m.amount),
                    percentage: Number(m.percentage),
                    due_date: m.due_date || null,
                })),
        };
        if (editId.value) {
            await api.put(`/contracts/${editId.value}`, payload);
        } else {
            await api.post('/contracts', payload);
        }
        showForm.value = false;
        flash(editId.value ? 'Kontrak diperbarui.' : 'Kontrak berhasil dibuat.');
        load();
        loadExpiring();
    } catch (e) {
        error.value = msg(e);
    } finally {
        saving.value = false;
    }
};

const deleteRow = async () => {
    if (!editId.value) return;
    if (!confirm('Hapus kontrak ini?')) return;
    try {
        await api.delete(`/contracts/${editId.value}`);
        showForm.value = false;
        flash('Kontrak dihapus.');
        load();
    } catch (e) {
        error.value = msg(e);
    }
};

const showDetail = ref(false);
const detail = ref(null);
const detailLoading = ref(false);
const detailError = ref('');

const openDetail = async (row) => {
    showDetail.value = true;
    detail.value = row;
    detailError.value = '';
    detailLoading.value = true;
    try {
        const res = await api.get(`/contracts/${row.id}`);
        detail.value = res.data;
    } catch (e) {
        detailError.value = msg(e);
    } finally {
        detailLoading.value = false;
    }
};

const closeDetail = () => {
    showDetail.value = false;
    detail.value = null;
    load();
};

const refreshDetail = async () => {
    if (!detail.value) return;
    try {
        const res = await api.get(`/contracts/${detail.value.id}`);
        detail.value = res.data;
    } catch (e) {
        detailError.value = msg(e);
    }
    load();
};

const showStatus = ref(false);
const statusForm = reactive({ status: 'active', reason: '' });

const openStatus = () => {
    statusForm.status = detail.value?.status ?? 'active';
    statusForm.reason = '';
    showStatus.value = true;
};

const doStatus = async () => {
    try {
        const res = await api.post(`/contracts/${detail.value.id}/status`, {
            status: statusForm.status,
            reason: statusForm.reason || null,
        });
        detail.value = res.data;
        showStatus.value = false;
        flash('Status kontrak diperbarui.');
        load();
        loadExpiring();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const milestoneStatus = async (milestone, status) => {
    try {
        await api.post(`/contracts/${detail.value.id}/milestones/${milestone.id}`, { status });
        flash('Status termin pembayaran diperbarui.');
        await refreshDetail();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const showAddendum = ref(false);
const addendumForm = reactive({
    addendum_no: '',
    title: '',
    description: '',
    value_change: 0,
    new_value: 0,
    new_end_date: '',
});
const addendumFile = ref(null);

const openAddendum = () => {
    addendumForm.addendum_no = `A-${(detail.value?.addenda?.length ?? 0) + 1}`;
    addendumForm.title = '';
    addendumForm.description = '';
    addendumForm.value_change = 0;
    addendumForm.new_value = 0;
    addendumForm.new_end_date = '';
    addendumFile.value = null;
    showAddendum.value = true;
};

const saveAddendum = async () => {
    if (!addendumForm.addendum_no.trim() || !addendumForm.title.trim()) {
        detailError.value = 'Nomor addendum dan judul wajib diisi.';
        return;
    }
    try {
        const fd = new FormData();
        fd.append('addendum_no', addendumForm.addendum_no);
        fd.append('title', addendumForm.title);
        if (addendumForm.description) fd.append('description', addendumForm.description);
        fd.append('value_change', Number(addendumForm.value_change) || 0);
        if (addendumForm.new_value) fd.append('new_value', Number(addendumForm.new_value));
        if (addendumForm.new_end_date) fd.append('new_end_date', addendumForm.new_end_date);
        if (addendumFile.value) fd.append('document', addendumFile.value);
        await api.post(`/contracts/${detail.value.id}/addenda`, fd);
        showAddendum.value = false;
        flash('Addendum ditambahkan.');
        await refreshDetail();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const approveAddendum = async (addendum) => {
    if (!confirm(`Setujui addendum ${addendum.addendum_no}? Nilai & masa berlaku kontrak akan berubah.`))
        return;
    try {
        await api.post(`/contracts/${detail.value.id}/addenda/${addendum.id}/approve`);
        flash('Addendum disetujui.');
        await refreshDetail();
        load();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const progressForm = reactive({ progress: 0, notes: '' });

const saveProgress = async () => {
    try {
        const res = await api.post(`/contracts/${detail.value.id}/progress`, {
            progress: Number(progressForm.progress),
            notes: progressForm.notes || null,
        });
        detail.value = res.data;
        progressForm.notes = '';
        flash('Laporan progres tersimpan.');
        load();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const docForm = reactive({ title: '', doc_type: 'contract' });
const docFile = ref(null);

const uploadDoc = async () => {
    if (!docFile.value || !docForm.title.trim()) {
        detailError.value = 'Judul dan berkas wajib diisi.';
        return;
    }
    try {
        const fd = new FormData();
        fd.append('file', docFile.value);
        fd.append('title', docForm.title);
        fd.append('doc_type', docForm.doc_type);
        await api.post(`/contracts/${detail.value.id}/documents`, fd);
        docForm.title = '';
        docFile.value = null;
        flash('Dokumen berhasil diunggah.');
        await refreshDetail();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const daysLeft = (endDate) => {
    if (!endDate) return null;
    const end = new Date(String(endDate).slice(0, 10));
    const now = new Date();
    return Math.ceil((end - now) / 86400000);
};

const milestoneStatusOptions = ['ready', 'invoiced', 'paid', 'cancelled'];

const milestoneLabel = (s) =>
    ({
        pending: 'Menunggu',
        ready: 'Siap Dibayar',
        invoiced: 'Ditagihkan',
        paid: 'Dibayar',
        overdue: 'Jatuh Tempo',
        cancelled: 'Dibatalkan',
    }[s] ?? s ?? '-');
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Contract Management</h1>
                <p class="text-sm text-slate-500">
                    Kontrak, termin pembayaran, addendum, dan progres pelaksanaan.
                </p>
            </div>
            <button class="btn-primary" @click="openCreate">+ Kontrak Baru</button>
        </div>

        <div v-if="notice" class="rounded-lg bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700">
            {{ notice }}
        </div>
        <div v-if="error" class="rounded-lg bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700">
            {{ error }}
        </div>

        <!-- Kontrak jatuh tempo -->
        <div
            v-if="showExpiring && expiring.length"
            class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3"
        >
            <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-semibold text-amber-800">
                  ⏳ {{ expiring.length }} kontrak aktif jatuh tempo dalam 30 hari
                </p>
                <button class="text-xs font-medium text-amber-600 hover:text-amber-800" @click="showExpiring = false">
                    Sembunyikan
                </button>
            </div>
            <ul class="mt-1.5 space-y-0.5 text-sm text-amber-800">
                <li v-for="c in expiring.slice(0, 5)" :key="c.id">
                    {{ c.number }} — {{ c.title }} · berakhir {{ tanggal(c.end_date) }}
                    <span v-if="daysLeft(c.end_date) !== null" class="font-semibold">
                        ({{ daysLeft(c.end_date) }} hari lagi)
                    </span>
                </li>
                <li v-if="expiring.length > 5" class="text-amber-600">
                    …dan {{ expiring.length - 5 }} kontrak lainnya.
                </li>
            </ul>
        </div>

        <div class="card p-4">
            <div class="flex flex-wrap items-end gap-3">
                <div class="min-w-48 flex-1">
                    <label class="label">Cari</label>
                    <input
                        v-model="search"
                        class="input"
                        placeholder="Nomor / judul kontrak…"
                        @keyup.enter="load"
                    />
                </div>
                <div>
                    <label class="label">Status</label>
                    <select v-model="filterStatus" class="input">
                        <option value="">Semua</option>
                        <option value="draft">Draft</option>
                        <option value="active">Aktif</option>
                        <option value="expired">Kedaluwarsa</option>
                        <option value="terminated">Dihentikan</option>
                        <option value="extended">Diperpanjang</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>
                <button class="btn-secondary" @click="load">Terapkan</button>
            </div>
        </div>

        <div class="card p-0">
            <DataTable
                :columns="columns"
                :rows="rows"
                :loading="loading"
                empty="Belum ada kontrak."
                @row-click="openDetail"
            >
                <template #cell-vendor="{ row }">{{ row.vendor?.company_name ?? '-' }}</template>
                <template #cell-value="{ row }">
                    <span class="font-medium">{{ rupiah(row.value) }}</span>
                </template>
                <template #cell-end_date="{ row }">
                    <span>{{ tanggal(row.end_date) }}</span>
                    <span
                        v-if="daysLeft(row.end_date) !== null && daysLeft(row.end_date) <= 30 && row.status === 'active'"
                        class="ml-1 text-xs font-semibold text-amber-600"
                    >
                        ({{ daysLeft(row.end_date) }} hari)
                    </span>
                </template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #actions="{ row }">
                    <button class="btn-secondary btn-sm" @click="openDetail(row)">Detail</button>
                </template>
            </DataTable>
        </div>

        <!-- Form kontrak -->
        <Modal
            :show="showForm"
            :title="editId ? 'Ubah Kontrak' : 'Kontrak Baru'"
            wide
            @close="showForm = false"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">Judul Kontrak *</label>
                    <input v-model="form.title" class="input" placeholder="Judul kontrak" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Deskripsi</label>
                    <textarea v-model="form.description" class="input" rows="2"></textarea>
                </div>
                <div>
                    <label class="label">Vendor *</label>
                    <select v-model="form.vendor_id" class="input">
                        <option value="">— Pilih vendor —</option>
                        <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.company_name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Divisi *</label>
                    <select v-model="form.division_id" class="input">
                        <option value="">— Pilih divisi —</option>
                        <option v-for="d in divisions" :key="d.id" :value="d.id">{{ d.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Jenis Kontrak</label>
                    <select v-model="form.contract_type" class="input">
                        <option value="new">Baru</option>
                        <option value="extension">Perpanjangan</option>
                        <option value="addendum">Addendum</option>
                    </select>
                </div>
                <div>
                    <label class="label">Nilai Kontrak *</label>
                    <input v-model.number="form.value" type="number" min="0" class="input" />
                </div>
                <div>
                    <label class="label">Mulai *</label>
                    <input v-model="form.start_date" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Selesai *</label>
                    <input v-model="form.end_date" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Syarat Pembayaran</label>
                    <input v-model="form.payment_terms" class="input" />
                </div>
                <div>
                    <label class="label">Uang Jaminan (%)</label>
                    <input v-model.number="form.retention_rate" type="number" min="0" max="100" class="input" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Kewajiban Vendor</label>
                    <textarea v-model="form.obligations" class="input" rows="2"></textarea>
                </div>

                <div class="sm:col-span-2">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="label mb-0">Termin Pembayaran</span>
                        <button
                            type="button"
                            class="btn-secondary btn-sm"
                            @click="form.milestones.push(emptyMilestone())"
                        >
                            + Termin
                        </button>
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="(m, i) in form.milestones"
                            :key="i"
                            class="grid grid-cols-12 gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2.5"
                        >
                            <input
                                v-model="m.name"
                                class="input col-span-12 sm:col-span-4"
                                placeholder="Nama termin"
                            />
                            <input
                                v-model.number="m.amount"
                                type="number"
                                min="0"
                                class="input col-span-6 sm:col-span-3"
                                placeholder="Nilai"
                            />
                            <input
                                v-model.number="m.percentage"
                                type="number"
                                min="0"
                                max="100"
                                class="input col-span-6 sm:col-span-2"
                                placeholder="%"
                            />
                            <input v-model="m.due_date" type="date" class="input col-span-8 sm:col-span-2" />
                            <button
                                v-if="form.milestones.length > 1"
                                type="button"
                                class="col-span-4 text-xs font-medium text-red-500 hover:text-red-700 sm:col-span-1"
                                @click="form.milestones.splice(i, 1)"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <template #footer>
                <button v-if="editId" class="btn-danger mr-auto" :disabled="saving" @click="deleteRow">
                    Hapus
                </button>
                <button class="btn-secondary" :disabled="saving" @click="showForm = false">Batal</button>
                <button class="btn-primary" :disabled="saving" @click="saveForm">
                    {{ saving ? 'Menyimpan…' : 'Simpan' }}
                </button>
            </template>
        </Modal>

        <!-- Detail kontrak -->
        <Modal :show="showDetail" title="Detail Kontrak" wide @close="closeDetail">
            <div
                v-if="detailError"
                class="mb-3 rounded-lg bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700"
            >
                {{ detailError }}
            </div>
            <div v-if="detailLoading" class="py-8 text-center text-slate-400">Memuat data…</div>
            <div v-else-if="detail" class="space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Informasi Kontrak
                        </h4>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ detail.number }} — {{ detail.title }}
                        </p>
                        <p class="text-sm text-slate-500">
                            {{ detail.vendor?.company_name ?? '-' }} · {{ detail.division?.name ?? '-' }}
                        </p>
                    </div>
                    <StatusBadge :status="detail.status" />
                </div>

                <dl class="grid grid-cols-1 gap-x-6 sm:grid-cols-2">
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Nilai Kontrak</dt>
                        <dd class="font-medium text-slate-800">{{ rupiah(detail.value) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Sudah Dibayarkan</dt>
                        <dd class="font-medium text-slate-800">{{ rupiah(detail.used_value) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Masa Berlaku</dt>
                        <dd class="font-medium text-slate-800">
                            {{ tanggal(detail.start_date) }} — {{ tanggal(detail.end_date) }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Jatuh Tempo</dt>
                        <dd
                            class="font-medium"
                            :class="daysLeft(detail.end_date) !== null && daysLeft(detail.end_date) <= 30 ? 'text-amber-600' : 'text-slate-800'"
                        >
                            {{ tanggal(detail.end_date) }}
                            <template v-if="daysLeft(detail.end_date) !== null">
                                ({{ daysLeft(detail.end_date) >= 0 ? daysLeft(detail.end_date) + ' hari lagi' : 'lewat tempo' }})
                            </template>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Syarat Bayar</dt>
                        <dd class="font-medium text-slate-800">{{ detail.payment_terms || '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Uang Jaminan</dt>
                        <dd class="font-medium text-slate-800">{{ detail.retention_rate }}%</dd>
                    </div>
                </dl>

                <!-- Progres -->
                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Progres Pelaksanaan
                        </h4>
                        <span class="text-sm font-bold text-slate-700">{{ Number(detail.progress || 0) }}%</span>
                    </div>
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div
                            class="h-full rounded-full bg-blue-600 transition-all"
                            :style="{ width: Math.min(100, Number(detail.progress || 0)) + '%' }"
                        ></div>
                    </div>
                    <div class="mt-2 flex flex-wrap items-end gap-2">
                        <div class="w-28">
                            <input
                                v-model.number="progressForm.progress"
                                type="number"
                                min="0"
                                max="100"
                                class="input"
                                placeholder="0-100"
                            />
                        </div>
                        <input
                            v-model="progressForm.notes"
                            class="input flex-1"
                            placeholder="Catatan progres…"
                        />
                        <button class="btn-secondary btn-sm" @click="saveProgress">Simpan Progres</button>
                    </div>
                </div>

                <!-- Milestones -->
                <div>
                    <h4 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Termin Pembayaran
                    </h4>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Termin</th>
                                    <th class="text-right">Nilai</th>
                                    <th class="text-right">%</th>
                                    <th>Jatuh Tempo</th>
                                    <th>Status</th>
                                    <th class="text-right">Aksi Bayar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="m in detail.milestones ?? []" :key="m.id">
                                    <td class="font-medium">{{ m.name }}</td>
                                    <td class="text-right">{{ rupiah(m.amount) }}</td>
                                    <td class="text-right">{{ Number(m.percentage) }}%</td>
                                    <td>{{ tanggal(m.due_date) }}</td>
                                    <td>
                                        <span class="badge" :class="m.status === 'paid' ? 'bg-emerald-100 text-emerald-700' : m.status === 'ready' ? 'bg-sky-100 text-sky-700' : 'bg-slate-100 text-slate-600'">
                                            {{ milestoneLabel(m.status) }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <select
                                            class="input ml-auto w-40 py-1 text-xs"
                                            :value="m.status"
                                            @change="milestoneStatus(m, $event.target.value)"
                                        >
                                            <option
                                                v-for="s in milestoneStatusOptions"
                                                :key="s"
                                                :value="s"
                                            >
                                                {{ milestoneLabel(s) }}
                                            </option>
                                        </select>
                                    </td>
                                </tr>
                                <tr v-if="!(detail.milestones ?? []).length">
                                    <td colspan="6" class="py-4 text-center text-slate-400">
                                        Belum ada termin.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Addenda -->
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Addendum
                        </h4>
                        <button class="btn-secondary btn-sm" @click="openAddendum">+ Addendum</button>
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="a in detail.addenda ?? []"
                            :key="a.id"
                            class="rounded-lg border border-slate-200 px-3 py-2.5 text-sm"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-medium text-slate-800">
                                    {{ a.addendum_no }} — {{ a.title }}
                                </span>
                                <div class="flex items-center gap-2">
                                    <span
                                        class="badge"
                                        :class="a.status === 'active' || a.status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                                    >
                                        {{ a.status === 'active' || a.status === 'approved' ? 'Aktif' : 'Draft' }}
                                    </span>
                                    <button
                                        v-if="a.status === 'draft'"
                                        class="btn-success btn-sm"
                                        @click="approveAddendum(a)"
                                    >
                                        Setujui
                                    </button>
                                </div>
                            </div>
                            <p v-if="a.description" class="mt-1 text-slate-600">{{ a.description }}</p>
                            <p class="mt-1 text-xs text-slate-400">
                                Perubahan nilai: {{ rupiah(a.value_change) }}
                                <template v-if="a.new_value"> · nilai baru {{ rupiah(a.new_value) }}</template>
                                <template v-if="a.new_end_date"> · berakhir {{ tanggal(a.new_end_date) }}</template>
                            </p>
                        </div>
                        <p v-if="!(detail.addenda ?? []).length" class="text-sm text-slate-400">
                            Belum ada addendum.
                        </p>
                    </div>
                </div>

                <!-- Dokumen -->
                <div>
                    <h4 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Dokumen Kontrak
                    </h4>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <input v-model="docForm.title" class="input" placeholder="Judul dokumen *" />
                            <select v-model="docForm.doc_type" class="input">
                                <option value="contract">Kontrak</option>
                                <option value="addendum">Addendum</option>
                                <option value="amendment">Amendemen</option>
                                <option value="other">Lainnya</option>
                            </select>
                            <input
                                type="file"
                                class="input"
                                @change="docFile = $event.target.files[0]"
                            />
                        </div>
                        <div class="mt-2 text-right">
                            <button class="btn-primary btn-sm" @click="uploadDoc">Unggah</button>
                        </div>
                    </div>
                    <ul class="mt-2 space-y-1 text-sm">
                        <li
                            v-for="(doc, i) in detail.documents ?? []"
                            :key="i"
                            class="rounded-md bg-slate-50 px-3 py-2 text-slate-600"
                        >
                            📄 {{ doc.title }}
                            <span class="text-xs text-slate-400">({{ doc.doc_type }})</span>
                        </li>
                        <li v-if="!(detail.documents ?? []).length" class="text-slate-400">
                            Belum ada dokumen terunggah.
                        </li>
                    </ul>
                </div>
            </div>

            <template #footer>
                <button class="btn-secondary" @click="closeDetail">Tutup</button>
                <button class="btn-secondary" @click="openStatus">Ubah Status</button>
            </template>
        </Modal>

        <!-- Modal status -->
        <Modal :show="showStatus" title="Ubah Status Kontrak" @close="showStatus = false">
            <div class="space-y-3">
                <div>
                    <label class="label">Status</label>
                    <select v-model="statusForm.status" class="input">
                        <option value="active">Aktif</option>
                        <option value="expired">Kedaluwarsa</option>
                        <option value="terminated">Dihentikan</option>
                        <option value="extended">Diperpanjang</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>
                <div>
                    <label class="label">Alasan (untuk penghentian)</label>
                    <textarea v-model="statusForm.reason" class="input" rows="3"></textarea>
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showStatus = false">Batal</button>
                <button class="btn-primary" @click="doStatus">Simpan</button>
            </template>
        </Modal>

        <!-- Modal addendum -->
        <Modal :show="showAddendum" title="Tambah Addendum" @close="showAddendum = false">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Nomor Addendum *</label>
                    <input v-model="addendumForm.addendum_no" class="input" />
                </div>
                <div>
                    <label class="label">Judul *</label>
                    <input v-model="addendumForm.title" class="input" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Deskripsi</label>
                    <textarea v-model="addendumForm.description" class="input" rows="2"></textarea>
                </div>
                <div>
                    <label class="label">Perubahan Nilai (+/-)</label>
                    <input v-model.number="addendumForm.value_change" type="number" class="input" />
                </div>
                <div>
                    <label class="label">Nilai Baru</label>
                    <input v-model.number="addendumForm.new_value" type="number" min="0" class="input" />
                </div>
                <div>
                    <label class="label">Akhir Masa Baru</label>
                    <input v-model="addendumForm.new_end_date" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Dokumen</label>
                    <input type="file" class="input" @change="addendumFile = $event.target.files[0]" />
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showAddendum = false">Batal</button>
                <button class="btn-primary" @click="saveAddendum">Simpan Addendum</button>
            </template>
        </Modal>
    </div>
</template>

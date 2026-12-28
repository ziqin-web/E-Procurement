<script setup>
import { ref, reactive, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../components/DataTable.vue';
import Modal from '../components/Modal.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { tanggal } from '../utils';

const rows = ref([]);
const loading = ref(false);
const error = ref('');
const notice = ref('');
const search = ref('');
const filterStatus = ref('');

const columns = [
    { key: 'number', label: 'Nomor BAST' },
    { key: 'title', label: 'Judul' },
    { key: 'po', label: 'PO', class: 'hidden md:table-cell' },
    { key: 'received_at', label: 'Tanggal Terima' },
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
        const res = await api.get('/receipts', {
            params: { q: search.value, status: filterStatus.value, per_page: 50 },
        });
        rows.value = listOf(res.data);
    } catch (e) {
        error.value = msg(e);
    } finally {
        loading.value = false;
    }
};

const pos = ref([]);

const loadMasters = async () => {
    try {
        const res = await api.get('/purchase-orders', { params: { per_page: 100 } });
        pos.value = listOf(res.data);
    } catch (e) {
        error.value = msg(e);
    }
};

onMounted(() => {
    load();
    loadMasters();
});

const emptyItem = () => ({
    name: '',
    ordered_qty: 0,
    received_qty: 0,
    accepted_qty: 0,
    rejected_qty: 0,
    unit: 'unit',
    condition: 'good',
});

const emptyForm = () => ({
    po_id: '',
    title: '',
    receipt_type: 'goods',
    receipt_mode: 'full',
    received_at: new Date().toISOString().slice(0, 10),
    notes: '',
    items: [emptyItem()],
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
        po_id: row.po_id ?? '',
        title: row.title ?? '',
        receipt_type: row.receipt_type ?? 'goods',
        receipt_mode: row.receipt_mode ?? 'full',
        received_at: row.received_at ? String(row.received_at).slice(0, 10) : '',
        notes: row.notes ?? '',
        items: (row.items ?? []).length
            ? row.items.map((i) => ({ ...i }))
            : [emptyItem()],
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
            po_id: form.po_id ? Number(form.po_id) : null,
            items: form.items
                .filter((i) => i.name.trim())
                .map((i) => ({
                    name: i.name,
                    ordered_qty: Number(i.ordered_qty) || 0,
                    received_qty: Number(i.received_qty) || 0,
                    accepted_qty: Number(i.accepted_qty) || 0,
                    rejected_qty: Number(i.rejected_qty) || 0,
                    unit: i.unit || 'unit',
                    condition: i.condition,
                })),
        };
        if (!payload.items.length) {
            error.value = 'Tambahkan minimal satu item penerimaan.';
            saving.value = false;
            return;
        }
        if (editId.value) {
            await api.put(`/receipts/${editId.value}`, payload);
        } else {
            await api.post('/receipts', payload);
        }
        showForm.value = false;
        flash(editId.value ? 'BAST diperbarui.' : 'BAST berhasil dibuat.');
        load();
    } catch (e) {
        error.value = msg(e);
    } finally {
        saving.value = false;
    }
};

const deleteRow = async () => {
    if (!editId.value) return;
    if (!confirm('Hapus BAST ini?')) return;
    try {
        await api.delete(`/receipts/${editId.value}`);
        showForm.value = false;
        flash('BAST dihapus.');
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
        const res = await api.get(`/receipts/${row.id}`);
        detail.value = res.data;
    } catch (e) {
        detailError.value = msg(e);
    } finally {
        detailLoading.value = false;
    }
    loadDiscrepancies();
};

const closeDetail = () => {
    showDetail.value = false;
    detail.value = null;
    load();
};

const refreshDetail = async () => {
    if (!detail.value) return;
    try {
        const res = await api.get(`/receipts/${detail.value.id}`);
        detail.value = res.data;
    } catch (e) {
        detailError.value = msg(e);
    }
    load();
};

const bastFile = ref(null);
const submitNotes = ref('');
const submitting = ref(false);

const doSubmit = async () => {
    submitting.value = true;
    try {
        const fd = new FormData();
        if (bastFile.value) fd.append('bast', bastFile.value);
        if (submitNotes.value) fd.append('notes', submitNotes.value);
        const res = await api.post(`/receipts/${detail.value.id}/submit`, fd);
        detail.value = res.data;
        bastFile.value = null;
        submitNotes.value = '';
        flash('BAST diajukan untuk verifikasi.');
        load();
    } catch (e) {
        detailError.value = msg(e);
    } finally {
        submitting.value = false;
    }
};

const showVerify = ref(false);
const verifyForm = reactive({ status: 'verified', notes: '' });

const openVerify = () => {
    verifyForm.status = 'verified';
    verifyForm.notes = '';
    showVerify.value = true;
};

const doVerify = async () => {
    try {
        const res = await api.post(`/receipts/${detail.value.id}/verify`, {
            status: verifyForm.status,
            notes: verifyForm.notes || null,
        });
        detail.value = res.data;
        showVerify.value = false;
        flash(
            verifyForm.status === 'verified'
                ? 'Penerimaan diverifikasi.'
                : 'Penerimaan ditolak.'
        );
        load();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const attForm = reactive({ title: '' });
const attFile = ref(null);

const uploadAttachment = async () => {
    if (!attFile.value) {
        detailError.value = 'Pilih berkas terlebih dahulu.';
        return;
    }
    try {
        const fd = new FormData();
        fd.append('file', attFile.value);
        if (attForm.title) fd.append('title', attForm.title);
        await api.post(`/receipts/${detail.value.id}/attachments`, fd);
        attForm.title = '';
        attFile.value = null;
        flash('Lampiran berhasil diunggah.');
        await refreshDetail();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const discrepancies = ref([]);
const discLoading = ref(false);
const discForm = reactive({
    type: 'shortage',
    description: '',
    quantity: 0,
    action: 'none',
});
const resolutionDrafts = reactive({});

const loadDiscrepancies = async () => {
    if (!detail.value) return;
    discLoading.value = true;
    try {
        const res = await api.get(`/receipts/${detail.value.id}/discrepancies`);
        discrepancies.value = listOf(res.data);
    } catch (e) {
        detailError.value = msg(e);
    } finally {
        discLoading.value = false;
    }
};

const addDiscrepancy = async () => {
    if (!discForm.description.trim()) {
        detailError.value = 'Deskripsi ketidaksesuaian wajib diisi.';
        return;
    }
    try {
        await api.post(`/receipts/${detail.value.id}/discrepancies`, {
            type: discForm.type,
            description: discForm.description,
            quantity: Number(discForm.quantity) || 0,
            action: discForm.action,
        });
        discForm.description = '';
        discForm.quantity = 0;
        discForm.type = 'shortage';
        discForm.action = 'none';
        flash('Ketidaksesuaian dicatat.');
        loadDiscrepancies();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const resolveDiscrepancy = async (d) => {
    const text = (resolutionDrafts[d.id] ?? '').trim();
    if (!text) {
        detailError.value = 'Tulis penyelesaian terlebih dahulu.';
        return;
    }
    try {
        await api.post(`/receipts/${detail.value.id}/discrepancies/${d.id}/resolve`, {
            resolution: text,
            status: 'resolved',
        });
        resolutionDrafts[d.id] = '';
        flash('Ketidaksesuaian diselesaikan.');
        loadDiscrepancies();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const discTypeLabel = (t) =>
    ({
        shortage: 'Kekurangan',
        damage: 'Kerusakan',
        quality: 'Kualitas',
        wrong_item: 'Barang Salah',
        late: 'Keterlambatan',
    }[t] ?? t ?? '-');

const discActionLabel = (a) =>
    ({
        none: 'Tanpa Tindakan',
        return: 'Retur',
        replacement: 'Penggantian',
        discount: 'Diskon',
        reject: 'Tolak',
    }[a] ?? a ?? '-');

const conditionLabel = (c) =>
    ({ good: 'Baik', damaged: 'Rusak', incomplete: 'Tidak Lengkap', not_applicable: 'N/A' }[c] ?? c ?? '-');
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Penerimaan Barang &amp; Jasa (BAST)</h1>
                <p class="text-sm text-slate-500">
                    Serah terima, verifikasi BAST, dan penanganan ketidaksesuaian.
                </p>
            </div>
            <button class="btn-primary" @click="openCreate">+ BAST Baru</button>
        </div>

        <div v-if="notice" class="rounded-lg bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700">
            {{ notice }}
        </div>
        <div v-if="error" class="rounded-lg bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700">
            {{ error }}
        </div>

        <div class="card p-4">
            <div class="flex flex-wrap items-end gap-3">
                <div class="min-w-48 flex-1">
                    <label class="label">Cari</label>
                    <input
                        v-model="search"
                        class="input"
                        placeholder="Nomor / judul BAST…"
                        @keyup.enter="load"
                    />
                </div>
                <div>
                    <label class="label">Status</label>
                    <select v-model="filterStatus" class="input">
                        <option value="">Semua</option>
                        <option value="draft">Draft</option>
                        <option value="submitted">Diajukan</option>
                        <option value="verified">Terverifikasi</option>
                        <option value="rejected">Ditolak</option>
                        <option value="completed">Selesai</option>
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
                empty="Belum ada penerimaan."
                @row-click="openDetail"
            >
                <template #cell-po="{ row }">{{ row.po?.number ?? '-' }}</template>
                <template #cell-received_at="{ row }">{{ tanggal(row.received_at) }}</template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #actions="{ row }">
                    <button class="btn-secondary btn-sm" @click="openDetail(row)">Detail</button>
                </template>
            </DataTable>
        </div>

        <!-- Form BAST -->
        <Modal
            :show="showForm"
            :title="editId ? 'Ubah BAST' : 'BAST Baru'"
            wide
            @close="showForm = false"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Purchase Order</label>
                    <select v-model="form.po_id" class="input">
                        <option value="">— Tanpa PO —</option>
                        <option v-for="po in pos" :key="po.id" :value="po.id">
                            {{ po.number }} — {{ po.subject }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label">Judul *</label>
                    <input v-model="form.title" class="input" placeholder="Judul penerimaan" />
                </div>
                <div>
                    <label class="label">Jenis Penerimaan</label>
                    <select v-model="form.receipt_type" class="input">
                        <option value="goods">Barang</option>
                        <option value="service">Jasa</option>
                    </select>
                </div>
                <div>
                    <label class="label">Mode</label>
                    <select v-model="form.receipt_mode" class="input">
                        <option value="partial">Sebagian (Partial)</option>
                        <option value="full">Penuh (Full)</option>
                    </select>
                </div>
                <div>
                    <label class="label">Tanggal Penerimaan</label>
                    <input v-model="form.received_at" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Catatan</label>
                    <input v-model="form.notes" class="input" />
                </div>

                <div class="sm:col-span-2">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="label mb-0">Item Penerimaan</span>
                        <button type="button" class="btn-secondary btn-sm" @click="form.items.push(emptyItem())">
                            + Item
                        </button>
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="(item, i) in form.items"
                            :key="i"
                            class="rounded-lg border border-slate-200 bg-slate-50 p-3"
                        >
                            <div class="grid grid-cols-12 gap-2">
                                <input
                                    v-model="item.name"
                                    class="input col-span-12 sm:col-span-4"
                                    placeholder="Nama barang/jasa *"
                                />
                                <input
                                    v-model="item.unit"
                                    class="input col-span-4 sm:col-span-2"
                                    placeholder="Satuan"
                                />
                                <input
                                    v-model.number="item.ordered_qty"
                                    type="number"
                                    min="0"
                                    class="input col-span-4 sm:col-span-2"
                                    placeholder="Dipesan"
                                />
                                <input
                                    v-model.number="item.received_qty"
                                    type="number"
                                    min="0"
                                    class="input col-span-4 sm:col-span-2"
                                    placeholder="Diterima *"
                                />
                                <select v-model="item.condition" class="input col-span-6 sm:col-span-3">
                                    <option value="good">Kondisi: Baik</option>
                                    <option value="damaged">Kondisi: Rusak</option>
                                    <option value="incomplete">Kondisi: Tidak Lengkap</option>
                                </select>
                                <input
                                    v-model.number="item.accepted_qty"
                                    type="number"
                                    min="0"
                                    class="input col-span-6 sm:col-span-3"
                                    placeholder="Diterima diterima"
                                />
                                <input
                                    v-model.number="item.rejected_qty"
                                    type="number"
                                    min="0"
                                    class="input col-span-6 sm:col-span-3"
                                    placeholder="Ditolak"
                                />
                                <button
                                    v-if="form.items.length > 1"
                                    type="button"
                                    class="col-span-6 text-xs font-medium text-red-500 hover:text-red-700 sm:col-span-6 sm:text-right"
                                    @click="form.items.splice(i, 1)"
                                >
                                    Hapus item
                                </button>
                            </div>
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

        <!-- Detail BAST -->
        <Modal :show="showDetail" title="Detail Penerimaan (BAST)" wide @close="closeDetail">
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
                            Informasi Penerimaan
                        </h4>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ detail.number }} — {{ detail.title }}
                        </p>
                        <p class="text-sm text-slate-500">
                            PO: {{ detail.po?.number ?? '-' }} ·
                            {{ detail.receipt_type === 'service' ? 'Jasa' : 'Barang' }} ·
                            {{ detail.receipt_mode === 'full' ? 'Penuh' : 'Sebagian' }} ·
                            {{ tanggal(detail.received_at) }}
                        </p>
                    </div>
                    <StatusBadge :status="detail.status" />
                </div>

                <!-- Item -->
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th class="text-right">Dipesan</th>
                                <th class="text-right">Diterima</th>
                                <th class="text-right">Diterima (Ok)</th>
                                <th class="text-right">Ditolak</th>
                                <th>Satuan</th>
                                <th>Kondisi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, i) in detail.items ?? []" :key="i">
                                <td>{{ item.name }}</td>
                                <td class="text-right">{{ Number(item.ordered_qty || 0) }}</td>
                                <td class="text-right font-medium">{{ Number(item.received_qty) }}</td>
                                <td class="text-right text-emerald-700">
                                    {{ Number(item.accepted_qty || 0) }}
                                </td>
                                <td class="text-right text-red-600">{{ Number(item.rejected_qty || 0) }}</td>
                                <td>{{ item.unit }}</td>
                                <td>
                                    <span
                                        class="badge"
                                        :class="item.condition === 'good' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                    >
                                        {{ conditionLabel(item.condition) }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="!(detail.items ?? []).length">
                                <td colspan="7" class="py-4 text-center text-slate-400">Tidak ada item.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Ajukan BAST -->
                <div v-if="['draft', 'rejected'].includes(detail.status)" class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <h4 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Ajukan BAST
                    </h4>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <input
                            type="file"
                            class="input"
                            accept=".pdf,.jpg,.jpeg,.png"
                            @change="bastFile = $event.target.files[0]"
                        />
                        <input v-model="submitNotes" class="input" placeholder="Catatan (opsional)" />
                        <button class="btn-primary" :disabled="submitting" @click="doSubmit">
                            {{ submitting ? 'Mengajukan…' : 'Ajukan BAST' }}
                        </button>
                    </div>
                    <p v-if="detail.bast_path" class="mt-2 text-xs text-slate-500">
                      📄 Dokumen BAST terlampir.
                    </p>
                </div>

                <!-- Lampiran -->
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <h4 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Lampiran Dokumentasi
                    </h4>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <input v-model="attForm.title" class="input" placeholder="Judul lampiran" />
                        <input type="file" class="input" @change="attFile = $event.target.files[0]" />
                        <button class="btn-secondary" @click="uploadAttachment">Unggah</button>
                    </div>
                    <ul v-if="(detail.attachments ?? []).length" class="mt-2 space-y-1 text-sm text-slate-600">
                        <li v-for="a in detail.attachments" :key="a.id">📎 {{ a.title }}</li>
                    </ul>
                </div>

                <!-- Ketidaksesuaian -->
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Ketidaksesuaian &amp; Retur
                        </h4>
                        <span class="text-xs text-slate-400">{{ discrepancies.length }} catatan</span>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="d in discrepancies"
                            :key="d.id"
                            class="rounded-lg border border-slate-200 px-3 py-2.5 text-sm"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-medium text-slate-800">
                                    {{ discTypeLabel(d.type) }}
                                    <span v-if="d.quantity" class="text-slate-500">· qty {{ d.quantity }}</span>
                                </span>
                                <span
                                    class="badge"
                                    :class="d.status === 'resolved' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'"
                                >
                                    {{ d.status === 'resolved' ? 'Selesai' : 'Terbuka' }}
                                </span>
                            </div>
                            <p class="mt-1 text-slate-600">{{ d.description }}</p>
                            <p class="mt-0.5 text-xs text-slate-400">
                                Tindakan: {{ discActionLabel(d.action) }}
                                <template v-if="d.resolution"> · Penyelesaian: {{ d.resolution }}</template>
                            </p>
                            <div v-if="d.status !== 'resolved'" class="mt-2 flex gap-2">
                                <input
                                    v-model="resolutionDrafts[d.id]"
                                    class="input"
                                    placeholder="Tulis penyelesaian…"
                                />
                                <button class="btn-success btn-sm shrink-0" @click="resolveDiscrepancy(d)">
                                    Selesaikan
                                </button>
                            </div>
                        </div>
                        <p v-if="!discLoading && !discrepancies.length" class="text-sm text-slate-400">
                            Tidak ada ketidaksesuaian.
                        </p>
                    </div>

                    <div class="mt-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-4">
                            <select v-model="discForm.type" class="input">
                                <option value="shortage">Kekurangan</option>
                                <option value="damage">Kerusakan</option>
                                <option value="quality">Kualitas</option>
                                <option value="wrong_item">Barang Salah</option>
                                <option value="late">Keterlambatan</option>
                            </select>
                            <input
                                v-model="discForm.description"
                                class="input sm:col-span-2"
                                placeholder="Deskripsi ketidaksesuaian *"
                            />
                            <input
                                v-model.number="discForm.quantity"
                                type="number"
                                min="0"
                                class="input"
                                placeholder="Jumlah"
                            />
                            <select v-model="discForm.action" class="input sm:col-span-3">
                                <option value="none">Tanpa Tindakan</option>
                                <option value="return">Retur</option>
                                <option value="replacement">Penggantian</option>
                                <option value="discount">Diskon</option>
                                <option value="reject">Tolak</option>
                            </select>
                            <button class="btn-secondary" @click="addDiscrepancy">+ Catat</button>
                        </div>
                    </div>
                </div>
            </div>

            <template #footer>
                <button class="btn-secondary" @click="closeDetail">Tutup</button>
                <button
                    v-if="detail && ['submitted', 'draft'].includes(detail.status)"
                    class="btn-success"
                    @click="openVerify"
                >
                    Verifikasi
                </button>
            </template>
        </Modal>

        <!-- Modal verifikasi -->
        <Modal :show="showVerify" title="Verifikasi Penerimaan" @close="showVerify = false">
            <div class="space-y-3">
                <div>
                    <label class="label">Hasil Verifikasi</label>
                    <select v-model="verifyForm.status" class="input">
                        <option value="verified">✅ Terverifikasi</option>
                        <option value="rejected">❌ Ditolak</option>
                    </select>
                </div>
                <div>
                    <label class="label">Catatan</label>
                    <textarea
                        v-model="verifyForm.notes"
                        class="input"
                        rows="3"
                        placeholder="Catatan verifikasi / alasan penolakan…"
                    ></textarea>
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showVerify = false">Batal</button>
                <button
                    :class="verifyForm.status === 'verified' ? 'btn-success' : 'btn-danger'"
                    @click="doVerify"
                >
                    Simpan Hasil
                </button>
            </template>
        </Modal>
    </div>
</template>

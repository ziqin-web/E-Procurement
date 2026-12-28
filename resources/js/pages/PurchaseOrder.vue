<script setup>
import { ref, reactive, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../components/DataTable.vue';
import Modal from '../components/Modal.vue';
import StatusBadge from '../components/StatusBadge.vue';
import ItemEditor from '../components/ItemEditor.vue';
import { rupiah, tanggal } from '../utils';

const rows = ref([]);
const loading = ref(false);
const error = ref('');
const notice = ref('');
const search = ref('');
const filterStatus = ref('');

const columns = [
    { key: 'number', label: 'Nomor' },
    { key: 'subject', label: 'Uraian' },
    { key: 'vendor', label: 'Vendor', class: 'hidden md:table-cell' },
    { key: 'issue_date', label: 'Tanggal' },
    { key: 'grand_total', label: 'Nilai', class: 'text-right' },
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
        const res = await api.get('/purchase-orders', {
            params: { q: search.value, status: filterStatus.value, per_page: 50 },
        });
        rows.value = listOf(res.data);
    } catch (e) {
        error.value = msg(e);
    } finally {
        loading.value = false;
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
    loadMasters();
});

const today = () => new Date().toISOString().slice(0, 10);

const emptyForm = () => ({
    vendor_id: '',
    division_id: '',
    subject: '',
    description: '',
    issue_date: today(),
    delivery_date: '',
    delivery_place: '',
    payment_terms: '',
    tax_rate: 11,
    notes: '',
    items: [],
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
        vendor_id: row.vendor_id ?? '',
        division_id: row.division_id ?? '',
        subject: row.subject ?? '',
        description: row.description ?? '',
        issue_date: row.issue_date ? String(row.issue_date).slice(0, 10) : today(),
        delivery_date: row.delivery_date ? String(row.delivery_date).slice(0, 10) : '',
        delivery_place: row.delivery_place ?? '',
        payment_terms: row.payment_terms ?? '',
        tax_rate: Number(row.tax_rate ?? 11),
        notes: row.notes ?? '',
        items: (row.items ?? []).map((i) => ({ ...i })),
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
            delivery_date: form.delivery_date || null,
            category_id: null,
            items: (form.items ?? []).map((i) => ({
                name: i.name,
                specification: i.specification,
                quantity: i.quantity,
                unit: i.unit || 'unit',
                unit_price: i.unit_price,
            })),
        };
        if (editId.value) {
            await api.put(`/purchase-orders/${editId.value}`, payload);
        } else {
            await api.post('/purchase-orders', payload);
        }
        showForm.value = false;
        flash(editId.value ? 'PO diperbarui.' : 'PO berhasil dibuat.');
        load();
    } catch (e) {
        error.value = msg(e);
    } finally {
        saving.value = false;
    }
};

const showConvert = ref(false);
const convertForm = reactive({ source_type: 'rfq', source_id: '' });
const rfqSources = ref([]);
const tenderSources = ref([]);
const convertLoading = ref(false);

const openConvert = async () => {
    convertForm.source_type = 'rfq';
    convertForm.source_id = '';
    showConvert.value = true;
    convertLoading.value = true;
    try {
        const [r, t] = await Promise.all([
            api.get('/rfqs', { params: { status: 'awarded', per_page: 100 } }),
            api.get('/tenders', { params: { status: 'awarded', per_page: 100 } }),
        ]);
        rfqSources.value = listOf(r.data);
        tenderSources.value = listOf(t.data);
    } catch (e) {
        error.value = msg(e);
    } finally {
        convertLoading.value = false;
    }
};

const doConvert = async () => {
    if (!convertForm.source_id) return;
    try {
        const res = await api.post('/purchase-orders/convert', {
            source_type: convertForm.source_type,
            source_id: Number(convertForm.source_id),
        });
        showConvert.value = false;
        flash('PO berhasil dikonversi dari hasil pengadaan.');
        load();
        openDetail(res.data);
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
    detailLoading.value = true;
    detailError.value = '';
    try {
        const res = await api.get(`/purchase-orders/${row.id}`);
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
        const res = await api.get(`/purchase-orders/${detail.value.id}`);
        detail.value = res.data;
    } catch (e) {
        detailError.value = msg(e);
    }
    load();
};

const doSubmit = async () => {
    if (!confirm('Ajukan PO ini untuk persetujuan?')) return;
    try {
        const res = await api.post(`/purchase-orders/${detail.value.id}/submit`);
        detail.value = res.data;
        flash('PO diajukan untuk persetujuan.');
    } catch (e) {
        detailError.value = msg(e);
    }
};

const showSend = ref(false);
const sendForm = reactive({ channel: 'email', sent_to: '', notes: '' });

const openSend = () => {
    sendForm.channel = 'email';
    sendForm.sent_to = detail.value?.vendor?.email ?? '';
    sendForm.notes = '';
    showSend.value = true;
};

const doSend = async () => {
    try {
        const res = await api.post(`/purchase-orders/${detail.value.id}/send`, {
            channel: sendForm.channel,
            sent_to: sendForm.sent_to || null,
            notes: sendForm.notes || null,
        });
        detail.value = res.data;
        showSend.value = false;
        flash('PO dikirim ke vendor.');
    } catch (e) {
        detailError.value = msg(e);
    }
};

const showRevise = ref(false);
const reviseReason = ref('');

const doRevise = async () => {
    if (!reviseReason.value.trim()) {
        detailError.value = 'Alasan revisi wajib diisi.';
        return;
    }
    try {
        const res = await api.post(`/purchase-orders/${detail.value.id}/revise`, {
            reason: reviseReason.value,
        });
        detail.value = res.data;
        showRevise.value = false;
        reviseReason.value = '';
        flash('PO direvisi.');
    } catch (e) {
        detailError.value = msg(e);
    }
};

const showCancel = ref(false);
const cancelReason = ref('');

const doCancel = async () => {
    if (!cancelReason.value.trim()) {
        detailError.value = 'Alasan pembatalan wajib diisi.';
        return;
    }
    try {
        const res = await api.post(`/purchase-orders/${detail.value.id}/cancel`, {
            reason: cancelReason.value,
        });
        detail.value = res.data;
        showCancel.value = false;
        cancelReason.value = '';
        flash('PO dibatalkan.');
    } catch (e) {
        detailError.value = msg(e);
    }
};

const downloadPdf = async () => {
    try {
        const res = await api.get(`/purchase-orders/${detail.value.id}/pdf`, {
            responseType: 'blob',
        });
        const url = URL.createObjectURL(res.data);
        const a = document.createElement('a');
        a.href = url;
        a.download = `PO-${detail.value.number ?? detail.value.id}.pdf`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 5000);
    } catch (e) {
        detailError.value = msg(e);
    }
};

const deleteRow = async () => {
    if (!editId.value) return;
    if (!confirm('Hapus PO ini?')) return;
    try {
        await api.delete(`/purchase-orders/${editId.value}`);
        showForm.value = false;
        flash('PO dihapus.');
        load();
    } catch (e) {
        error.value = msg(e);
    }
};

const approvalLabel = (s) =>
    ({
        pending: 'Menunggu Persetujuan',
        approved: 'Disetujui',
        rejected: 'Ditolak',
        revision: 'Perlu Revisi',
    }[s] ?? s ?? '-');
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Purchase Order</h1>
                <p class="text-sm text-slate-500">
                    Pembuatan, konversi hasil pengadaan, approval, dan pengiriman PO.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button class="btn-secondary" @click="openConvert">Konversi dari RFQ/Tender</button>
                <button class="btn-primary" @click="openCreate">+ PO Baru</button>
            </div>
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
                        placeholder="Nomor / uraian PO…"
                        @keyup.enter="load"
                    />
                </div>
                <div>
                    <label class="label">Status</label>
                    <select v-model="filterStatus" class="input">
                        <option value="">Semua</option>
                        <option value="draft">Draft</option>
                        <option value="pending_approval">Menunggu Approval</option>
                        <option value="approved">Disetujui</option>
                        <option value="sent">Terkirim</option>
                        <option value="partially_received">Sebagian Diterima</option>
                        <option value="received">Diterima</option>
                        <option value="revised">Revisi</option>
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
                empty="Belum ada purchase order."
                @row-click="openDetail"
            >
                <template #cell-vendor="{ row }">{{ row.vendor?.company_name ?? '-' }}</template>
                <template #cell-issue_date="{ row }">{{ tanggal(row.issue_date) }}</template>
                <template #cell-grand_total="{ row }">
                    <span class="font-medium">{{ rupiah(row.grand_total) }}</span>
                </template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #actions="{ row }">
                    <button class="btn-secondary btn-sm" @click="openDetail(row)">Detail</button>
                </template>
            </DataTable>
        </div>

        <!-- Form PO -->
        <Modal
            :show="showForm"
            :title="editId ? 'Ubah Purchase Order' : 'Purchase Order Baru'"
            wide
            @close="showForm = false"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Vendor *</label>
                    <select v-model="form.vendor_id" class="input">
                        <option value="">— Pilih vendor —</option>
                        <option v-for="v in vendors" :key="v.id" :value="v.id">
                            {{ v.company_name }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label">Divisi *</label>
                    <select v-model="form.division_id" class="input">
                        <option value="">— Pilih divisi —</option>
                        <option v-for="d in divisions" :key="d.id" :value="d.id">{{ d.name }}</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Subjek *</label>
                    <input v-model="form.subject" class="input" placeholder="Uraian singkat PO" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Deskripsi</label>
                    <textarea v-model="form.description" class="input" rows="2"></textarea>
                </div>
                <div>
                    <label class="label">Tanggal Terbit</label>
                    <input v-model="form.issue_date" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Tanggal Pengiriman</label>
                    <input v-model="form.delivery_date" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Tempat Pengiriman</label>
                    <input v-model="form.delivery_place" class="input" placeholder="Lokasi serah terima" />
                </div>
                <div>
                    <label class="label">Syarat Pembayaran</label>
                    <input v-model="form.payment_terms" class="input" placeholder="Contoh: 30 hari setelah invoice" />
                </div>
                <div>
                    <label class="label">Pajak (PPN %)</label>
                    <input v-model.number="form.tax_rate" type="number" min="0" max="100" class="input" />
                </div>
                <div>
                    <label class="label">Catatan</label>
                    <input v-model="form.notes" class="input" />
                </div>
                <div class="sm:col-span-2">
                    <ItemEditor v-model="form.items" />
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

        <!-- Modal konversi -->
        <Modal :show="showConvert" title="Konversi ke Purchase Order" @close="showConvert = false">
            <div class="space-y-3">
                <div>
                    <label class="label">Sumber</label>
                    <select v-model="convertForm.source_type" class="input">
                        <option value="rfq">RFQ (E-Sourcing)</option>
                        <option value="tender">Tender</option>
                    </select>
                </div>
                <div>
                    <label class="label">Paket dengan Pemenang *</label>
                    <select v-model="convertForm.source_id" class="input" :disabled="convertLoading">
                        <option value="">
                            {{ convertLoading ? 'Memuat…' : '— Pilih paket —' }}
                        </option>
                        <template v-if="convertForm.source_type === 'rfq'">
                            <option v-for="r in rfqSources" :key="r.id" :value="r.id">
                                {{ r.number }} — {{ r.title }}
                            </option>
                        </template>
                        <template v-else>
                            <option v-for="t in tenderSources" :key="t.id" :value="t.id">
                                {{ t.number }} — {{ t.title }}
                            </option>
                        </template>
                    </select>
                </div>
                <p class="text-xs text-slate-500">
                    Hanya paket berstatus <strong>awarded</strong> (sudah ada pemenang) yang dapat
                    dikonversi.
                </p>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showConvert = false">Batal</button>
                <button class="btn-primary" :disabled="!convertForm.source_id" @click="doConvert">
                    Konversi
                </button>
            </template>
        </Modal>

        <!-- Detail PO -->
        <Modal :show="showDetail" title="Detail Purchase Order" wide @close="closeDetail">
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
                            Informasi PO
                        </h4>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ detail.number }} — {{ detail.subject }}
                        </p>
                        <p class="text-sm text-slate-500">
                            {{ detail.vendor?.company_name ?? '-' }} · {{ detail.division?.name ?? '-' }}
                        </p>
                    </div>
                    <StatusBadge :status="detail.status" />
                </div>

                <dl class="grid grid-cols-1 gap-x-6 sm:grid-cols-2">
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Tanggal Terbit</dt>
                        <dd class="font-medium text-slate-800">{{ tanggal(detail.issue_date) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Pengiriman</dt>
                        <dd class="font-medium text-slate-800">{{ tanggal(detail.delivery_date) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Tempat</dt>
                        <dd class="font-medium text-slate-800">{{ detail.delivery_place || '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Syarat Bayar</dt>
                        <dd class="font-medium text-slate-800">{{ detail.payment_terms || '-' }}</dd>
                    </div>
                </dl>

                <!-- Item -->
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Spesifikasi</th>
                                <th class="text-right">Qty</th>
                                <th>Satuan</th>
                                <th class="text-right">Harga</th>
                                <th class="text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, i) in detail.items ?? []" :key="i">
                                <td>{{ item.name }}</td>
                                <td>{{ item.specification || '-' }}</td>
                                <td class="text-right">{{ item.quantity }}</td>
                                <td>{{ item.unit }}</td>
                                <td class="text-right">{{ rupiah(item.unit_price) }}</td>
                                <td class="text-right font-medium">
                                    {{ rupiah(item.quantity * item.unit_price) }}
                                </td>
                            </tr>
                            <tr v-if="!(detail.items ?? []).length">
                                <td colspan="6" class="py-4 text-center text-slate-400">Tidak ada item.</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-right text-slate-500">Subtotal</td>
                                <td class="text-right font-medium">{{ rupiah(detail.subtotal) }}</td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-right text-slate-500">
                                    PPN ({{ detail.tax_rate }}%)
                                </td>
                                <td class="text-right font-medium">{{ rupiah(detail.tax_amount) }}</td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-right font-semibold text-slate-700">Grand Total</td>
                                <td class="text-right font-bold text-slate-800">
                                    {{ rupiah(detail.grand_total) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Riwayat approval -->
                <div>
                    <h4 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Riwayat Approval
                    </h4>
                    <div
                        v-if="detail.approval"
                        class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-medium text-slate-700">
                                Jenjang {{ detail.approval.current_level }} dari
                                {{ detail.approval.total_level }}
                            </span>
                            <span
                                class="badge"
                                :class="
                                    detail.approval.status === 'approved'
                                        ? 'bg-emerald-100 text-emerald-700'
                                        : detail.approval.status === 'rejected'
                                          ? 'bg-red-100 text-red-700'
                                          : 'bg-amber-100 text-amber-700'
                                "
                            >
                                {{ approvalLabel(detail.approval.status) }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Diajukan {{ tanggal(detail.approval.requested_at) }} · Nilai
                            {{ rupiah(detail.approval.amount) }}
                        </p>
                    </div>
                    <p v-else class="text-sm text-slate-400">
                        Belum ada pengajuan approval. Klik "Ajukan" untuk memulai.
                    </p>
                    <p v-if="detail.cancel_reason" class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                        Alasan pembatalan: {{ detail.cancel_reason }}
                    </p>
                </div>
            </div>

            <template #footer>
                <button class="btn-secondary" @click="closeDetail">Tutup</button>
                <button
                    v-if="detail && ['draft', 'revised'].includes(detail.status)"
                    class="btn-primary"
                    @click="doSubmit"
                >
                    Ajukan
                </button>
                <button
                    v-if="detail && ['approved', 'sent'].includes(detail.status)"
                    class="btn-secondary"
                    @click="openSend"
                >
                    Kirim
                </button>
                <button
                    v-if="detail && !['completed', 'received', 'cancelled'].includes(detail.status)"
                    class="btn-danger"
                    @click="showCancel = true"
                >
                    Batal
                </button>
                <button
                    v-if="detail && !['completed', 'received', 'cancelled'].includes(detail.status)"
                    class="btn-secondary"
                    @click="showRevise = true"
                >
                    Revisi
                </button>
                <button class="btn-success" @click="downloadPdf">Cetak PDF</button>
            </template>
        </Modal>

        <!-- Modal kirim -->
        <Modal :show="showSend" title="Kirim Purchase Order" @close="showSend = false">
            <div class="space-y-3">
                <div>
                    <label class="label">Kanal Pengiriman</label>
                    <select v-model="sendForm.channel" class="input">
                        <option value="email">Email</option>
                        <option value="portal">Vendor Portal</option>
                        <option value="print">Cetak / Fisik</option>
                    </select>
                </div>
                <div>
                    <label class="label">Dikirim Kepada</label>
                    <input v-model="sendForm.sent_to" class="input" placeholder="email vendor / PIC" />
                </div>
                <div>
                    <label class="label">Catatan</label>
                    <textarea v-model="sendForm.notes" class="input" rows="2"></textarea>
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showSend = false">Batal</button>
                <button class="btn-primary" @click="doSend">Kirim</button>
            </template>
        </Modal>

        <!-- Modal revisi -->
        <Modal :show="showRevise" title="Revisi Purchase Order" @close="showRevise = false">
            <div>
                <label class="label">Alasan Revisi *</label>
                <textarea v-model="reviseReason" class="input" rows="3" placeholder="Alasan revisi…"></textarea>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showRevise = false">Batal</button>
                <button class="btn-primary" @click="doRevise">Simpan Revisi</button>
            </template>
        </Modal>

        <!-- Modal batal -->
        <Modal :show="showCancel" title="Batalkan Purchase Order" @close="showCancel = false">
            <div>
                <label class="label">Alasan Pembatalan *</label>
                <textarea
                    v-model="cancelReason"
                    class="input"
                    rows="3"
                    placeholder="Alasan pembatalan…"
                ></textarea>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showCancel = false">Kembali</button>
                <button class="btn-danger" @click="doCancel">Batalkan PO</button>
            </template>
        </Modal>
    </div>
</template>

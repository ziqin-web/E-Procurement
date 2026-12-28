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

const overdue = ref([]);
const upcoming = ref([]);

const columns = [
    { key: 'number', label: 'Nomor' },
    { key: 'vendor_invoice_no', label: 'No. Faktur Vendor', class: 'hidden md:table-cell' },
    { key: 'vendor', label: 'Vendor' },
    { key: 'due_date', label: 'Jatuh Tempo' },
    { key: 'total_amount', label: 'Total', class: 'text-right' },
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
        const res = await api.get('/invoices', {
            params: { q: search.value, status: filterStatus.value, per_page: 50 },
        });
        rows.value = listOf(res.data);
    } catch (e) {
        error.value = msg(e);
    } finally {
        loading.value = false;
    }
};

const loadDue = async () => {
    try {
        const res = await api.get('/invoices/due', { params: { days: 30 } });
        overdue.value = listOf(res.data.overdue);
        upcoming.value = listOf(res.data.upcoming);
    } catch (e) {
        error.value = msg(e);
    }
};

const vendors = ref([]);
const pos = ref([]);
const receipts = ref([]);

const loadMasters = async () => {
    try {
        const [v, p, r] = await Promise.all([
            api.get('/vendors', { params: { per_page: 100 } }),
            api.get('/purchase-orders', { params: { per_page: 100 } }),
            api.get('/receipts', { params: { per_page: 100 } }),
        ]);
        vendors.value = listOf(v.data);
        pos.value = listOf(p.data);
        receipts.value = listOf(r.data);
    } catch (e) {
        error.value = msg(e);
    }
};

onMounted(() => {
    load();
    loadDue();
    loadMasters();
});

const emptyForm = () => ({
    vendor_invoice_no: '',
    vendor_id: '',
    po_id: '',
    receipt_id: '',
    title: '',
    invoice_date: new Date().toISOString().slice(0, 10),
    due_date: '',
    subtotal: 0,
    tax_rate: 11,
    withholding: 0,
    total_amount: 0,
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
        vendor_invoice_no: row.vendor_invoice_no ?? '',
        vendor_id: row.vendor_id ?? '',
        po_id: row.po_id ?? '',
        receipt_id: row.receipt_id ?? '',
        title: row.title ?? '',
        invoice_date: row.invoice_date ? String(row.invoice_date).slice(0, 10) : '',
        due_date: row.due_date ? String(row.due_date).slice(0, 10) : '',
        subtotal: Number(row.subtotal || 0),
        tax_rate: Number(row.tax_rate ?? 11),
        withholding: Number(row.withholding || 0),
        total_amount: Number(row.total_amount || 0),
        notes: row.notes ?? '',
        items: (row.items ?? []).map((i) => ({ ...i })),
    });
    editId.value = row.id;
    showForm.value = true;
};

const itemsSubtotal = () =>
    (form.items ?? []).reduce(
        (sum, i) => sum + Number(i.quantity || 0) * Number(i.unit_price || 0),
        0
    );

const autoTotal = () => {
    const subtotal = itemsSubtotal() > 0 ? itemsSubtotal() : Number(form.subtotal || 0);
    const tax = subtotal * (Number(form.tax_rate || 0) / 100);
    return subtotal + tax - Number(form.withholding || 0);
};

const saveForm = async () => {
    saving.value = true;
    error.value = '';
    try {
        const subtotal = itemsSubtotal() > 0 ? itemsSubtotal() : Number(form.subtotal || 0);
        const payload = {
            ...form,
            vendor_id: Number(form.vendor_id),
            po_id: form.po_id ? Number(form.po_id) : null,
            receipt_id: form.receipt_id ? Number(form.receipt_id) : null,
            subtotal,
            total_amount: subtotal + subtotal * (Number(form.tax_rate || 0) / 100) - Number(form.withholding || 0),
            items: (form.items ?? []).map((i) => ({
                name: i.name,
                quantity: i.quantity,
                unit: i.unit || 'unit',
                unit_price: i.unit_price,
            })),
        };
        if (editId.value) {
            await api.put(`/invoices/${editId.value}`, payload);
        } else {
            await api.post('/invoices', payload);
        }
        showForm.value = false;
        flash(editId.value ? 'Invoice diperbarui.' : 'Invoice berhasil dibuat.');
        load();
        loadDue();
    } catch (e) {
        error.value = msg(e);
    } finally {
        saving.value = false;
    }
};

const deleteRow = async () => {
    if (!editId.value) return;
    if (!confirm('Hapus invoice ini?')) return;
    try {
        await api.delete(`/invoices/${editId.value}`);
        showForm.value = false;
        flash('Invoice dihapus.');
        load();
        loadDue();
    } catch (e) {
        error.value = msg(e);
    }
};

const showDetail = ref(false);
const detail = ref(null);
const detailLoading = ref(false);
const detailError = ref('');

const matchResult = ref(null);

const openDetail = async (row) => {
    showDetail.value = true;
    detail.value = row;
    detailError.value = '';
    matchResult.value = null;
    detailLoading.value = true;
    try {
        const res = await api.get(`/invoices/${row.id}`);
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
    loadDue();
};

const refreshDetail = async () => {
    if (!detail.value) return;
    try {
        const res = await api.get(`/invoices/${detail.value.id}`);
        detail.value = res.data;
    } catch (e) {
        detailError.value = msg(e);
    }
    load();
    loadDue();
};

const doVerify = async () => {
    try {
        const res = await api.post(`/invoices/${detail.value.id}/verify`);
        detail.value = res.data.invoice ?? res.data;
        matchResult.value = res.data.match ?? null;
        flash('Verifikasi three-way matching selesai.');
        load();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const doApprove = async () => {
    if (!confirm('Setujui invoice ini?')) return;
    try {
        const res = await api.post(`/invoices/${detail.value.id}/approve`);
        detail.value = res.data;
        flash('Invoice disetujui.');
        load();
        loadDue();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const showReject = ref(false);
const rejectReason = ref('');

const doReject = async () => {
    if (!rejectReason.value.trim()) {
        detailError.value = 'Alasan penolakan wajib diisi.';
        return;
    }
    try {
        const res = await api.post(`/invoices/${detail.value.id}/reject`, {
            reason: rejectReason.value,
        });
        detail.value = res.data;
        showReject.value = false;
        rejectReason.value = '';
        flash('Invoice ditolak.');
        load();
        loadDue();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const showPay = ref(false);
const payForm = reactive({
    amount: 0,
    paid_at: new Date().toISOString().slice(0, 10),
    method: 'transfer',
    reference: '',
});
const payProof = ref(null);

const openPay = () => {
    const remaining = Number(detail.value?.total_amount || 0) - Number(detail.value?.paid_amount || 0);
    payForm.amount = remaining > 0 ? remaining : 0;
    payForm.paid_at = new Date().toISOString().slice(0, 10);
    payForm.method = 'transfer';
    payForm.reference = '';
    payProof.value = null;
    showPay.value = true;
};

const doPay = async () => {
    try {
        const fd = new FormData();
        fd.append('amount', Number(payForm.amount));
        fd.append('paid_at', payForm.paid_at);
        fd.append('method', payForm.method);
        if (payForm.reference) fd.append('reference', payForm.reference);
        if (payProof.value) fd.append('proof', payProof.value);
        const res = await api.post(`/invoices/${detail.value.id}/pay`, fd);
        detail.value = res.data.invoice ?? res.data;
        showPay.value = false;
        flash('Pembayaran tercatat.');
        load();
        loadDue();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const downloadPdf = async () => {
    try {
        const res = await api.get(`/invoices/${detail.value.id}/pdf`, { responseType: 'blob' });
        const url = URL.createObjectURL(res.data);
        const a = document.createElement('a');
        a.href = url;
        a.download = `INV-${detail.value.number ?? detail.value.id}.pdf`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 5000);
    } catch (e) {
        detailError.value = msg(e);
    }
};

const matchText = (v) => (v === true ? 'Cocok ✅' : v === false ? 'Tidak Cocok ❓' : 'Belum dicek');
const matchClass = (v) =>
    v === true ? 'text-emerald-700' : v === false ? 'text-red-600' : 'text-slate-400';

const methodLabel = (m) =>
    ({
        transfer: 'Transfer',
        giro: 'Giro',
        cash: 'Tunai',
        virtual_account: 'Virtual Account',
    }[m] ?? m ?? '-');
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Invoice &amp; Pembayaran</h1>
                <p class="text-sm text-slate-500">
                    Verifikasi three-way matching, persetujuan, dan pencatatan pembayaran.
                </p>
            </div>
            <button class="btn-primary" @click="openCreate">+ Invoice Baru</button>
        </div>

        <div v-if="notice" class="rounded-lg bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700">
            {{ notice }}
        </div>
        <div v-if="error" class="rounded-lg bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700">
            {{ error }}
        </div>

        <!-- Panel jatuh tempo -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-red-700">
                      ⚠️ Jatuh Tempo Terlewat ({{ overdue.length }})
                    </h3>
                </div>
                <ul v-if="overdue.length" class="space-y-1.5 text-sm">
                    <li
                        v-for="inv in overdue.slice(0, 5)"
                        :key="inv.id"
                        class="flex items-center justify-between gap-2 rounded-md bg-white/70 px-2.5 py-1.5"
                    >
                        <span class="truncate text-slate-700">
                            {{ inv.number }} · {{ inv.vendor?.company_name ?? '-' }}
                        </span>
                        <span class="shrink-0 font-semibold text-red-700">
                            {{ tanggal(inv.due_date) }} · {{ rupiah(inv.total_amount) }}
                        </span>
                    </li>
                </ul>
                <p v-else class="text-sm text-red-500">Tidak ada invoice terlambat. 🎉</p>
                <p v-if="overdue.length > 5" class="mt-1 text-xs text-red-500">
                    …dan {{ overdue.length - 5 }} lainnya.
                </p>
            </div>

            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-amber-700">
                      ⏳ Jatuh Tempo 30 Hari ke Depan ({{ upcoming.length }})
                    </h3>
                </div>
                <ul v-if="upcoming.length" class="space-y-1.5 text-sm">
                    <li
                        v-for="inv in upcoming.slice(0, 5)"
                        :key="inv.id"
                        class="flex items-center justify-between gap-2 rounded-md bg-white/70 px-2.5 py-1.5"
                    >
                        <span class="truncate text-slate-700">
                            {{ inv.number }} · {{ inv.vendor?.company_name ?? '-' }}
                        </span>
                        <span class="shrink-0 font-semibold text-amber-700">
                            {{ tanggal(inv.due_date) }} · {{ rupiah(inv.total_amount) }}
                        </span>
                    </li>
                </ul>
                <p v-else class="text-sm text-amber-600">Tidak ada jatuh tempo mendatang.</p>
                <p v-if="upcoming.length > 5" class="mt-1 text-xs text-amber-600">
                    …dan {{ upcoming.length - 5 }} lainnya.
                </p>
            </div>
        </div>

        <div class="card p-4">
            <div class="flex flex-wrap items-end gap-3">
                <div class="min-w-48 flex-1">
                    <label class="label">Cari</label>
                    <input
                        v-model="search"
                        class="input"
                        placeholder="Nomor / faktur vendor…"
                        @keyup.enter="load"
                    />
                </div>
                <div>
                    <label class="label">Status</label>
                    <select v-model="filterStatus" class="input">
                        <option value="">Semua</option>
                        <option value="submitted">Diajukan</option>
                        <option value="document_check">Cek Dokumen</option>
                        <option value="matched">Cocok (3-Way)</option>
                        <option value="approved">Disetujui</option>
                        <option value="partially_paid">Bayar Sebagian</option>
                        <option value="paid">Lunas</option>
                        <option value="rejected">Ditolak</option>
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
                empty="Belum ada invoice."
                @row-click="openDetail"
            >
                <template #cell-vendor_invoice_no="{ row }">{{ row.vendor_invoice_no ?? '-' }}</template>
                <template #cell-vendor="{ row }">{{ row.vendor?.company_name ?? '-' }}</template>
                <template #cell-due_date="{ row }">{{ tanggal(row.due_date) }}</template>
                <template #cell-total_amount="{ row }">
                    <span class="font-medium">{{ rupiah(row.total_amount) }}</span>
                    <span
                        v-if="Number(row.paid_amount) > 0 && Number(row.paid_amount) < Number(row.total_amount)"
                        class="ml-1 text-xs text-amber-600"
                    >
                        (dibayar {{ rupiah(row.paid_amount) }})
                    </span>
                </template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #actions="{ row }">
                    <button class="btn-secondary btn-sm" @click="openDetail(row)">Detail</button>
                </template>
            </DataTable>
        </div>

        <!-- Form invoice -->
        <Modal
            :show="showForm"
            :title="editId ? 'Ubah Invoice' : 'Invoice Baru'"
            wide
            @close="showForm = false"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">No. Faktur Vendor *</label>
                    <input v-model="form.vendor_invoice_no" class="input" />
                </div>
                <div>
                    <label class="label">Vendor *</label>
                    <select v-model="form.vendor_id" class="input">
                        <option value="">— Pilih vendor —</option>
                        <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.company_name }}</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Judul *</label>
                    <input v-model="form.title" class="input" placeholder="Uraian tagihan" />
                </div>
                <div>
                    <label class="label">Purchase Order</label>
                    <select v-model="form.po_id" class="input">
                        <option value="">— Pilih PO —</option>
                        <option v-for="po in pos" :key="po.id" :value="po.id">
                            {{ po.number }} — {{ po.subject }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label">Penerimaan (BAST)</label>
                    <select v-model="form.receipt_id" class="input">
                        <option value="">— Pilih BAST —</option>
                        <option v-for="r in receipts" :key="r.id" :value="r.id">
                            {{ r.number }} — {{ r.title }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label">Tanggal Invoice *</label>
                    <input v-model="form.invoice_date" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Jatuh Tempo *</label>
                    <input v-model="form.due_date" type="date" class="input" />
                </div>
                <div>
                    <label class="label">PPN (%)</label>
                    <input v-model.number="form.tax_rate" type="number" min="0" max="100" class="input" />
                </div>
                <div>
                    <label class="label">PPh / Potongan</label>
                    <input v-model.number="form.withholding" type="number" min="0" class="input" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Catatan</label>
                    <textarea v-model="form.notes" class="input" rows="2"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <ItemEditor
                        v-model="form.items"
                        @update:modelValue="form.subtotal = itemsSubtotal()"
                    />
                </div>
                <div class="sm:col-span-2 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-4 py-2.5 text-sm">
                    <span class="text-slate-500">
                        Subtotal: <strong>{{ rupiah(itemsSubtotal() || form.subtotal) }}</strong>
                    </span>
                    <span class="text-slate-500">
                        Estimasi total:
                        <strong class="text-slate-800">{{ rupiah(autoTotal()) }}</strong>
                    </span>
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

        <!-- Detail invoice -->
        <Modal :show="showDetail" title="Detail Invoice" wide @close="closeDetail">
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
                            Informasi Invoice
                        </h4>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ detail.number }} — {{ detail.title }}
                        </p>
                        <p class="text-sm text-slate-500">
                            {{ detail.vendor?.company_name ?? '-' }} · Faktur vendor:
                            {{ detail.vendor_invoice_no }} · PO: {{ detail.po?.number ?? '-' }}
                        </p>
                    </div>
                    <StatusBadge :status="detail.status" />
                </div>

                <dl class="grid grid-cols-1 gap-x-6 sm:grid-cols-2">
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Tanggal Invoice</dt>
                        <dd class="font-medium text-slate-800">{{ tanggal(detail.invoice_date) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Jatuh Tempo</dt>
                        <dd class="font-medium text-slate-800">{{ tanggal(detail.due_date) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Subtotal</dt>
                        <dd class="font-medium text-slate-800">{{ rupiah(detail.subtotal) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">PPN ({{ detail.tax_rate }}%)</dt>
                        <dd class="font-medium text-slate-800">{{ rupiah(detail.tax_amount) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Total Tagihan</dt>
                        <dd class="font-bold text-slate-800">{{ rupiah(detail.total_amount) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                        <dt class="text-slate-500">Sudah Dibayar</dt>
                        <dd class="font-medium text-emerald-700">{{ rupiah(detail.paid_amount) }}</dd>
                    </div>
                </dl>

                <!-- Item -->
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Uraian</th>
                                <th class="text-right">Qty</th>
                                <th>Satuan</th>
                                <th class="text-right">Harga</th>
                                <th class="text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, i) in detail.items ?? []" :key="i">
                                <td>{{ item.name }}</td>
                                <td class="text-right">{{ item.quantity }}</td>
                                <td>{{ item.unit }}</td>
                                <td class="text-right">{{ rupiah(item.unit_price) }}</td>
                                <td class="text-right font-medium">
                                    {{ rupiah(item.quantity * item.unit_price) }}
                                </td>
                            </tr>
                            <tr v-if="!(detail.items ?? []).length">
                                <td colspan="5" class="py-4 text-center text-slate-400">Tidak ada item.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pencocokan 3 arah -->
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <div class="mb-2 flex items-center justify-between">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Three-Way Matching (PO · Penerimaan · Harga)
                        </h4>
                        <button class="btn-secondary btn-sm" @click="doVerify">Verifikasi</button>
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <div class="rounded-md bg-white px-3 py-2 text-sm">
                            <p class="text-xs text-slate-400">Cocok dengan PO</p>
                            <p class="font-semibold" :class="matchClass(detail.match_po)">
                                {{ matchResult ? matchText(matchResult.po) : matchText(detail.match_po) }}
                            </p>
                        </div>
                        <div class="rounded-md bg-white px-3 py-2 text-sm">
                            <p class="text-xs text-slate-400">Cocok dengan Penerimaan</p>
                            <p class="font-semibold" :class="matchClass(detail.match_receipt)">
                                {{
                                    matchResult
                                        ? matchText(matchResult.receipt)
                                        : matchText(detail.match_receipt)
                                }}
                            </p>
                        </div>
                        <div class="rounded-md bg-white px-3 py-2 text-sm">
                            <p class="text-xs text-slate-400">Cocok Harga</p>
                            <p class="font-semibold" :class="matchClass(detail.match_price)">
                                {{ matchResult ? matchText(matchResult.price) : matchText(detail.match_price) }}
                            </p>
                        </div>
                    </div>
                    <p v-if="matchResult?.notes" class="mt-2 text-xs text-slate-500">
                        {{ matchResult.notes }}
                    </p>
                </div>

                <!-- Riwayat pembayaran -->
                <div>
                    <h4 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Riwayat Pembayaran
                    </h4>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th class="text-right">Jumlah</th>
                                    <th>Metode</th>
                                    <th>Referensi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="p in detail.payments ?? []" :key="p.id">
                                    <td>{{ tanggal(p.paid_at) }}</td>
                                    <td class="text-right font-medium text-emerald-700">
                                        {{ rupiah(p.amount) }}
                                    </td>
                                    <td>{{ methodLabel(p.method) }}</td>
                                    <td>{{ p.reference || '-' }}</td>
                                </tr>
                                <tr v-if="!(detail.payments ?? []).length">
                                    <td colspan="4" class="py-4 text-center text-slate-400">
                                        Belum ada pembayaran.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-if="detail.rejection_reason" class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                        Alasan penolakan: {{ detail.rejection_reason }}
                    </p>
                </div>
            </div>

            <template #footer>
                <button class="btn-secondary" @click="closeDetail">Tutup</button>
                <button
                    v-if="detail && !['paid', 'approved', 'rejected'].includes(detail.status)"
                    class="btn-secondary"
                    @click="doVerify"
                >
                    Verifikasi
                </button>
                <button
                    v-if="detail && ['matched', 'document_check'].includes(detail.status)"
                    class="btn-success"
                    @click="doApprove"
                >
                    Setujui
                </button>
                <button
                    v-if="detail && !['paid', 'rejected', 'cancelled'].includes(detail.status)"
                    class="btn-danger"
                    @click="showReject = true"
                >
                    Tolak
                </button>
                <button
                    v-if="detail && ['approved', 'partially_paid'].includes(detail.status)"
                    class="btn-primary"
                    @click="openPay"
                >
                    Bayar
                </button>
                <button class="btn-secondary" @click="downloadPdf">Cetak</button>
            </template>
        </Modal>

        <!-- Modal tolak -->
        <Modal :show="showReject" title="Tolak Invoice" @close="showReject = false">
            <div>
                <label class="label">Alasan Penolakan *</label>
                <textarea
                    v-model="rejectReason"
                    class="input"
                    rows="3"
                    placeholder="Alasan penolakan…"
                ></textarea>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showReject = false">Kembali</button>
                <button class="btn-danger" @click="doReject">Tolak Invoice</button>
            </template>
        </Modal>

        <!-- Modal bayar -->
        <Modal :show="showPay" title="Catat Pembayaran" @close="showPay = false">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Jumlah Bayar *</label>
                    <input v-model.number="payForm.amount" type="number" min="0.01" step="any" class="input" />
                </div>
                <div>
                    <label class="label">Tanggal Bayar *</label>
                    <input v-model="payForm.paid_at" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Metode *</label>
                    <select v-model="payForm.method" class="input">
                        <option value="transfer">Transfer</option>
                        <option value="giro">Giro</option>
                        <option value="cash">Tunai</option>
                        <option value="virtual_account">Virtual Account</option>
                    </select>
                </div>
                <div>
                    <label class="label">Referensi</label>
                    <input v-model="payForm.reference" class="input" placeholder="No. ref transfer" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Bukti Pembayaran</label>
                    <input
                        type="file"
                        class="input"
                        accept="image/*,.pdf"
                        @change="payProof = $event.target.files[0]"
                    />
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showPay = false">Batal</button>
                <button class="btn-primary" @click="doPay">Simpan Pembayaran</button>
            </template>
        </Modal>
    </div>
</template>

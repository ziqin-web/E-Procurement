<script setup>
import { ref, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../../components/DataTable.vue';
import Modal from '../../components/Modal.vue';
import StatusBadge from '../../components/StatusBadge.vue';
import { rupiah, tanggal } from '../../utils';

const rows = ref([]);
const loading = ref(false);
const page = ref(1);
const lastPage = ref(1);

const columns = [
    { key: 'number', label: 'No. Invoice' },
    { key: 'vendor_invoice_no', label: 'No. Invoice Vendor' },
    { key: 'total_amount', label: 'Total', class: 'text-right' },
    { key: 'due_date', label: 'Jatuh Tempo' },
    { key: 'status', label: 'Status' },
];

// pilihan PO & kontrak untuk form pengajuan
const poOptions = ref([]);
const contractOptions = ref([]);

const showForm = ref(false);
const saving = ref(false);
const emptyForm = () => ({
    vendor_invoice_no: '',
    po_id: '',
    contract_id: '',
    title: '',
    invoice_date: '',
    due_date: '',
    subtotal: '',
    total_amount: '',
    notes: '',
});
const form = ref(emptyForm());

const showDetail = ref(false);
const detail = ref(null);
const detailLoading = ref(false);

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get('/portal/invoices', { params: { page: page.value } });
        rows.value = data.data || [];
        lastPage.value = data.last_page || 1;
        page.value = data.current_page || page.value;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat data invoice.');
    } finally {
        loading.value = false;
    }
};

const loadOptions = async () => {
    try {
        const [po, contract] = await Promise.all([
            api.get('/portal/purchase-orders'),
            api.get('/portal/contracts'),
        ]);
        poOptions.value = po.data.data || [];
        contractOptions.value = contract.data.data || [];
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat pilihan PO/kontrak.');
    }
};

const goTo = (p) => {
    if (p >= 1 && p <= lastPage.value && p !== page.value) {
        page.value = p;
        load();
    }
};

const openForm = () => {
    form.value = emptyForm();
    showForm.value = true;
    if (!poOptions.value.length && !contractOptions.value.length) loadOptions();
};

const submitForm = async () => {
    if (!form.value.vendor_invoice_no || !form.value.title || !form.value.invoice_date || !form.value.due_date) {
        alert('Nomor invoice vendor, judul, tanggal invoice, dan jatuh tempo wajib diisi.');
        return;
    }
    if (form.value.subtotal === '' || form.value.total_amount === '') {
        alert('Subtotal dan total amount wajib diisi.');
        return;
    }

    saving.value = true;
    try {
        const payload = {
            vendor_invoice_no: form.value.vendor_invoice_no,
            title: form.value.title,
            invoice_date: form.value.invoice_date,
            due_date: form.value.due_date,
            subtotal: Number(form.value.subtotal),
            total_amount: Number(form.value.total_amount),
            notes: form.value.notes || null,
        };
        if (form.value.po_id) payload.po_id = Number(form.value.po_id);
        if (form.value.contract_id) payload.contract_id = Number(form.value.contract_id);

        await api.post('/portal/invoices', payload);
        alert('Invoice berhasil diajukan.');
        showForm.value = false;
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal mengajukan invoice.');
    } finally {
        saving.value = false;
    }
};

const openDetail = async (row) => {
    showDetail.value = true;
    detailLoading.value = true;
    detail.value = row;
    try {
        const { data } = await api.get(`/invoices/${row.id}`);
        detail.value = data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat detail invoice.');
    } finally {
        detailLoading.value = false;
    }
};

const paymentTotal = (inv) =>
    (inv.payments || []).reduce((sum, p) => sum + Number(p.amount || 0), 0);

onMounted(load);
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Invoice</h1>
                <p class="text-sm text-slate-500">Daftar invoice dan pengajuan tagihan baru.</p>
            </div>
            <div class="flex gap-2">
                <button class="btn-secondary" :disabled="loading" @click="load">Muat Ulang</button>
                <button class="btn-primary" @click="openForm">＋ Ajukan Invoice</button>
            </div>
        </div>

        <section class="card overflow-hidden">
            <DataTable
                :columns="columns"
                :rows="rows"
                :loading="loading"
                empty="Belum ada invoice."
                @row-click="openDetail"
            >
                <template #cell-total_amount="{ row }">
                    <span class="whitespace-nowrap">{{ rupiah(row.total_amount) }}</span>
                </template>
                <template #cell-due_date="{ row }">
                    <span class="whitespace-nowrap">{{ tanggal(row.due_date) }}</span>
                </template>
                <template #cell-status="{ row }">
                    <StatusBadge :status="row.status" />
                </template>
                <template #actions="{ row }">
                    <button class="btn-secondary btn-sm" @click.stop="openDetail(row)">Detail</button>
                </template>
            </DataTable>

            <div class="flex items-center justify-between border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
                <span>Halaman {{ page }} dari {{ lastPage }}</span>
                <div class="flex gap-2">
                    <button
                        class="btn-secondary btn-sm"
                        :disabled="page <= 1 || loading"
                        @click="goTo(page - 1)"
                    >
                        ‹ Sebelumnya
                    </button>
                    <button
                        class="btn-secondary btn-sm"
                        :disabled="page >= lastPage || loading"
                        @click="goTo(page + 1)"
                    >
                        Berikutnya ›
                    </button>
                </div>
            </div>
        </section>

        <!-- Modal pengajuan invoice -->
        <Modal :show="showForm" title="Ajukan Invoice Baru" wide @close="showForm = false">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">No. Invoice Vendor *</label>
                    <input v-model="form.vendor_invoice_no" class="input" placeholder="Contoh: INV/VND/001" />
                </div>
                <div>
                    <label class="label">Judul *</label>
                    <input v-model="form.title" class="input" placeholder="Perihal tagihan" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Purchase Order</label>
                    <select v-model="form.po_id" class="input">
                        <option value="">— Tanpa PO —</option>
                        <option v-for="po in poOptions" :key="po.id" :value="po.id">
                            {{ po.number }} — {{ po.subject }}
                        </option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Kontrak (opsional)</label>
                    <select v-model="form.contract_id" class="input">
                        <option value="">— Tanpa Kontrak —</option>
                        <option v-for="c in contractOptions" :key="c.id" :value="c.id">
                            {{ c.number }} — {{ c.title }}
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
                    <label class="label">Subtotal (Rp) *</label>
                    <input v-model.number="form.subtotal" type="number" min="0" step="any" class="input" placeholder="0" />
                </div>
                <div>
                    <label class="label">Total Amount (Rp) *</label>
                    <input
                        v-model.number="form.total_amount"
                        type="number"
                        min="0"
                        step="any"
                        class="input"
                        placeholder="0"
                    />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Catatan</label>
                    <textarea v-model="form.notes" rows="3" class="input" placeholder="Catatan tambahan…"></textarea>
                </div>
            </div>

            <template #footer>
                <button class="btn-secondary" @click="showForm = false">Batal</button>
                <button class="btn-primary" :disabled="saving" @click="submitForm">
                    {{ saving ? 'Menyimpan…' : 'Ajukan Invoice' }}
                </button>
            </template>
        </Modal>

        <!-- Modal detail invoice -->
        <Modal :show="showDetail" title="Detail Invoice" wide @close="showDetail = false">
            <template v-if="detail">
                <div v-if="detailLoading" class="py-6 text-center text-sm text-slate-400">
                    Memuat detail invoice…
                </div>
                <template v-else>
                    <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <p class="label">No. Invoice</p>
                            <p class="text-sm font-medium text-slate-800">{{ detail.number }}</p>
                        </div>
                        <div>
                            <p class="label">No. Invoice Vendor</p>
                            <p class="text-sm text-slate-800">{{ detail.vendor_invoice_no }}</p>
                        </div>
                        <div>
                            <p class="label">Status</p>
                            <StatusBadge :status="detail.status" />
                        </div>
                        <div class="sm:col-span-2 lg:col-span-3">
                            <p class="label">Judul</p>
                            <p class="text-sm text-slate-800">{{ detail.title }}</p>
                        </div>
                        <div>
                            <p class="label">Tanggal Invoice</p>
                            <p class="text-sm text-slate-800">{{ tanggal(detail.invoice_date) }}</p>
                        </div>
                        <div>
                            <p class="label">Jatuh Tempo</p>
                            <p class="text-sm" :class="detail.is_overdue ? 'font-semibold text-red-600' : 'text-slate-800'">
                                {{ tanggal(detail.due_date) }}
                            </p>
                        </div>
                        <div>
                            <p class="label">Purchase Order</p>
                            <p class="text-sm text-slate-800">{{ detail.po?.number || '-' }}</p>
                        </div>
                        <div>
                            <p class="label">Subtotal</p>
                            <p class="text-sm text-slate-800">{{ rupiah(detail.subtotal) }}</p>
                        </div>
                        <div>
                            <p class="label">Pajak</p>
                            <p class="text-sm text-slate-800">{{ rupiah(detail.tax_amount) }}</p>
                        </div>
                        <div>
                            <p class="label">Total</p>
                            <p class="text-sm font-semibold text-slate-800">{{ rupiah(detail.total_amount) }}</p>
                        </div>
                        <div>
                            <p class="label">Sudah Dibayar</p>
                            <p class="text-sm text-slate-800">{{ rupiah(detail.paid_amount) }}</p>
                        </div>
                    </div>

                    <!-- Rincian item -->
                    <div class="mt-5">
                        <p class="label">Rincian Item</p>
                        <div class="overflow-x-auto rounded-lg border border-slate-200">
                            <table class="table-base">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th class="text-right">Qty</th>
                                        <th>Satuan</th>
                                        <th class="text-right">Harga Satuan</th>
                                        <th class="text-right">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="!detail.items?.length">
                                        <td colspan="5" class="py-6 text-center text-slate-400">Belum ada item.</td>
                                    </tr>
                                    <tr v-for="it in detail.items" :key="it.id">
                                        <td class="font-medium text-slate-800">{{ it.name }}</td>
                                        <td class="text-right">{{ it.quantity }}</td>
                                        <td>{{ it.unit }}</td>
                                        <td class="text-right">{{ rupiah(it.unit_price) }}</td>
                                        <td class="whitespace-nowrap text-right">{{ rupiah(it.total_price) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Pembayaran -->
                    <div class="mt-5">
                        <p class="label">Riwayat Pembayaran</p>
                        <div class="overflow-x-auto rounded-lg border border-slate-200">
                            <table class="table-base">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th class="text-right">Nominal</th>
                                        <th>Metode</th>
                                        <th>Referensi</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="!detail.payments?.length">
                                        <td colspan="5" class="py-6 text-center text-slate-400">
                                            Belum ada pembayaran.
                                        </td>
                                    </tr>
                                    <tr v-for="p in detail.payments" :key="p.id">
                                        <td class="whitespace-nowrap">{{ tanggal(p.paid_at) }}</td>
                                        <td class="whitespace-nowrap text-right">{{ rupiah(p.amount) }}</td>
                                        <td>{{ p.method || '-' }}</td>
                                        <td>{{ p.reference || '-' }}</td>
                                        <td class="text-xs text-slate-500">{{ p.notes || '-' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-2 text-right text-sm text-slate-600">
                            Total dibayar:
                            <strong>{{ rupiah(paymentTotal(detail)) }}</strong>
                        </p>
                    </div>

                    <div v-if="detail.rejection_reason" class="mt-4 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">
                        Alasan penolakan: {{ detail.rejection_reason }}
                    </div>
                </template>
            </template>

            <template #footer>
                <button class="btn-secondary" @click="showDetail = false">Tutup</button>
            </template>
        </Modal>
    </div>
</template>

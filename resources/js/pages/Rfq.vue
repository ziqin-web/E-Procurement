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
    { key: 'title', label: 'Judul' },
    { key: 'division', label: 'Divisi', class: 'hidden md:table-cell' },
    { key: 'close_at', label: 'Batas Tutup' },
    { key: 'budget_amount', label: 'Anggaran', class: 'text-right' },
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
        const res = await api.get('/rfqs', {
            params: { q: search.value, status: filterStatus.value, per_page: 50 },
        });
        rows.value = listOf(res.data);
    } catch (e) {
        error.value = msg(e);
    } finally {
        loading.value = false;
    }
};

const divisions = ref([]);
const categories = ref([]);
const vendors = ref([]);

const loadMasters = async () => {
    try {
        const [d, c, v] = await Promise.all([
            api.get('/divisions', { params: { per_page: 100 } }),
            api.get('/categories', { params: { per_page: 100 } }),
            api.get('/vendors', { params: { per_page: 100 } }),
        ]);
        divisions.value = listOf(d.data);
        categories.value = listOf(c.data);
        vendors.value = listOf(v.data);
    } catch (e) {
        error.value = msg(e);
    }
};

onMounted(() => {
    load();
    loadMasters();
});

const emptyForm = () => ({
    title: '',
    description: '',
    division_id: '',
    category_id: '',
    budget_amount: 0,
    publish_at: '',
    close_at: '',
    selection_method: 'lowest_price',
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
        title: row.title ?? '',
        description: row.description ?? '',
        division_id: row.division_id ?? '',
        category_id: row.category_id ?? '',
        budget_amount: Number(row.budget_amount || 0),
        publish_at: row.publish_at ? String(row.publish_at).slice(0, 16).replace(' ', 'T') : '',
        close_at: row.close_at ? String(row.close_at).slice(0, 16).replace(' ', 'T') : '',
        selection_method: row.selection_method ?? 'lowest_price',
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
            publish_at: form.publish_at || null,
            close_at: form.close_at || null,
            category_id: form.category_id || null,
        };
        if (editId.value) {
            await api.put(`/rfqs/${editId.value}`, payload);
        } else {
            await api.post('/rfqs', payload);
        }
        showForm.value = false;
        flash(editId.value ? 'RFQ berhasil diperbarui.' : 'RFQ berhasil dibuat.');
        load();
    } catch (e) {
        error.value = msg(e);
    } finally {
        saving.value = false;
    }
};

const showDetail = ref(false);
const detail = ref(null);
const detailLoading = ref(false);

const comparison = ref(null);
const comparisonError = ref('');
const comparisonLoading = ref(false);

const clarifications = ref([]);
const question = ref('');
const answerDrafts = reactive({});

const openDetail = async (row) => {
    showDetail.value = true;
    detail.value = row;
    detailLoading.value = true;
    comparison.value = null;
    comparisonError.value = '';
    clarifications.value = [];
    try {
        const res = await api.get(`/rfqs/${row.id}`);
        detail.value = res.data;
    } catch (e) {
        error.value = msg(e);
    } finally {
        detailLoading.value = false;
    }
    loadComparison();
    loadClarifications();
};

const loadComparison = async () => {
    if (!detail.value) return;
    comparisonLoading.value = true;
    comparisonError.value = '';
    comparison.value = null;
    try {
        const res = await api.get(`/rfqs/${detail.value.id}/comparison`);
        comparison.value = res.data;
    } catch (e) {
        if (e.response?.status === 423) {
            comparisonError.value = 'Penawaran masih terkunci sampai batas waktu.';
        } else {
            comparisonError.value = msg(e);
        }
    } finally {
        comparisonLoading.value = false;
    }
};

const loadClarifications = async () => {
    if (!detail.value) return;
    try {
        const res = await api.get(`/rfqs/${detail.value.id}/clarifications`);
        clarifications.value = listOf(res.data);
    } catch (e) {
        error.value = msg(e);
    }
};

const askClarification = async () => {
    if (!question.value.trim()) return;
    try {
        await api.post(`/rfqs/${detail.value.id}/clarifications`, { question: question.value });
        question.value = '';
        flash('Pertanyaan klarifikasi terkirim.');
        loadClarifications();
    } catch (e) {
        error.value = msg(e);
    }
};

const answerClarification = async (c) => {
    const text = (answerDrafts[c.id] ?? '').trim();
    if (!text) return;
    try {
        await api.post(`/rfqs/${detail.value.id}/clarifications/${c.id}/answer`, { answer: text });
        answerDrafts[c.id] = '';
        flash('Jawaban klarifikasi tersimpan.');
        loadClarifications();
    } catch (e) {
        error.value = msg(e);
    }
};

const closeDetail = () => {
    showDetail.value = false;
    detail.value = null;
    load();
};

const runAction = async (path, body, successText) => {
    try {
        const res = await api.post(`/rfqs/${detail.value.id}${path}`, body ?? {});
        detail.value = res.data;
        flash(successText);
        load();
        return true;
    } catch (e) {
        error.value = msg(e);
        return false;
    }
};

const showPublish = ref(false);
const publishForm = reactive({ publish_at: '', close_at: '' });

const openPublish = () => {
    publishForm.publish_at = detail.value?.publish_at
        ? String(detail.value.publish_at).slice(0, 16).replace(' ', 'T')
        : '';
    publishForm.close_at = detail.value?.close_at
        ? String(detail.value.close_at).slice(0, 16).replace(' ', 'T')
        : '';
    showPublish.value = true;
};

const doPublish = async () => {
    const ok = await runAction(
        '/publish',
        { publish_at: publishForm.publish_at || null, close_at: publishForm.close_at },
        'RFQ berhasil dipublikasikan.'
    );
    if (ok) showPublish.value = false;
};

const doClose = async () => {
    if (!confirm('Tutup RFQ dan buka seluruh penawaran?')) return;
    await runAction('/close', {}, 'RFQ ditutup, penawaran dibuka.');
};

const doCancel = async () => {
    if (!confirm('Batalkan RFQ ini?')) return;
    await runAction('/cancel', {}, 'RFQ dibatalkan.');
};

const showInvite = ref(false);
const inviteIds = ref([]);

const openInvite = () => {
    inviteIds.value = [];
    showInvite.value = true;
};

const doInvite = async () => {
    if (!inviteIds.value.length) return;
    try {
        const res = await api.post(`/rfqs/${detail.value.id}/vendors`, { vendor_ids: inviteIds.value });
        detail.value = res.data;
        showInvite.value = false;
        flash('Vendor berhasil diundang.');
    } catch (e) {
        error.value = msg(e);
    }
};

const doUninvite = async (vendorId) => {
    if (!confirm('Hapus undangan vendor ini?')) return;
    try {
        const res = await api.delete(`/rfqs/${detail.value.id}/vendors/${vendorId}`);
        detail.value = res.data;
        flash('Undangan vendor dihapus.');
    } catch (e) {
        error.value = msg(e);
    }
};

const showAward = ref(false);
const awardForm = reactive({ vendor_id: '', notes: '' });

const openAward = () => {
    awardForm.vendor_id = detail.value?.awarded_vendor_id || '';
    awardForm.notes = '';
    showAward.value = true;
};

const doAward = async () => {
    if (!awardForm.vendor_id) {
        error.value = 'Pilih vendor pemenang terlebih dahulu.';
        return;
    }
    const ok = await runAction(
        '/award',
        { vendor_id: Number(awardForm.vendor_id), notes: awardForm.notes || null },
        'Pemenang RFQ berhasil ditetapkan.'
    );
    if (ok) showAward.value = false;
};

const invitedVendors = () => detail.value?.invitations ?? [];

const vendorName = (id) => vendors.value.find((v) => v.id === id)?.company_name ?? `Vendor #${id}`;

const methodLabel = (m) =>
    ({
        lowest_price: 'Harga Terendah',
        best_value: 'Best Value',
        lowest_price_and_quality: 'Harga Terendah & Kualitas',
        evaluation: 'Evaluasi',
    }[m] ?? m ?? '-');

const deleteRow = async () => {
    if (!editId.value) return;
    if (!confirm('Hapus RFQ ini?')) return;
    try {
        await api.delete(`/rfqs/${editId.value}`);
        showForm.value = false;
        flash('RFQ dihapus.');
        load();
    } catch (e) {
        error.value = msg(e);
    }
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-800">E-Sourcing / RFQ</h1>
                <p class="text-sm text-slate-500">Permintaan penawaran, klarifikasi, dan penetapan pemenang.</p>
            </div>
            <button class="btn-primary" @click="openCreate">+ RFQ Baru</button>
        </div>

        <div
            v-if="notice"
            class="rounded-lg bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700"
        >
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
                        placeholder="Nomor / judul RFQ…"
                        @keyup.enter="load"
                    />
                </div>
                <div>
                    <label class="label">Status</label>
                    <select v-model="filterStatus" class="input">
                        <option value="">Semua</option>
                        <option value="draft">Draft</option>
                        <option value="published">Terbit</option>
                        <option value="closed">Ditutup</option>
                        <option value="awarded">Ditetapkan</option>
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
                empty="Belum ada RFQ."
                @row-click="openDetail"
            >
                <template #cell-division="{ row }">{{ row.division?.name ?? '-' }}</template>
                <template #cell-close_at="{ row }">{{ tanggal(row.close_at) }}</template>
                <template #cell-budget_amount="{ row }">
                    <span class="font-medium">{{ rupiah(row.budget_amount) }}</span>
                </template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #actions="{ row }">
                    <button class="btn-secondary btn-sm" @click="openDetail(row)">Detail</button>
                </template>
            </DataTable>
        </div>

        <!-- Form RFQ -->
        <Modal
            :show="showForm"
            :title="editId ? 'Ubah RFQ' : 'RFQ Baru'"
            wide
            @close="showForm = false"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">Judul *</label>
                    <input v-model="form.title" class="input" placeholder="Judul RFQ" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Deskripsi</label>
                    <textarea v-model="form.description" class="input" rows="2"></textarea>
                </div>
                <div>
                    <label class="label">Divisi *</label>
                    <select v-model="form.division_id" class="input">
                        <option value="">— Pilih divisi —</option>
                        <option v-for="d in divisions" :key="d.id" :value="d.id">{{ d.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Kategori</label>
                    <select v-model="form.category_id" class="input">
                        <option value="">— Pilih kategori —</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Anggaran</label>
                    <input v-model.number="form.budget_amount" type="number" min="0" class="input" />
                </div>
                <div>
                    <label class="label">Metode Seleksi</label>
                    <select v-model="form.selection_method" class="input">
                        <option value="lowest_price">Harga Terendah</option>
                        <option value="best_value">Best Value</option>
                        <option value="lowest_price_and_quality">Harga Terendah &amp; Kualitas</option>
                        <option value="evaluation">Evaluasi</option>
                    </select>
                </div>
                <div>
                    <label class="label">Waktu Publikasi</label>
                    <input v-model="form.publish_at" type="datetime-local" class="input" />
                </div>
                <div>
                    <label class="label">Batas Penawaran</label>
                    <input v-model="form.close_at" type="datetime-local" class="input" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Catatan</label>
                    <textarea v-model="form.notes" class="input" rows="2"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <ItemEditor v-model="form.items" />
                </div>
            </div>
            <template #footer>
                <button
                    v-if="editId"
                    class="btn-danger mr-auto"
                    :disabled="saving"
                    @click="deleteRow"
                >
                    Hapus
                </button>
                <button class="btn-secondary" :disabled="saving" @click="showForm = false">Batal</button>
                <button class="btn-primary" :disabled="saving" @click="saveForm">
                    {{ saving ? 'Menyimpan…' : 'Simpan' }}
                </button>
            </template>
        </Modal>

        <!-- Detail RFQ -->
        <Modal :show="showDetail" title="Detail RFQ" wide @close="closeDetail">
            <div v-if="detailLoading" class="py-8 text-center text-slate-400">Memuat data…</div>
            <div v-else-if="detail" class="space-y-5">
                <!-- Info -->
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Informasi
                        </h4>
                        <StatusBadge :status="detail.status" />
                    </div>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2">
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Nomor</dt>
                            <dd class="font-medium text-slate-800">{{ detail.number }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Divisi</dt>
                            <dd class="font-medium text-slate-800">{{ detail.division?.name ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm sm:col-span-2">
                            <dt class="text-slate-500">Judul</dt>
                            <dd class="text-right font-medium text-slate-800">{{ detail.title }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Anggaran</dt>
                            <dd class="font-medium text-slate-800">{{ rupiah(detail.budget_amount) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Metode Seleksi</dt>
                            <dd class="font-medium text-slate-800">{{ methodLabel(detail.selection_method) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Publikasi</dt>
                            <dd class="font-medium text-slate-800">{{ tanggal(detail.publish_at) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Batas Penawaran</dt>
                            <dd class="font-medium text-slate-800">{{ tanggal(detail.close_at) }}</dd>
                        </div>
                        <div v-if="detail.awardedVendor" class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm sm:col-span-2">
                            <dt class="text-slate-500">Pemenang</dt>
                            <dd class="font-medium text-purple-700">
                                {{ detail.awardedVendor.company_name }} — {{ rupiah(detail.awarded_amount) }}
                            </dd>
                        </div>
                    </dl>
                    <p v-if="detail.description" class="mt-2 text-sm text-slate-600">
                        {{ detail.description }}
                    </p>
                </div>

                <!-- Item -->
                <div>
                    <h4 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Rincian Kebutuhan
                    </h4>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Spesifikasi</th>
                                    <th class="text-right">Qty</th>
                                    <th>Satuan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, i) in detail.items ?? []" :key="i">
                                    <td>{{ item.name }}</td>
                                    <td>{{ item.specification || '-' }}</td>
                                    <td class="text-right">{{ item.quantity }}</td>
                                    <td>{{ item.unit }}</td>
                                </tr>
                                <tr v-if="!(detail.items ?? []).length">
                                    <td colspan="4" class="py-4 text-center text-slate-400">
                                        Tidak ada item.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Vendor diundang -->
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Vendor Diundang ({{ invitedVendors().length }})
                        </h4>
                        <button class="btn-secondary btn-sm" @click="openInvite">+ Undang Vendor</button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Vendor</th>
                                    <th>Status</th>
                                    <th>Diundang</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="inv in invitedVendors()" :key="inv.id">
                                    <td>{{ inv.vendor?.company_name ?? vendorName(inv.vendor_id) }}</td>
                                    <td>
                                        <span class="badge" :class="inv.status === 'submitted' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'">
                                            {{ inv.status === 'submitted' ? 'Penawaran Masuk' : inv.status === 'no_bid' ? 'Tidak Menawar' : 'Diundang' }}
                                        </span>
                                    </td>
                                    <td>{{ tanggal(inv.invited_at) }}</td>
                                    <td class="text-right">
                                        <button class="text-xs font-medium text-red-500 hover:text-red-700" @click="doUninvite(inv.vendor_id)">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="!invitedVendors().length">
                                    <td colspan="4" class="py-4 text-center text-slate-400">
                                        Belum ada vendor yang diundang.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Penawaran / perbandingan -->
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Perbandingan Penawaran
                        </h4>
                        <button class="btn-secondary btn-sm" @click="loadComparison">Muat Ulang</button>
                    </div>
                    <div
                        v-if="comparisonLoading"
                        class="rounded-lg bg-slate-50 px-4 py-3 text-sm text-slate-500"
                    >
                        Memuat penawaran…
                    </div>
                    <div
                        v-else-if="comparisonError"
                        class="rounded-lg bg-amber-50 px-4 py-3 text-sm font-medium text-amber-700"
                    >
                        🔒 {{ comparisonError }}
                    </div>
                    <div v-else-if="comparison" class="space-y-2">
                        <div class="flex flex-wrap gap-4 text-sm text-slate-600">
                            <span>Penawaran terbuka: <strong>{{ comparison.count }}</strong></span>
                            <span v-if="comparison.lowest">
                                Terendah:
                                <strong class="text-emerald-700">
                                    {{ comparison.lowest.vendor?.company_name }} —
                                    {{ rupiah(comparison.lowest.total_amount) }}
                                </strong>
                            </span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="table-base">
                                <thead>
                                    <tr>
                                        <th>Vendor</th>
                                        <th class="text-right">Nilai Penawaran</th>
                                        <th>Status</th>
                                        <th>Dikirim</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="q in comparison.quotations ?? []" :key="q.id">
                                        <td class="font-medium">{{ q.vendor?.company_name ?? vendorName(q.vendor_id) }}</td>
                                        <td class="text-right font-semibold text-slate-800">
                                            {{ rupiah(q.total_amount) }}
                                        </td>
                                        <td><StatusBadge :status="q.status" /></td>
                                        <td>{{ tanggal(q.submitted_at) }}</td>
                                    </tr>
                                    <tr v-if="!(comparison.quotations ?? []).length">
                                        <td colspan="4" class="py-4 text-center text-slate-400">
                                            Belum ada penawaran masuk.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p v-if="(comparison.all_quotations ?? []).some((q) => q.is_locked)" class="text-xs text-slate-400">
                            Sebagian penawaran masih terkunci dan nilainya disembunyikan.
                        </p>
                    </div>
                </div>

                <!-- Klarifikasi -->
                <div>
                    <h4 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Klarifikasi &amp; Negosiasi
                    </h4>
                    <div class="space-y-2">
                        <div
                            v-for="c in clarifications"
                            :key="c.id"
                            class="rounded-lg border border-slate-200 bg-slate-50 p-3"
                        >
                            <p class="text-sm font-medium text-slate-800">
                                {{ c.question }}
                                <span class="ml-2 text-xs font-normal text-slate-400">
                                    {{ c.vendor?.company_name ?? 'Vendor' }} · {{ tanggal(c.asked_at ?? c.created_at) }}
                                </span>
                            </p>
                            <p v-if="c.answer" class="mt-1.5 rounded-md bg-white px-3 py-2 text-sm text-slate-600">
                                <strong class="text-slate-700">Jawaban:</strong> {{ c.answer }}
                            </p>
                            <div v-else class="mt-2 flex gap-2">
                                <input
                                    v-model="answerDrafts[c.id]"
                                    class="input"
                                    placeholder="Tulis jawaban…"
                                />
                                <button class="btn-primary btn-sm shrink-0" @click="answerClarification(c)">
                                    Jawab
                                </button>
                            </div>
                        </div>
                        <p v-if="!clarifications.length" class="text-sm text-slate-400">
                            Belum ada klarifikasi.
                        </p>
                    </div>
                    <div class="mt-3 flex gap-2">
                        <input
                            v-model="question"
                            class="input"
                            placeholder="Ajukan pertanyaan klarifikasi…"
                            @keyup.enter="askClarification"
                        />
                        <button class="btn-secondary shrink-0" @click="askClarification">Kirim</button>
                    </div>
                </div>
            </div>

            <template #footer>
                <button class="btn-secondary" @click="closeDetail">Tutup</button>
                <button
                    v-if="detail && ['published', 'closed', 'awarded'].includes(detail.status)"
                    class="btn-danger"
                    @click="doCancel"
                >
                    Batalkan
                </button>
                <button
                    v-if="detail && detail.status === 'published'"
                    class="btn-secondary"
                    @click="doClose"
                >
                    Tutup RFQ
                </button>
                <button
                    v-if="detail && detail.status === 'draft'"
                    class="btn-secondary"
                    @click="openPublish"
                >
                    Publikasi
                </button>
                <button
                    v-if="detail && ['published', 'closed', 'awarded'].includes(detail.status)"
                    class="btn-success"
                    @click="openAward"
                >
                    Tetapkan Pemenang
                </button>
            </template>
        </Modal>

        <!-- Modal publikasi -->
        <Modal :show="showPublish" title="Publikasi RFQ" @close="showPublish = false">
            <div class="space-y-3">
                <div>
                    <label class="label">Waktu Publikasi</label>
                    <input v-model="publishForm.publish_at" type="datetime-local" class="input" />
                </div>
                <div>
                    <label class="label">Batas Penawaran *</label>
                    <input v-model="publishForm.close_at" type="datetime-local" class="input" />
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showPublish = false">Batal</button>
                <button class="btn-primary" @click="doPublish">Publikasikan</button>
            </template>
        </Modal>

        <!-- Modal undang vendor -->
        <Modal :show="showInvite" title="Undang Vendor" @close="showInvite = false">
            <div class="max-h-72 space-y-1.5 overflow-y-auto">
                <label
                    v-for="v in vendors"
                    :key="v.id"
                    class="flex cursor-pointer items-center gap-2 rounded-md border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50"
                >
                    <input v-model="inviteIds" type="checkbox" :value="v.id" class="h-4 w-4" />
                    <span class="font-medium text-slate-700">{{ v.company_name }}</span>
                    <span class="ml-auto text-xs text-slate-400">{{ v.classification ?? '' }}</span>
                </label>
                <p v-if="!vendors.length" class="py-4 text-center text-sm text-slate-400">
                    Tidak ada vendor tersedia.
                </p>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showInvite = false">Batal</button>
                <button class="btn-primary" :disabled="!inviteIds.length" @click="doInvite">
                    Undang ({{ inviteIds.length }})
                </button>
            </template>
        </Modal>

        <!-- Modal pemenang -->
        <Modal :show="showAward" title="Tetapkan Pemenang" @close="showAward = false">
            <div class="space-y-3">
                <div>
                    <label class="label">Vendor Pemenang *</label>
                    <select v-model="awardForm.vendor_id" class="input">
                        <option value="">— Pilih vendor —</option>
                        <option
                            v-for="inv in invitedVendors()"
                            :key="inv.vendor_id"
                            :value="inv.vendor_id"
                        >
                            {{ inv.vendor?.company_name ?? vendorName(inv.vendor_id) }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label">Catatan</label>
                    <textarea v-model="awardForm.notes" class="input" rows="3" placeholder="Dasar penetapan pemenang…"></textarea>
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showAward = false">Batal</button>
                <button class="btn-success" @click="doAward">Tetapkan</button>
            </template>
        </Modal>
    </div>
</template>

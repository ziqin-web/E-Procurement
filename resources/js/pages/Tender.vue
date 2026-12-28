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
    { key: 'title', label: 'Paket Tender' },
    { key: 'division', label: 'Divisi', class: 'hidden md:table-cell' },
    { key: 'estimated_budget', label: 'Anggaran', class: 'text-right' },
    { key: 'bid_close_at', label: 'Batas Penawaran' },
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
        const res = await api.get('/tenders', {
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

const toLocal = (v) => (v ? String(v).slice(0, 16).replace(' ', 'T') : '');

const emptyForm = () => ({
    title: '',
    description: '',
    division_id: '',
    category_id: '',
    tender_type: 'open',
    estimated_budget: 0,
    location: '',
    publish_at: '',
    registration_close_at: '',
    aanwijzing_at: '',
    bid_close_at: '',
    bid_open_at: '',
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
        tender_type: row.tender_type ?? 'open',
        estimated_budget: Number(row.estimated_budget || 0),
        location: row.location ?? '',
        publish_at: toLocal(row.publish_at),
        registration_close_at: toLocal(row.registration_close_at),
        aanwijzing_at: toLocal(row.aanwijzing_at),
        bid_close_at: toLocal(row.bid_close_at),
        bid_open_at: toLocal(row.bid_open_at),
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
            division_id: form.division_id || null,
            category_id: form.category_id || null,
            publish_at: form.publish_at || null,
            registration_close_at: form.registration_close_at || null,
            aanwijzing_at: form.aanwijzing_at || null,
            bid_close_at: form.bid_close_at || null,
            bid_open_at: form.bid_open_at || null,
            items: (form.items ?? []).map((i) => ({
                name: i.name,
                specification: i.specification,
                quantity: i.quantity,
                unit: i.unit,
                target_price: i.unit_price ?? i.target_price ?? 0,
            })),
        };
        if (editId.value) {
            await api.put(`/tenders/${editId.value}`, payload);
        } else {
            await api.post('/tenders', payload);
        }
        showForm.value = false;
        flash(editId.value ? 'Tender berhasil diperbarui.' : 'Tender berhasil dibuat.');
        load();
    } catch (e) {
        error.value = msg(e);
    } finally {
        saving.value = false;
    }
};

const deleteRow = async () => {
    if (!editId.value) return;
    if (!confirm('Hapus tender ini?')) return;
    try {
        await api.delete(`/tenders/${editId.value}`);
        showForm.value = false;
        flash('Tender dihapus.');
        load();
    } catch (e) {
        error.value = msg(e);
    }
};

const showDetail = ref(false);
const detail = ref(null);
const detailLoading = ref(false);
const tab = ref('info');

const participants = ref([]);
const submissions = ref([]);
const bidsOpen = ref(false);
const participantsLoading = ref(false);

const events = ref([]);
const eventLoading = ref(false);

const showDetailError = ref('');

const openDetail = async (row) => {
    showDetail.value = true;
    detail.value = row;
    tab.value = 'info';
    showDetailError.value = '';
    detailLoading.value = true;
    try {
        const res = await api.get(`/tenders/${row.id}`);
        detail.value = res.data;
    } catch (e) {
        showDetailError.value = msg(e);
    } finally {
        detailLoading.value = false;
    }
    loadParticipants();
    loadEvents();
};

const closeDetail = () => {
    showDetail.value = false;
    detail.value = null;
    load();
};

const loadParticipants = async () => {
    if (!detail.value) return;
    participantsLoading.value = true;
    try {
        const res = await api.get(`/tenders/${detail.value.id}/participants`);
        participants.value = res.data.participants ?? [];
        submissions.value = res.data.submissions ?? [];
        bidsOpen.value = !!res.data.bids_open;
    } catch (e) {
        showDetailError.value = msg(e);
    } finally {
        participantsLoading.value = false;
    }
};

const loadEvents = async () => {
    if (!detail.value) return;
    eventLoading.value = true;
    try {
        const res = await api.get(`/tenders/${detail.value.id}/events`);
        events.value = listOf(res.data);
    } catch (e) {
        showDetailError.value = msg(e);
    } finally {
        eventLoading.value = false;
    }
};

const submissionOf = (vendorId) => submissions.value.find((s) => s.vendor_id === vendorId);

const showPublish = ref(false);
const publishForm = reactive({
    publish_at: '',
    registration_close_at: '',
    aanwijzing_at: '',
    bid_close_at: '',
    bid_open_at: '',
});

const openPublish = () => {
    publishForm.publish_at = toLocal(detail.value?.publish_at);
    publishForm.registration_close_at = toLocal(detail.value?.registration_close_at);
    publishForm.aanwijzing_at = toLocal(detail.value?.aanwijzing_at);
    publishForm.bid_close_at = toLocal(detail.value?.bid_close_at);
    publishForm.bid_open_at = toLocal(detail.value?.bid_open_at);
    showPublish.value = true;
};

const doPublish = async () => {
    try {
        const res = await api.post(`/tenders/${detail.value.id}/publish`, {
            publish_at: publishForm.publish_at || null,
            registration_close_at: publishForm.registration_close_at || null,
            aanwijzing_at: publishForm.aanwijzing_at || null,
            bid_close_at: publishForm.bid_close_at,
            bid_open_at: publishForm.bid_open_at || null,
        });
        detail.value = res.data;
        showPublish.value = false;
        flash('Tender berhasil dipublikasikan.');
        load();
    } catch (e) {
        showDetailError.value = msg(e);
    }
};

const doCancel = async () => {
    if (!confirm('Batalkan tender ini?')) return;
    try {
        const res = await api.post(`/tenders/${detail.value.id}/cancel`);
        detail.value = res.data;
        flash('Tender dibatalkan.');
        load();
    } catch (e) {
        showDetailError.value = msg(e);
    }
};

const openBidsError = ref('');
const openingBids = ref(false);

const doOpenBids = async () => {
    if (!confirm('Buka (unlock) seluruh penawaran tender sekarang?')) return;
    openingBids.value = true;
    openBidsError.value = '';
    try {
        const res = await api.post(`/tenders/${detail.value.id}/open-bids`);
        detail.value = res.data;
        flash('Penawaran berhasil dibuka.');
        loadParticipants();
    } catch (e) {
        openBidsError.value =
            e.response?.status === 423
                ? 'Penawaran masih terkunci sampai batas waktu.'
                : msg(e);
    } finally {
        openingBids.value = false;
    }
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
        await api.post(`/tenders/${detail.value.id}/invite`, { vendor_ids: inviteIds.value });
        showInvite.value = false;
        flash('Vendor berhasil diundang.');
        loadParticipants();
    } catch (e) {
        showDetailError.value = msg(e);
    }
};

const showAward = ref(false);
const awardForm = reactive({ vendor_id: '', bid_amount: 0, notes: '' });

const openAward = () => {
    awardForm.vendor_id = detail.value?.awarded_vendor_id || '';
    awardForm.bid_amount = 0;
    awardForm.notes = '';
    showAward.value = true;
};

const doAward = async () => {
    if (!awardForm.vendor_id) {
        showDetailError.value = 'Pilih vendor pemenang terlebih dahulu.';
        return;
    }
    try {
        const res = await api.post(`/tenders/${detail.value.id}/award`, {
            vendor_id: Number(awardForm.vendor_id),
            bid_amount: Number(awardForm.bid_amount) || null,
            notes: awardForm.notes || null,
        });
        detail.value = res.data;
        showAward.value = false;
        flash('Pemenang tender berhasil ditetapkan.');
        load();
        loadParticipants();
    } catch (e) {
        showDetailError.value = msg(e);
    }
};

const eventForm = reactive({ event_type: 'other', held_at: '', notes: '' });

const addEvent = async () => {
    try {
        const fd = new FormData();
        fd.append('event_type', eventForm.event_type);
        if (eventForm.held_at) fd.append('held_at', eventForm.held_at);
        if (eventForm.notes) fd.append('notes', eventForm.notes);
        if (eventFile.value) fd.append('minutes', eventFile.value);
        await api.post(`/tenders/${detail.value.id}/events`, fd);
        eventForm.event_type = 'other';
        eventForm.held_at = '';
        eventForm.notes = '';
        eventFile.value = null;
        flash('Acara tender ditambahkan.');
        loadEvents();
    } catch (e) {
        showDetailError.value = msg(e);
    }
};

const eventFile = ref(null);

const docForm = reactive({ title: '', doc_type: 'other' });
const docFile = ref(null);

const uploadDoc = async () => {
    if (!docFile.value || !docForm.title.trim()) {
        showDetailError.value = 'Judul dan berkas wajib diisi.';
        return;
    }
    try {
        const fd = new FormData();
        fd.append('file', docFile.value);
        fd.append('title', docForm.title);
        fd.append('doc_type', docForm.doc_type);
        await api.post(`/tenders/${detail.value.id}/documents`, fd);
        docForm.title = '';
        docForm.doc_type = 'other';
        docFile.value = null;
        flash('Dokumen berhasil diunggah.');
        const res = await api.get(`/tenders/${detail.value.id}`);
        detail.value = res.data;
    } catch (e) {
        showDetailError.value = msg(e);
    }
};

const vendorName = (id) => vendors.value.find((v) => v.id === id)?.company_name ?? `Vendor #${id}`;

const eventLabel = (t) =>
    ({
        publication: 'Publikasi',
        registration: 'Pendaftaran',
        aanwijzing: 'Aanwijzing',
        clarification: 'Klarifikasi',
        opening: 'Pembukaan',
        award: 'Pengumuman Pemenang',
        other: 'Lainnya',
    }[t] ?? t ?? '-');

const docTypeLabel = (t) =>
    ({ rks: 'RKS', hps: 'HPS', contract: 'Kontrak', other: 'Lainnya' }[t] ?? t ?? '-');
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-800">E-Tendering</h1>
                <p class="text-sm text-slate-500">
                    Pengelolaan tender, peserta, penawaran tersegel, dan berita acara.
                </p>
            </div>
            <button class="btn-primary" @click="openCreate">+ Tender Baru</button>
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
                        placeholder="Nomor / judul tender…"
                        @keyup.enter="load"
                    />
                </div>
                <div>
                    <label class="label">Status</label>
                    <select v-model="filterStatus" class="input">
                        <option value="">Semua</option>
                        <option value="draft">Draft</option>
                        <option value="published">Terbit</option>
                        <option value="opening">Pembukaan</option>
                        <option value="evaluation">Evaluasi</option>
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
                empty="Belum ada tender."
                @row-click="openDetail"
            >
                <template #cell-division="{ row }">{{ row.division?.name ?? '-' }}</template>
                <template #cell-estimated_budget="{ row }">
                    <span class="font-medium">{{ rupiah(row.estimated_budget) }}</span>
                </template>
                <template #cell-bid_close_at="{ row }">{{ tanggal(row.bid_close_at) }}</template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #actions="{ row }">
                    <button class="btn-secondary btn-sm" @click="openDetail(row)">Detail</button>
                </template>
            </DataTable>
        </div>

        <!-- Form tender -->
        <Modal
            :show="showForm"
            :title="editId ? 'Ubah Tender' : 'Tender Baru'"
            wide
            @close="showForm = false"
        >
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">Judul Paket *</label>
                    <input v-model="form.title" class="input" placeholder="Nama paket tender" />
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
                    <label class="label">Jenis Tender</label>
                    <select v-model="form.tender_type" class="input">
                        <option value="open">Terbuka (Open)</option>
                        <option value="limited">Terbatas (Limited)</option>
                    </select>
                </div>
                <div>
                    <label class="label">Anggaran</label>
                    <input v-model.number="form.estimated_budget" type="number" min="0" class="input" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Lokasi Pekerjaan</label>
                    <input v-model="form.location" class="input" placeholder="Lokasi…" />
                </div>

                <div>
                    <label class="label">Waktu Publikasi</label>
                    <input v-model="form.publish_at" type="datetime-local" class="input" />
                </div>
                <div>
                    <label class="label">Tutup Pendaftaran</label>
                    <input v-model="form.registration_close_at" type="datetime-local" class="input" />
                </div>
                <div>
                    <label class="label">Aanwijzing</label>
                    <input v-model="form.aanwijzing_at" type="datetime-local" class="input" />
                </div>
                <div>
                    <label class="label">Tutup Penawaran *</label>
                    <input v-model="form.bid_close_at" type="datetime-local" class="input" />
                </div>
                <div>
                    <label class="label">Buka Penawaran</label>
                    <input v-model="form.bid_open_at" type="datetime-local" class="input" />
                </div>
                <div>
                    <label class="label">Catatan</label>
                    <input v-model="form.notes" class="input" />
                </div>
                <div class="sm:col-span-2">
                    <ItemEditor
                        v-model="form.items"
                        price-label="Harga Target"
                        total-label="Total Estimasi"
                    />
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

        <!-- Detail tender -->
        <Modal :show="showDetail" title="Detail Tender" wide @close="closeDetail">
            <div
                v-if="showDetailError"
                class="mb-3 rounded-lg bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700"
            >
                {{ showDetailError }}
            </div>
            <div v-if="detailLoading" class="py-8 text-center text-slate-400">Memuat data…</div>
            <div v-else-if="detail">
                <!-- Tab -->
                <div class="mb-4 flex flex-wrap gap-1 border-b border-slate-200">
                    <button
                        v-for="t in [
                            { key: 'info', label: 'Informasi' },
                            { key: 'participants', label: 'Peserta & Penawaran' },
                            { key: 'events', label: 'Berita Acara' },
                            { key: 'documents', label: 'Dokumen' },
                        ]"
                        :key="t.key"
                        class="-mb-px border-b-2 px-3 py-2 text-sm font-medium"
                        :class="
                            tab === t.key
                                ? 'border-blue-600 text-blue-600'
                                : 'border-transparent text-slate-500 hover:text-slate-700'
                        "
                        @click="tab = t.key"
                    >
                        {{ t.label }}
                    </button>
                </div>

                <!-- Tab: Informasi -->
                <div v-if="tab === 'info'" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Informasi Tender
                        </h4>
                        <StatusBadge :status="detail.status" />
                    </div>
                    <dl class="grid grid-cols-1 gap-x-6 sm:grid-cols-2">
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Nomor</dt>
                            <dd class="font-medium text-slate-800">{{ detail.number }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Divisi</dt>
                            <dd class="font-medium text-slate-800">{{ detail.division?.name ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Jenis</dt>
                            <dd class="font-medium text-slate-800">
                                {{ detail.tender_type === 'limited' ? 'Terbatas' : 'Terbuka' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Anggaran</dt>
                            <dd class="font-medium text-slate-800">{{ rupiah(detail.estimated_budget) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Tutup Pendaftaran</dt>
                            <dd class="font-medium text-slate-800">{{ tanggal(detail.registration_close_at) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Aanwijzing</dt>
                            <dd class="font-medium text-slate-800">{{ tanggal(detail.aanwijzing_at) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Tutup Penawaran</dt>
                            <dd class="font-medium text-slate-800">{{ tanggal(detail.bid_close_at) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm">
                            <dt class="text-slate-500">Buka Penawaran</dt>
                            <dd class="font-medium text-slate-800">{{ tanggal(detail.bid_open_at) }}</dd>
                        </div>
                        <div
                            v-if="detail.awardedVendor"
                            class="flex justify-between gap-3 border-b border-slate-100 py-1.5 text-sm sm:col-span-2"
                        >
                            <dt class="text-slate-500">Pemenang</dt>
                            <dd class="font-medium text-purple-700">
                                {{ detail.awardedVendor.company_name }} —
                                {{ rupiah(detail.awarded_amount) }}
                            </dd>
                        </div>
                    </dl>
                    <p v-if="detail.description" class="text-sm text-slate-600">{{ detail.description }}</p>

                    <div>
                        <h4 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Rincian Kebutuhan
                        </h4>
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Spesifikasi</th>
                                    <th class="text-right">Qty</th>
                                    <th>Satuan</th>
                                    <th class="text-right">Harga Target</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, i) in detail.items ?? []" :key="i">
                                    <td>{{ item.name }}</td>
                                    <td>{{ item.specification || '-' }}</td>
                                    <td class="text-right">{{ item.quantity }}</td>
                                    <td>{{ item.unit }}</td>
                                    <td class="text-right">{{ rupiah(item.target_price) }}</td>
                                </tr>
                                <tr v-if="!(detail.items ?? []).length">
                                    <td colspan="5" class="py-4 text-center text-slate-400">Tidak ada item.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab: Peserta & Penawaran -->
                <div v-else-if="tab === 'participants'" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Peserta &amp; Penawaran
                        </h4>
                        <div class="flex gap-2">
                            <button class="btn-secondary btn-sm" @click="openInvite">+ Undang Vendor</button>
                            <button
                                v-if="!bidsOpen"
                                class="btn-primary btn-sm"
                                :disabled="openingBids"
                                @click="doOpenBids"
                            >
                                {{ openingBids ? 'Membuka…' : 'Buka Penawaran' }}
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="openBidsError"
                        class="rounded-lg bg-amber-50 px-4 py-2.5 text-sm font-medium text-amber-700"
                    >
                        🔒 {{ openBidsError }}
                    </div>
                    <div
                        v-else-if="bidsOpen"
                        class="rounded-lg bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700"
                    >
                        ✅ Penawaran sudah dibuka — nilai penawaran terlihat.
                    </div>
                    <div
                        v-else
                        class="rounded-lg bg-amber-50 px-4 py-2.5 text-sm font-medium text-amber-700"
                    >
                        🔒 Penawaran masih terkunci sampai batas waktu — nilai tersembunyi.
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Vendor</th>
                                    <th>Status Peserta</th>
                                    <th>Terdaftar</th>
                                    <th class="text-right">Nilai Penawaran</th>
                                    <th>Status Penawaran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="participantsLoading">
                                    <td colspan="5" class="py-6 text-center text-slate-400">Memuat peserta…</td>
                                </tr>
                                <template v-else>
                                    <tr v-for="p in participants" :key="p.id">
                                        <td class="font-medium">
                                            {{ p.vendor?.company_name ?? vendorName(p.vendor_id) }}
                                        </td>
                                        <td>
                                            <span
                                                class="badge"
                                                :class="
                                                    p.status === 'approved'
                                                        ? 'bg-emerald-100 text-emerald-700'
                                                        : p.status === 'disqualified'
                                                          ? 'bg-red-100 text-red-700'
                                                          : 'bg-slate-100 text-slate-600'
                                                "
                                            >
                                                {{
                                                    p.status === 'approved'
                                                        ? 'Disetujui'
                                                        : p.status === 'disqualified'
                                                          ? 'Diskualifikasi'
                                                          : 'Terdaftar'
                                                }}
                                            </span>
                                        </td>
                                        <td>{{ tanggal(p.registered_at) }}</td>
                                        <td class="text-right font-semibold">
                                            <template v-if="submissionOf(p.vendor_id)">
                                                <span v-if="submissionOf(p.vendor_id).sealed || !bidsOpen">
                                                    🔒 Tersegel
                                                </span>
                                                <span v-else>{{ rupiah(submissionOf(p.vendor_id).bid_amount) }}</span>
                                            </template>
                                            <span v-else class="font-normal text-slate-400">Belum menawar</span>
                                        </td>
                                        <td>
                                            <span
                                                v-if="submissionOf(p.vendor_id)"
                                                class="badge"
                                                :class="
                                                    submissionOf(p.vendor_id).sealed
                                                        ? 'bg-amber-100 text-amber-700'
                                                        : 'bg-emerald-100 text-emerald-700'
                                                "
                                            >
                                                {{
                                                    submissionOf(p.vendor_id).sealed ? 'Terkunci' : 'Terbuka'
                                                }}
                                            </span>
                                            <span v-else class="text-slate-400">—</span>
                                        </td>
                                    </tr>
                                    <tr v-if="!participants.length">
                                        <td colspan="5" class="py-6 text-center text-slate-400">
                                            Belum ada peserta.
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab: Berita Acara -->
                <div v-else-if="tab === 'events'" class="space-y-4">
                    <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Berita Acara / Acara Tender
                    </h4>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <div>
                                <label class="label">Jenis Acara</label>
                                <select v-model="eventForm.event_type" class="input">
                                    <option value="publication">Publikasi</option>
                                    <option value="registration">Pendaftaran</option>
                                    <option value="aanwijzing">Aanwijzing</option>
                                    <option value="clarification">Klarifikasi</option>
                                    <option value="opening">Pembukaan</option>
                                    <option value="award">Pengumuman Pemenang</option>
                                    <option value="other">Lainnya</option>
                                </select>
                            </div>
                            <div>
                                <label class="label">Waktu Acara</label>
                                <input v-model="eventForm.held_at" type="datetime-local" class="input" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label">Catatan</label>
                                <textarea v-model="eventForm.notes" class="input" rows="2"></textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label">Berita Acara (PDF, opsional)</label>
                                <input
                                    type="file"
                                    class="input"
                                    accept=".pdf,.doc,.docx,.jpg,.png"
                                    @change="eventFile = $event.target.files[0]"
                                />
                            </div>
                        </div>
                        <div class="mt-2 text-right">
                            <button class="btn-primary btn-sm" @click="addEvent">+ Tambah Acara</button>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="ev in events"
                            :key="ev.id"
                            class="rounded-lg border border-slate-200 px-3 py-2.5 text-sm"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-medium text-slate-800">
                                    {{ eventLabel(ev.event_type) }}
                                </span>
                                <span class="text-xs text-slate-400">{{ tanggal(ev.held_at) }}</span>
                            </div>
                            <p v-if="ev.notes" class="mt-1 text-slate-600">{{ ev.notes }}</p>
                            <p v-if="ev.conductor" class="mt-1 text-xs text-slate-400">
                                Pelaksana: {{ ev.conductor.name }}
                            </p>
                        </div>
                        <p v-if="!eventLoading && !events.length" class="text-sm text-slate-400">
                            Belum ada acara tercatat.
                        </p>
                        <p v-if="eventLoading" class="text-sm text-slate-400">Memuat acara…</p>
                    </div>
                </div>

                <!-- Tab: Dokumen -->
                <div v-else-if="tab === 'documents'" class="space-y-4">
                    <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Dokumen Tender
                    </h4>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <div>
                                <label class="label">Judul Dokumen *</label>
                                <input v-model="docForm.title" class="input" placeholder="Contoh: RKS Pekerjaan" />
                            </div>
                            <div>
                                <label class="label">Jenis</label>
                                <select v-model="docForm.doc_type" class="input">
                                    <option value="rks">RKS</option>
                                    <option value="hps">HPS</option>
                                    <option value="contract">Kontrak</option>
                                    <option value="other">Lainnya</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label">Berkas *</label>
                                <input
                                    type="file"
                                    class="input"
                                    @change="docFile = $event.target.files[0]"
                                />
                            </div>
                        </div>
                        <div class="mt-2 text-right">
                            <button class="btn-primary btn-sm" @click="uploadDoc">Unggah Dokumen</button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Judul</th>
                                    <th>Jenis</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="doc in detail.documents ?? []" :key="doc.id">
                                    <td class="font-medium">{{ doc.title }}</td>
                                    <td>{{ docTypeLabel(doc.doc_type) }}</td>
                                    <td>
                                        <span class="badge bg-slate-100 text-slate-600">
                                            {{ doc.is_published ? 'Dipublikasikan' : 'Internal' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!(detail.documents ?? []).length">
                                    <td colspan="3" class="py-4 text-center text-slate-400">
                                        Belum ada dokumen.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <template #footer>
                <button class="btn-secondary" @click="closeDetail">Tutup</button>
                <button
                    v-if="detail && detail.status !== 'cancelled' && detail.status !== 'awarded'"
                    class="btn-danger"
                    @click="doCancel"
                >
                    Batalkan
                </button>
                <button
                    v-if="detail && detail.status === 'draft'"
                    class="btn-secondary"
                    @click="openPublish"
                >
                    Publikasi
                </button>
                <button
                    v-if="detail && ['opening', 'evaluation', 'awarded'].includes(detail.status)"
                    class="btn-success"
                    @click="openAward"
                >
                    Tetapkan Pemenang
                </button>
            </template>
        </Modal>

        <!-- Modal publikasi -->
        <Modal :show="showPublish" title="Publikasi Tender" wide @close="showPublish = false">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Waktu Publikasi</label>
                    <input v-model="publishForm.publish_at" type="datetime-local" class="input" />
                </div>
                <div>
                    <label class="label">Tutup Pendaftaran</label>
                    <input v-model="publishForm.registration_close_at" type="datetime-local" class="input" />
                </div>
                <div>
                    <label class="label">Aanwijzing</label>
                    <input v-model="publishForm.aanwijzing_at" type="datetime-local" class="input" />
                </div>
                <div>
                    <label class="label">Tutup Penawaran *</label>
                    <input v-model="publishForm.bid_close_at" type="datetime-local" class="input" />
                </div>
                <div>
                    <label class="label">Buka Penawaran</label>
                    <input v-model="publishForm.bid_open_at" type="datetime-local" class="input" />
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
        <Modal :show="showAward" title="Tetapkan Pemenang Tender" @close="showAward = false">
            <div class="space-y-3">
                <div>
                    <label class="label">Vendor Pemenang *</label>
                    <select v-model="awardForm.vendor_id" class="input">
                        <option value="">— Pilih vendor —</option>
                        <option v-for="p in participants" :key="p.vendor_id" :value="p.vendor_id">
                            {{ p.vendor?.company_name ?? vendorName(p.vendor_id) }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label">Nilai Penawaran (Rp)</label>
                    <input v-model.number="awardForm.bid_amount" type="number" min="0" class="input" />
                </div>
                <div>
                    <label class="label">Catatan</label>
                    <textarea v-model="awardForm.notes" class="input" rows="3"></textarea>
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showAward = false">Batal</button>
                <button class="btn-success" @click="doAward">Tetapkan</button>
            </template>
        </Modal>
    </div>
</template>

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

const columns = [
    { key: 'number', label: 'Nomor' },
    { key: 'title', label: 'Judul Evaluasi' },
    { key: 'subject', label: 'Sumber', class: 'hidden md:table-cell' },
    { key: 'status', label: 'Status' },
    { key: 'completed_at', label: 'Selesai', class: 'hidden md:table-cell' },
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
        const res = await api.get('/evaluations', { params: { q: search.value, per_page: 50 } });
        rows.value = listOf(res.data);
    } catch (e) {
        error.value = msg(e);
    } finally {
        loading.value = false;
    }
};

const tenders = ref([]);
const rfqs = ref([]);
const vendors = ref([]);

const loadMasters = async () => {
    try {
        const [t, r, v] = await Promise.all([
            api.get('/tenders', { params: { per_page: 100 } }),
            api.get('/rfqs', { params: { per_page: 100 } }),
            api.get('/vendors', { params: { per_page: 100 } }),
        ]);
        tenders.value = listOf(t.data);
        rfqs.value = listOf(r.data);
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
    subject_type: 'TENDER',
    subject_id: '',
    admin_weight: 20,
    technical_weight: 40,
    price_weight: 40,
});

const showForm = ref(false);
const saving = ref(false);
const editId = ref(null);
const form = reactive(emptyForm());

const subjectOptions = () => (form.subject_type === 'TENDER' ? tenders.value : rfqs.value);

const openCreate = () => {
    Object.assign(form, emptyForm());
    editId.value = null;
    showForm.value = true;
};

const openEdit = (row) => {
    Object.assign(form, {
        title: row.title ?? '',
        subject_type: row.subject_type ?? 'TENDER',
        subject_id: row.subject_id ?? '',
        admin_weight: Number(row.admin_weight ?? 20),
        technical_weight: Number(row.technical_weight ?? 40),
        price_weight: Number(row.price_weight ?? 40),
    });
    editId.value = row.id;
    showForm.value = true;
};

const saveForm = async () => {
    saving.value = true;
    error.value = '';
    try {
        const payload = { ...form, subject_id: Number(form.subject_id) };
        if (editId.value) {
            await api.put(`/evaluations/${editId.value}`, payload);
        } else {
            await api.post('/evaluations', payload);
        }
        showForm.value = false;
        flash(editId.value ? 'Evaluasi diperbarui.' : 'Evaluasi dibuat.');
        load();
    } catch (e) {
        error.value = msg(e);
    } finally {
        saving.value = false;
    }
};

const deleteRow = async () => {
    if (!editId.value) return;
    if (!confirm('Hapus evaluasi ini?')) return;
    try {
        await api.delete(`/evaluations/${editId.value}`);
        showForm.value = false;
        flash('Evaluasi dihapus.');
        load();
    } catch (e) {
        error.value = msg(e);
    }
};

const showDetail = ref(false);
const detail = ref(null);
const detailLoading = ref(false);
const detailError = ref('');

const participants = ref([]);

// kriteria (draft lokal)
const criteriaDraft = ref([]);

// skor: key = `${vendorId}:${criterionId}`
const scoreInputs = reactive({});

const openDetail = async (row) => {
    showDetail.value = true;
    detail.value = row;
    detailError.value = '';
    await refreshDetail();
    loadParticipants();
};

const refreshDetail = async () => {
    if (!detail.value) return;
    detailLoading.value = true;
    try {
        const res = await api.get(`/evaluations/${detail.value.id}`);
        detail.value = res.data;
        criteriaDraft.value = (detail.value.criteria ?? []).map((c) => ({
            id: c.id,
            name: c.name,
            group: c.group,
            weight: Number(c.weight),
            max_score: Number(c.max_score ?? 100),
        }));
        Object.keys(scoreInputs).forEach((k) => delete scoreInputs[k]);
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

const loadParticipants = async () => {
    if (!detail.value) return;
    try {
        const res = await api.get(`/evaluations/${detail.value.id}/participants`);
        participants.value = listOf(res.data.participants);
    } catch (e) {
        detailError.value = msg(e);
    }
};

const participantVendorId = (p) => p.vendor_id;
const participantName = (p) =>
    p.vendor?.company_name ?? vendors.value.find((v) => v.id === p.vendor_id)?.company_name ?? `Vendor #${p.vendor_id}`;

const addCriterion = () => {
    criteriaDraft.value.push({ id: null, name: '', group: 'technical', weight: 10, max_score: 100 });
};

const removeCriterion = (index) => {
    criteriaDraft.value.splice(index, 1);
};

const saveCriteria = async () => {
    const criteria = criteriaDraft.value
        .filter((c) => c.name.trim())
        .map((c) => ({
            name: c.name,
            group: c.group,
            weight: Number(c.weight),
            max_score: Number(c.max_score || 100),
        }));
    if (!criteria.length) {
        detailError.value = 'Tambahkan minimal satu kriteria.';
        return;
    }
    try {
        await api.post(`/evaluations/${detail.value.id}/criteria`, { criteria });
        flash('Kriteria evaluasi tersimpan.');
        await refreshDetail();
        loadParticipants();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const scoreKey = (vendorId, criterionId) => `${vendorId}:${criterionId}`;

const vendorScores = (vendorId) =>
    (detail.value?.criteria ?? []).map((c) => ({
        criterion_id: c.id,
        score: Number(scoreInputs[scoreKey(vendorId, c.id)] ?? 0),
        notes: null,
    }));

const vendorTotal = (vendorId) =>
    (detail.value?.criteria ?? []).reduce(
        (sum, c) => sum + Number(scoreInputs[scoreKey(vendorId, c.id)] ?? 0),
        0
    );

const saveVendorScores = async (vendorId) => {
    const scores = vendorScores(vendorId);
    if (!scores.length) {
        detailError.value = 'Belum ada kriteria untuk dinilai.';
        return;
    }
    try {
        await api.post(`/evaluations/${detail.value.id}/scores`, {
            vendor_id: vendorId,
            scores,
        });
        flash(`Skor ${participantName({ vendor_id: vendorId })} tersimpan.`);
        await refreshDetail();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const recalculate = async () => {
    try {
        const res = await api.post(`/evaluations/${detail.value.id}/recalculate`);
        detail.value = { ...detail.value, ...res.data };
        flash('Peringkat dihitung ulang.');
    } catch (e) {
        detailError.value = msg(e);
    }
};

const showRecommend = ref(false);
const recommendForm = reactive({ vendor_id: '', notes: '' });

const openRecommend = () => {
    recommendForm.vendor_id = detail.value?.recommended_vendor_id || '';
    recommendForm.notes = detail.value?.recommendation_notes || '';
    showRecommend.value = true;
};

const doRecommend = async () => {
    if (!recommendForm.vendor_id) {
        detailError.value = 'Pilih vendor rekomendasi pemenang.';
        return;
    }
    try {
        const res = await api.post(`/evaluations/${detail.value.id}/recommend`, {
            vendor_id: Number(recommendForm.vendor_id),
            notes: recommendForm.notes || null,
        });
        detail.value = res.data;
        showRecommend.value = false;
        flash('Rekomendasi pemenang tersimpan.');
        load();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const doApprove = async () => {
    if (!confirm('Setujui hasil evaluasi dan tetapkan pemenang pada dokumen sumber?')) return;
    try {
        const res = await api.post(`/evaluations/${detail.value.id}/approve`);
        detail.value = res.data;
        flash('Hasil evaluasi disetujui — pemenang ditetapkan.');
        load();
    } catch (e) {
        detailError.value = msg(e);
    }
};

const groupLabel = (g) =>
    ({ admin: 'Admin', technical: 'Teknis', price: 'Harga' }[g] ?? g ?? '-');

const sortedRankings = () =>
    [...(detail.value?.rankings ?? [])].sort(
        (a, b) => (a.rank ?? 9999) - (b.rank ?? 9999) || Number(b.total_score) - Number(a.total_score)
    );
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Bid Evaluation</h1>
                <p class="text-sm text-slate-500">
                    Kriteria, penilaian teknis &amp; harga, peringkat, dan penetapan pemenang.
                </p>
            </div>
            <button class="btn-primary" @click="openCreate">+ Evaluasi Baru</button>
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
                        placeholder="Nomor / judul evaluasi…"
                        @keyup.enter="load"
                    />
                </div>
                <button class="btn-secondary" @click="load">Terapkan</button>
            </div>
        </div>

        <div class="card p-0">
            <DataTable
                :columns="columns"
                :rows="rows"
                :loading="loading"
                empty="Belum ada evaluasi."
                @row-click="openDetail"
            >
                <template #cell-subject="{ row }">
                    {{ row.subject_type === 'TENDER' ? 'Tender' : 'RFQ' }} #{{ row.subject_id }}
                </template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #cell-completed_at="{ row }">{{ tanggal(row.completed_at) }}</template>
                <template #actions="{ row }">
                    <button class="btn-secondary btn-sm" @click="openDetail(row)">Detail</button>
                </template>
            </DataTable>
        </div>

        <!-- Form evaluasi -->
        <Modal
            :show="showForm"
            :title="editId ? 'Ubah Evaluasi' : 'Evaluasi Baru'"
            @close="showForm = false"
        >
            <div class="space-y-3">
                <div>
                    <label class="label">Judul *</label>
                    <input v-model="form.title" class="input" placeholder="Judul evaluasi" />
                </div>
                <div>
                    <label class="label">Jenis Sumber *</label>
                    <select v-model="form.subject_type" class="input">
                        <option value="TENDER">Tender</option>
                        <option value="RFQ">RFQ</option>
                    </select>
                </div>
                <div>
                    <label class="label">Sumber (Paket) *</label>
                    <select v-model="form.subject_id" class="input">
                        <option value="">— Pilih paket —</option>
                        <option v-for="opt in subjectOptions()" :key="opt.id" :value="opt.id">
                            {{ opt.number }} — {{ opt.title }}
                        </option>
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="label">Bobot Admin (%)</label>
                        <input v-model.number="form.admin_weight" type="number" min="0" max="100" class="input" />
                    </div>
                    <div>
                        <label class="label">Bobot Teknis (%)</label>
                        <input
                            v-model.number="form.technical_weight"
                            type="number"
                            min="0"
                            max="100"
                            class="input"
                        />
                    </div>
                    <div>
                        <label class="label">Bobot Harga (%)</label>
                        <input v-model.number="form.price_weight" type="number" min="0" max="100" class="input" />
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

        <!-- Detail evaluasi -->
        <Modal :show="showDetail" title="Detail Evaluasi" wide @close="closeDetail">
            <div
                v-if="detailError"
                class="mb-3 rounded-lg bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700"
            >
                {{ detailError }}
            </div>
            <div v-if="detailLoading" class="py-8 text-center text-slate-400">Memuat data…</div>
            <div v-else-if="detail" class="space-y-6">
                <!-- Info -->
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Informasi Evaluasi
                        </h4>
                        <p class="mt-1 font-semibold text-slate-800">
                            {{ detail.number }} — {{ detail.title }}
                        </p>
                        <p class="text-sm text-slate-500">
                            Sumber: {{ detail.subject_type === 'TENDER' ? 'Tender' : 'RFQ' }}
                            #{{ detail.subject_id }} · Bobot Admin
                            {{ detail.admin_weight }}% / Teknis {{ detail.technical_weight }}% / Harga
                            {{ detail.price_weight }}%
                        </p>
                    </div>
                    <StatusBadge :status="detail.status" />
                </div>

                <!-- Kriteria -->
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Kriteria Penilaian
                        </h4>
                        <div class="flex gap-2">
                            <button class="btn-secondary btn-sm" @click="addCriterion">+ Kriteria</button>
                            <button class="btn-primary btn-sm" @click="saveCriteria">Simpan Kriteria</button>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="(c, i) in criteriaDraft"
                            :key="i"
                            class="grid grid-cols-12 items-end gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2.5"
                        >
                            <div class="col-span-12 sm:col-span-5">
                                <label class="label mb-0">Nama Kriteria</label>
                                <input v-model="c.name" class="input" placeholder="Nama kriteria" />
                            </div>
                            <div class="col-span-4 sm:col-span-3">
                                <label class="label mb-0">Grup</label>
                                <select v-model="c.group" class="input">
                                    <option value="admin">Admin</option>
                                    <option value="technical">Teknis</option>
                                    <option value="price">Harga</option>
                                </select>
                            </div>
                            <div class="col-span-4 sm:col-span-2">
                                <label class="label mb-0">Bobot</label>
                                <input v-model.number="c.weight" type="number" min="0" class="input" />
                            </div>
                            <div class="col-span-4 sm:col-span-2 flex items-center justify-between gap-2">
                                <div class="w-full">
                                    <label class="label mb-0">Skor Maks</label>
                                    <input v-model.number="c.max_score" type="number" min="1" class="input" />
                                </div>
                                <button
                                    class="mb-1 text-xs font-medium text-red-500 hover:text-red-700"
                                    @click="removeCriterion(i)"
                                >
                                    ✕
                                </button>
                            </div>
                        </div>
                        <p v-if="!criteriaDraft.length" class="text-sm text-slate-400">
                            Belum ada kriteria. Klik "+ Kriteria" untuk menambahkan.
                        </p>
                    </div>
                </div>

                <!-- Input skor -->
                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <h4 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Input Skor (baris = kriteria, kolom = vendor)
                        </h4>
                        <button class="btn-secondary btn-sm" @click="recalculate">Hitung Ulang Peringkat</button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Kriteria</th>
                                    <th class="text-center" v-for="p in participants" :key="p.id">
                                        {{ participantName(p) }}
                                    </th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!detail.criteria?.length">
                                    <td :colspan="participants.length + 2" class="py-6 text-center text-slate-400">
                                        Simpan kriteria terlebih dahulu.
                                    </td>
                                </tr>
                                <tr v-for="c in detail.criteria ?? []" :key="c.id">
                                    <td>
                                        <span class="font-medium text-slate-700">{{ c.name }}</span>
                                        <span class="ml-1 text-xs text-slate-400">
                                            ({{ groupLabel(c.group) }} · bobot {{ c.weight }} · maks
                                            {{ c.max_score }})
                                        </span>
                                    </td>
                                    <td
                                        v-for="p in participants"
                                        :key="p.id"
                                        class="text-center"
                                    >
                                        <input
                                            v-model.number="scoreInputs[scoreKey(participantVendorId(p), c.id)]"
                                            type="number"
                                            min="0"
                                            :max="Number(c.max_score)"
                                            class="input mx-auto w-20 text-center"
                                            placeholder="0"
                                        />
                                    </td>
                                    <td class="text-right">
                                        <span class="text-xs text-slate-400">per vendor ↓</span>
                                    </td>
                                </tr>
                                <tr v-if="detail.criteria?.length && participants.length">
                                    <td class="font-semibold text-slate-700">Total Skor Mentah</td>
                                    <td
                                        v-for="p in participants"
                                        :key="p.id"
                                        class="text-center font-semibold text-slate-800"
                                    >
                                        {{ vendorTotal(participantVendorId(p)) }}
                                    </td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="participants.length" class="mt-2 flex flex-wrap justify-end gap-2">
                        <button
                            v-for="p in participants"
                            :key="p.id"
                            class="btn-secondary btn-sm"
                            @click="saveVendorScores(participantVendorId(p))"
                        >
                            Simpan Skor: {{ participantName(p) }}
                        </button>
                    </div>
                </div>

                <!-- Peringkat -->
                <div>
                    <h4 class="mb-2 text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Peringkat Otomatis
                    </h4>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th class="w-12">Rank</th>
                                    <th>Vendor</th>
                                    <th class="text-right">Skor Admin</th>
                                    <th class="text-right">Skor Teknis</th>
                                    <th class="text-right">Skor Harga</th>
                                    <th class="text-right">Total</th>
                                    <th>Hasil</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="r in sortedRankings()" :key="r.id">
                                    <td class="font-bold text-slate-800">{{ r.rank ?? '-' }}</td>
                                    <td class="font-medium">
                                        {{ r.vendor?.company_name ?? `Vendor #${r.vendor_id}` }}
                                        <span
                                            v-if="r.is_winner"
                                            class="ml-1 rounded bg-purple-100 px-1.5 py-0.5 text-xs font-semibold text-purple-700"
                                        >
                                            Pemenang
                                        </span>
                                    </td>
                                    <td class="text-right">{{ Number(r.admin_score) }}</td>
                                    <td class="text-right">{{ Number(r.technical_score) }}</td>
                                    <td class="text-right">{{ Number(r.price_score) }}</td>
                                    <td class="text-right font-bold text-slate-800">
                                        {{ Number(r.total_score) }}
                                    </td>
                                    <td>
                                        <span
                                            class="badge"
                                            :class="
                                                r.result === 'winner'
                                                    ? 'bg-purple-100 text-purple-700'
                                                    : r.result === 'runner_up'
                                                      ? 'bg-sky-100 text-sky-700'
                                                      : r.result === 'disqualified'
                                                        ? 'bg-red-100 text-red-700'
                                                        : 'bg-slate-100 text-slate-600'
                                            "
                                        >
                                            {{
                                                r.result === 'winner'
                                                    ? 'Pemenang'
                                                    : r.result === 'runner_up'
                                                      ? 'Cadangan'
                                                      : r.result === 'disqualified'
                                                        ? 'Diskualifikasi'
                                                        : r.result === 'lost'
                                                          ? 'Kalah'
                                                          : 'Menunggu'
                                            }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!sortedRankings().length">
                                    <td colspan="7" class="py-5 text-center text-slate-400">
                                        Belum ada peringkat — simpan skor untuk menghitung.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-if="detail.recommendation_notes" class="mt-2 text-sm text-slate-600">
                        <strong>Rekomendasi:</strong> {{ detail.recommendation_notes }}
                    </p>
                </div>
            </div>

            <template #footer>
                <button class="btn-secondary" @click="closeDetail">Tutup</button>
                <button
                    v-if="detail && detail.status !== 'approved'"
                    class="btn-primary"
                    @click="openRecommend"
                >
                    Rekomendasi Pemenang
                </button>
                <button
                    v-if="detail && detail.recommended_vendor_id && detail.status !== 'approved'"
                    class="btn-success"
                    @click="doApprove"
                >
                    Setujui Hasil Evaluasi
                </button>
                <span
                    v-if="detail?.status === 'approved'"
                    class="rounded-md bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-700"
                >
                    ✅ Evaluasi disetujui — pemenang telah ditetapkan
                </span>
            </template>
        </Modal>

        <!-- Modal rekomendasi -->
        <Modal :show="showRecommend" title="Rekomendasi Pemenang" @close="showRecommend = false">
            <div class="space-y-3">
                <div>
                    <label class="label">Vendor Rekomendasi *</label>
                    <select v-model="recommendForm.vendor_id" class="input">
                        <option value="">— Pilih vendor —</option>
                        <option v-for="p in participants" :key="p.id" :value="p.vendor_id">
                            {{ participantName(p) }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label">Catatan Rekomendasi</label>
                    <textarea
                        v-model="recommendForm.notes"
                        class="input"
                        rows="3"
                        placeholder="Dasar pertimbangan rekomendasi…"
                    ></textarea>
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showRecommend = false">Batal</button>
                <button class="btn-primary" @click="doRecommend">Simpan Rekomendasi</button>
            </template>
        </Modal>
    </div>
</template>

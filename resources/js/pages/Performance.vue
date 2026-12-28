<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../components/DataTable.vue';
import Modal from '../components/Modal.vue';
import StatusBadge from '../components/StatusBadge.vue';

const tab = ref('scorecard');

const vendors = ref([]);
const error = ref('');
const notice = ref('');

const listOf = (d) => (Array.isArray(d) ? d : d?.data ?? []);
const msg = (e) => e.response?.data?.message || e.message || 'Terjadi kesalahan.';
const flash = (text) => {
    notice.value = text;
    setTimeout(() => {
        if (notice.value === text) notice.value = '';
    }, 4000);
};

const loadVendors = async () => {
    try {
        const res = await api.get('/vendors', { params: { per_page: 100 } });
        vendors.value = listOf(res.data);
    } catch (e) {
        error.value = msg(e);
    }
};

const period = ref('');
const scorecard = ref([]);
const scorecardLoading = ref(false);
const ranking = ref([]);
const scoreWeights = ref([]);

const loadScorecard = async () => {
    scorecardLoading.value = true;
    error.value = '';
    try {
        const [s, r] = await Promise.all([
            api.get('/performance/scorecard', { params: { period: period.value || undefined } }),
            api.get('/performance/ranking'),
        ]);
        scorecard.value = listOf(s.data.scorecard);
        scoreWeights.value = listOf(s.data.weights);
        ranking.value = listOf(r.data);
    } catch (e) {
        error.value = msg(e);
    } finally {
        scorecardLoading.value = false;
    }
};

const gradeColor = (g) =>
    ({ A: 'bg-emerald-100 text-emerald-700', B: 'bg-sky-100 text-sky-700', C: 'bg-amber-100 text-amber-700', D: 'bg-red-100 text-red-700' }[
        g
    ] ?? 'bg-slate-100 text-slate-600');

const recommendationLabel = (r) =>
    ({
        continue: 'Lanjutkan',
        improve: 'Perbaiki',
        warning: 'Peringatan',
        terminate: 'Hentikan',
    }[r] ?? r ?? '-');

const rows = ref([]);
const loading = ref(false);
const search = ref('');

const columns = [
    { key: 'number', label: 'Nomor' },
    { key: 'vendor', label: 'Vendor' },
    { key: 'period', label: 'Periode' },
    { key: 'total_score', label: 'Skor', class: 'text-right' },
    { key: 'grade', label: 'Grade', class: 'text-center' },
    { key: 'status', label: 'Status' },
];

const load = async () => {
    loading.value = true;
    error.value = '';
    try {
        const res = await api.get('/performance-assessments', {
            params: { q: search.value, per_page: 50 },
        });
        rows.value = listOf(res.data);
    } catch (e) {
        error.value = msg(e);
    } finally {
        loading.value = false;
    }
};

const weights = ref([]);
const weightsLoading = ref(false);

const DEFAULT_WEIGHTS = [
    { aspect: 'quality', label: 'Kualitas', weight: 20, is_active: true },
    { aspect: 'timeliness', label: 'Ketepatan Waktu', weight: 20, is_active: true },
    { aspect: 'price', label: 'Harga', weight: 20, is_active: true },
    { aspect: 'compliance', label: 'Kepatuhan', weight: 20, is_active: true },
    { aspect: 'service', label: 'Pelayanan', weight: 20, is_active: true },
];

const loadWeights = async () => {
    weightsLoading.value = true;
    try {
        const res = await api.get('/performance/weights');
        const list = listOf(res.data);
        weights.value = list.length
            ? list.map((w) => ({
                  aspect: w.aspect,
                  label: w.label,
                  weight: Number(w.weight),
                  is_active: w.is_active !== false,
              }))
            : DEFAULT_WEIGHTS.map((w) => ({ ...w }));
    } catch (e) {
        error.value = msg(e);
    } finally {
        weightsLoading.value = false;
    }
};

const weightsTotal = computed(() =>
    weights.value.filter((w) => w.is_active).reduce((sum, w) => sum + Number(w.weight || 0), 0)
);

const saveWeights = async () => {
    if (weightsTotal.value !== 100) {
        error.value = `Total bobot harus 100% (sekarang ${weightsTotal.value}%).`;
        return;
    }
    try {
        const res = await api.post('/performance/weights', {
            weights: weights.value.map((w) => ({
                aspect: w.aspect,
                label: w.label,
                weight: Number(w.weight),
                is_active: !!w.is_active,
            })),
        });
        weights.value = listOf(res.data).map((w) => ({
            aspect: w.aspect,
            label: w.label,
            weight: Number(w.weight),
            is_active: w.is_active !== false,
        }));
        flash('Bobot penilaian tersimpan.');
    } catch (e) {
        error.value = msg(e);
    }
};

const activeAspects = computed(() =>
    weights.value.filter((w) => w.is_active).length
        ? weights.value.filter((w) => w.is_active)
        : DEFAULT_WEIGHTS
);

const emptyForm = () => ({
    vendor_id: '',
    period: '',
    notes: '',
    scores: [],
});

const showForm = ref(false);
const saving = ref(false);
const editId = ref(null);
const form = reactive(emptyForm());

const buildScores = (existing = []) =>
    activeAspects.value.map((a) => {
        const found = existing.find((s) => s.aspect === a.aspect);
        return {
            aspect: a.aspect,
            weight: Number(found?.weight ?? a.weight),
            score: Number(found?.score ?? 0),
            notes: found?.notes ?? '',
        };
    });

const openCreate = () => {
    Object.assign(form, emptyForm());
    form.scores = buildScores();
    editId.value = null;
    showForm.value = true;
};

const openEdit = (row) => {
    Object.assign(form, {
        vendor_id: row.vendor_id ?? '',
        period: row.period ?? '',
        notes: row.notes ?? '',
        scores: buildScores(row.scores ?? []),
    });
    editId.value = row.id;
    showForm.value = true;
};

const saveForm = async () => {
    if (!form.vendor_id || !form.period.trim()) {
        error.value = 'Vendor dan periode wajib diisi.';
        return;
    }
    saving.value = true;
    error.value = '';
    try {
        const payload = {
            vendor_id: Number(form.vendor_id),
            period: form.period,
            notes: form.notes || null,
            scores: form.scores.map((s) => ({
                aspect: s.aspect,
                weight: Number(s.weight),
                score: Number(s.score),
                notes: s.notes || null,
            })),
        };
        if (editId.value) {
            await api.put(`/performance-assessments/${editId.value}`, payload);
        } else {
            await api.post('/performance-assessments', payload);
        }
        showForm.value = false;
        flash(editId.value ? 'Penilaian diperbarui.' : 'Penilaian vendor dibuat.');
        load();
        loadScorecard();
    } catch (e) {
        error.value = msg(e);
    } finally {
        saving.value = false;
    }
};

const deleteRow = async () => {
    if (!editId.value) return;
    if (!confirm('Hapus penilaian ini?')) return;
    try {
        await api.delete(`/performance-assessments/${editId.value}`);
        showForm.value = false;
        flash('Penilaian dihapus.');
        load();
        loadScorecard();
    } catch (e) {
        error.value = msg(e);
    }
};

const recalculate = async (row) => {
    try {
        await api.post(`/performance-assessments/${row.id}/recalculate`);
        flash('Skor dihitung ulang.');
        load();
        loadScorecard();
    } catch (e) {
        error.value = msg(e);
    }
};

const approve = async (row) => {
    if (!confirm('Setujui penilaian kinerja vendor ini?')) return;
    try {
        await api.post(`/performance-assessments/${row.id}/approve`);
        flash('Penilaian disetujui.');
        load();
        loadScorecard();
    } catch (e) {
        error.value = msg(e);
    }
};

onMounted(() => {
    load();
    loadScorecard();
    loadWeights();
    loadVendors();
});

const scoreTotal = (scores) =>
    scores.reduce((sum, s) => sum + (Number(s.score) * Number(s.weight)) / 100, 0);
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Vendor Performance</h1>
                <p class="text-sm text-slate-500">
                    Scorecard kinerja vendor, penilaian berkala, dan pengaturan bobot aspek.
                </p>
            </div>
            <button class="btn-primary" @click="tab = 'assessment'; openCreate()">
                + Penilaian Baru
            </button>
        </div>

        <div v-if="notice" class="rounded-lg bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700">
            {{ notice }}
        </div>
        <div v-if="error" class="rounded-lg bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700">
            {{ error }}
        </div>

        <!-- Tabs -->
        <div class="flex flex-wrap gap-1 border-b border-slate-200">
            <button
                v-for="t in [
                    { key: 'scorecard', label: '📊 Scorecard' },
                    { key: 'assessment', label: '📝 Penilaian' },
                    { key: 'weights', label: '⚙️ Pengaturan Bobot' },
                ]"
                :key="t.key"
                class="-mb-px border-b-2 px-4 py-2.5 text-sm font-medium"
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

        <!-- Tab Scorecard -->
        <div v-if="tab === 'scorecard'" class="space-y-4">
            <div class="card p-4">
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label class="label">Periode</label>
                        <input
                            v-model="period"
                            class="input"
                            placeholder="Contoh: 2026-Q1"
                            @keyup.enter="loadScorecard"
                        />
                    </div>
                    <button class="btn-secondary" @click="loadScorecard">Terapkan</button>
                    <span v-if="scorecardLoading" class="pb-2 text-sm text-slate-400">Memuat…</span>
                </div>
            </div>

            <div class="card p-0">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Peringkat Vendor &amp; Skor per Aspek
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th class="w-14">Rank</th>
                                <th>Vendor</th>
                                <th
                                    v-for="w in scoreWeights.length ? scoreWeights : DEFAULT_WEIGHTS"
                                    :key="w.aspect"
                                    class="text-center"
                                >
                                    {{ w.label }}
                                    <span class="block text-xs font-normal text-slate-400">
                                        bobot {{ Number(w.weight) }}%
                                    </span>
                                </th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Grade</th>
                                <th>Rekomendasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="scorecardLoading">
                                <td :colspan="8" class="py-6 text-center text-slate-400">
                                    Memuat scorecard…
                                </td>
                            </tr>
                            <tr v-for="s in scorecard" :key="s.vendor_id + '-' + s.period">
                                <td class="font-bold text-slate-800">{{ s.rank }}</td>
                                <td class="font-medium">
                                    {{ s.vendor }}
                                    <span class="block text-xs text-slate-400">
                                        {{ s.classification ?? '' }} · {{ s.period }}
                                    </span>
                                </td>
                                <td
                                    v-for="w in scoreWeights.length ? scoreWeights : DEFAULT_WEIGHTS"
                                    :key="w.aspect"
                                    class="text-center"
                                >
                                    {{ s.aspects?.[w.aspect] ? Number(s.aspects[w.aspect].score) : '-' }}
                                </td>
                                <td class="text-center font-bold text-slate-800">
                                    {{ Number(s.total_score).toFixed(1) }}
                                </td>
                                <td class="text-center">
                                    <span class="badge" :class="gradeColor(s.grade)">
                                        {{ s.grade ?? '-' }}
                                    </span>
                                </td>
                                <td class="text-sm text-slate-600">
                                    {{ recommendationLabel(s.recommendation) }}
                                </td>
                            </tr>
                            <tr v-if="!scorecardLoading && !scorecard.length">
                                <td colspan="8" class="py-6 text-center text-slate-400">
                                    Belum ada data scorecard.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card p-0">
                <div class="border-b border-slate-200 px-4 py-3">
                    <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Peringkat Kinerja Vendor (Skor Kumulatif)
                    </h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th class="w-14">Rank</th>
                                <th>Vendor</th>
                                <th>Klasifikasi</th>
                                <th class="text-right">Skor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(v, i) in ranking" :key="v.id">
                                <td class="font-bold text-slate-800">{{ i + 1 }}</td>
                                <td class="font-medium">{{ v.company_name }}</td>
                                <td>{{ v.classification ?? '-' }}</td>
                                <td class="text-right font-semibold">{{ Number(v.score) }}</td>
                            </tr>
                            <tr v-if="!ranking.length">
                                <td colspan="4" class="py-5 text-center text-slate-400">
                                    Belum ada data peringkat.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tab Penilaian -->
        <div v-else-if="tab === 'assessment'" class="space-y-4">
            <div class="card p-4">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="min-w-48 flex-1">
                        <label class="label">Cari</label>
                        <input
                            v-model="search"
                            class="input"
                            placeholder="Nomor / periode…"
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
                    empty="Belum ada penilaian vendor."
                    @row-click="openEdit"
                >
                    <template #cell-vendor="{ row }">
                        {{
                            row.vendor?.company_name ??
                            vendors.find((v) => v.id === row.vendor_id)?.company_name ??
                            `Vendor #${row.vendor_id}`
                        }}
                    </template>
                    <template #cell-total_score="{ row }">
                        <span class="font-semibold">{{ Number(row.total_score || 0).toFixed(1) }}</span>
                    </template>
                    <template #cell-grade="{ row }">
                        <span class="badge" :class="gradeColor(row.grade)">{{ row.grade ?? '-' }}</span>
                    </template>
                    <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                    <template #actions="{ row }">
                        <div class="flex justify-end gap-1.5">
                            <button class="btn-secondary btn-sm" @click="recalculate(row)">Hitung Ulang</button>
                            <button
                                v-if="row.status !== 'approved'"
                                class="btn-success btn-sm"
                                @click="approve(row)"
                            >
                                Setujui
                            </button>
                            <button class="btn-secondary btn-sm" @click="openEdit(row)">Ubah</button>
                        </div>
                    </template>
                </DataTable>
            </div>
        </div>

        <!-- Tab Pengaturan Bobot -->
        <div v-else class="space-y-4">
            <div class="card p-5">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                            Bobot Aspek Penilaian
                        </h3>
                        <p class="text-sm text-slate-500">
                            Total bobot aspek aktif harus tepat 100%.
                        </p>
                    </div>
                    <span
                        class="rounded-md px-3 py-1.5 text-sm font-bold"
                        :class="
                            weightsTotal === 100
                                ? 'bg-emerald-100 text-emerald-700'
                                : 'bg-red-100 text-red-700'
                        "
                    >
                        Total: {{ weightsTotal }}%
                    </span>
                </div>

                <div v-if="weightsLoading" class="py-6 text-center text-slate-400">Memuat bobot…</div>
                <div v-else class="space-y-2">
                    <div
                        v-for="w in weights"
                        :key="w.aspect"
                        class="grid grid-cols-12 items-end gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3"
                    >
                        <div class="col-span-12 sm:col-span-4">
                            <label class="label mb-0">Aspek</label>
                            <input v-model="w.label" class="input" placeholder="Nama aspek" />
                        </div>
                        <div class="col-span-12 sm:col-span-3">
                            <label class="label mb-0">Kode</label>
                            <input v-model="w.aspect" class="input" :disabled="true" />
                        </div>
                        <div class="col-span-6 sm:col-span-3">
                            <label class="label mb-0">Bobot (%)</label>
                            <input
                                v-model.number="w.weight"
                                type="number"
                                min="0"
                                max="100"
                                class="input"
                            />
                        </div>
                        <div class="col-span-6 sm:col-span-2 flex items-center gap-2 pb-1">
                            <input v-model="w.is_active" type="checkbox" class="h-4 w-4" />
                            <span class="text-sm text-slate-600">Aktif</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex justify-end">
                    <button
                        class="btn-primary"
                        :disabled="weightsTotal !== 100"
                        @click="saveWeights"
                    >
                        Simpan Bobot
                    </button>
                </div>
                <p v-if="weightsTotal !== 100" class="mt-2 text-right text-xs font-medium text-red-600">
                    Total bobot belum 100% — tombol simpan dinonaktifkan.
                </p>
            </div>
        </div>

        <!-- Form penilaian -->
        <Modal
            :show="showForm"
            :title="editId ? 'Ubah Penilaian' : 'Penilaian Vendor Baru'"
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
                    <label class="label">Periode *</label>
                    <input v-model="form.period" class="input" placeholder="Contoh: 2026-Q1" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Catatan</label>
                    <textarea v-model="form.notes" class="input" rows="2"></textarea>
                </div>

                <div class="sm:col-span-2">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="label mb-0">Skor per Aspek (0–100)</span>
                        <span class="text-xs text-slate-500">
                            Total tertimbang:
                            <strong>{{ scoreTotal(form.scores).toFixed(1) }}</strong>
                        </span>
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="(s, i) in form.scores"
                            :key="s.aspect"
                            class="grid grid-cols-12 items-end gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3"
                        >
                            <div class="col-span-12 sm:col-span-4">
                                <label class="label mb-0">Aspek</label>
                                <input class="input" :value="s.aspect" disabled />
                            </div>
                            <div class="col-span-4 sm:col-span-2">
                                <label class="label mb-0">Bobot (%)</label>
                                <input
                                    v-model.number="form.scores[i].weight"
                                    type="number"
                                    min="0"
                                    max="100"
                                    class="input"
                                />
                            </div>
                            <div class="col-span-4 sm:col-span-2">
                                <label class="label mb-0">Skor</label>
                                <input
                                    v-model.number="form.scores[i].score"
                                    type="number"
                                    min="0"
                                    max="100"
                                    class="input"
                                />
                            </div>
                            <div class="col-span-12 sm:col-span-4">
                                <label class="label mb-0">Catatan</label>
                                <input v-model="form.scores[i].notes" class="input" placeholder="Opsional" />
                            </div>
                        </div>
                        <p v-if="!form.scores.length" class="text-sm text-slate-400">
                            Tidak ada aspek aktif — atur bobot terlebih dahulu pada tab Pengaturan Bobot.
                        </p>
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
    </div>
</template>

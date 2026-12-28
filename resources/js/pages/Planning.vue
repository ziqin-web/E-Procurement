<script setup>
import { ref, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../components/DataTable.vue';
import Modal from '../components/Modal.vue';
import StatusBadge from '../components/StatusBadge.vue';
import StatCard from '../components/StatCard.vue';
import { rupiah, tanggal } from '../utils';

const rows = ref([]);
const loading = ref(false);
const page = ref(1);
const lastPage = ref(1);

const year = ref(new Date().getFullYear());
const status = ref('');

const years = Array.from({ length: 7 }, (_, i) => new Date().getFullYear() - 3 + i);

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get('/plans', {
            params: {
                page: page.value,
                year: year.value || '',
                status: status.value || '',
            },
        });
        rows.value = data.data || data;
        lastPage.value = data.last_page || 1;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat data rencana pengadaan');
    } finally {
        loading.value = false;
    }
};

const goPage = (p) => {
    if (p < 1 || p > lastPage.value) return;
    page.value = p;
    load();
};

const filter = () => {
    page.value = 1;
    load();
};

const divisions = ref([]);
const categories = ref([]);
const budgetSources = ref([]);

const loadOptions = async () => {
    try {
        const [d, c, b] = await Promise.all([
            api.get('/divisions', { params: { per_page: 100 } }),
            api.get('/categories', { params: { per_page: 100 } }),
            api.get('/budget-sources', { params: { per_page: 100 } }),
        ]);
        divisions.value = d.data.data || d.data;
        categories.value = c.data.data || c.data;
        budgetSources.value = b.data.data || b.data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat opsi form');
    }
};

const showForm = ref(false);
const saving = ref(false);
const editingId = ref(null);

const emptyForm = () => ({
    code: '',
    title: '',
    year: year.value || new Date().getFullYear(),
    division_id: '',
    category_id: '',
    budget_source_id: '',
    estimated_amount: 0,
    schedule_date: '',
    schedule_end: '',
    procurement_method: 'rfq',
    status: 'draft',
    description: '',
});

const form = ref(emptyForm());

const openAdd = () => {
    editingId.value = null;
    form.value = emptyForm();
    showForm.value = true;
};

const openEdit = (row) => {
    editingId.value = row.id;
    form.value = {
        code: row.code || '',
        title: row.title || '',
        year: row.year || new Date().getFullYear(),
        division_id: row.division_id || '',
        category_id: row.category_id || '',
        budget_source_id: row.budget_source_id || '',
        estimated_amount: Number(row.estimated_amount || 0),
        schedule_date: (row.schedule_date || '').slice(0, 10),
        schedule_end: (row.schedule_end || '').slice(0, 10),
        procurement_method: row.procurement_method || 'rfq',
        status: row.status || 'draft',
        description: row.description || '',
    };
    showForm.value = true;
};

const save = async () => {
    if (!form.value.title || !form.value.division_id) {
        alert('Judul dan divisi wajib diisi.');
        return;
    }
    saving.value = true;
    try {
        if (editingId.value) {
            await api.put(`/plans/${editingId.value}`, form.value);
        } else {
            await api.post('/plans', form.value);
        }
        showForm.value = false;
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menyimpan rencana pengadaan');
    } finally {
        saving.value = false;
    }
};

const remove = async (row) => {
    if (!confirm(`Hapus rencana "${row.title}"?`)) return;
    try {
        await api.delete(`/plans/${row.id}`);
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghapus rencana pengadaan');
    }
};

const showMonitoring = ref(false);
const monitoringLoading = ref(false);
const monitoring = ref(null);

const openMonitoring = async () => {
    showMonitoring.value = true;
    monitoringLoading.value = true;
    try {
        const { data } = await api.get('/plans/monitoring', { params: { year: year.value || '' } });
        monitoring.value = data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat monitoring realisasi');
        showMonitoring.value = false;
    } finally {
        monitoringLoading.value = false;
    }
};

const methodLabel = (m) => ({ rfq: 'RFQ', tender: 'Tender', direct: 'Pemilihan Langsung' }[m] || m || '-');

const columns = [
    { key: 'code', label: 'Kode' },
    { key: 'title', label: 'Judul' },
    { key: 'division', label: 'Divisi' },
    { key: 'estimated_amount', label: 'Anggaran', class: 'text-right' },
    { key: 'realized_amount', label: 'Realisasi', class: 'text-right' },
    { key: 'schedule_date', label: 'Jadwal' },
    { key: 'procurement_method', label: 'Metode' },
    { key: 'status', label: 'Status' },
];

onMounted(() => {
    load();
    loadOptions();
});
</script>

<template>
    <div>
        <!-- Header -->
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Procurement Planning</h2>
                <p class="text-sm text-slate-500">Rencana pengadaan & monitoring realisasi anggaran.</p>
            </div>
            <div class="flex gap-2">
                <button class="btn-secondary" @click="openMonitoring">Monitoring Realisasi</button>
                <button class="btn-primary" @click="openAdd">+ Tambah Rencana</button>
            </div>
        </div>

        <!-- Filter -->
        <div class="card mb-4 flex flex-wrap items-end gap-3 p-4">
            <div>
                <label class="label">Tahun</label>
                <select v-model="year" class="input w-auto" @change="filter">
                    <option value="">Semua Tahun</option>
                    <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                </select>
            </div>
            <div>
                <label class="label">Status</label>
                <select v-model="status" class="input w-auto" @change="filter">
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="active">Aktif</option>
                    <option value="in_progress">Berjalan</option>
                    <option value="completed">Selesai</option>
                    <option value="closed">Ditutup</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
        </div>

        <!-- Tabel -->
        <div class="card overflow-hidden">
            <DataTable :columns="columns" :rows="rows" :loading="loading" empty="Tidak ada rencana pengadaan.">
                <template #cell-code="{ row }">
                    <span class="font-mono text-sm font-semibold text-slate-700">{{ row.code }}</span>
                </template>
                <template #cell-title="{ row }">
                    <div>
                        <p class="font-medium text-slate-800">{{ row.title }}</p>
                        <p class="text-xs text-slate-400">{{ row.category?.name || '-' }}</p>
                    </div>
                </template>
                <template #cell-division="{ row }">{{ row.division?.name || '-' }}</template>
                <template #cell-estimated_amount="{ row }">
                    <span class="text-slate-700">{{ rupiah(row.estimated_amount) }}</span>
                </template>
                <template #cell-realized_amount="{ row }">
                    <div class="text-right">
                        <span class="text-slate-700">{{ rupiah(row.realized_amount) }}</span>
                        <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full bg-blue-500"
                                :style="{
                                    width:
                                        Math.min(
                                            100,
                                            (Number(row.realized_amount || 0) /
                                                (Number(row.estimated_amount) || 1)) *
                                                100,
                                        ) + '%',
                                }"
                            ></div>
                        </div>
                    </div>
                </template>
                <template #cell-schedule_date="{ row }">
                    <span class="text-sm text-slate-600">
                        {{ tanggal(row.schedule_date) }}<template v-if="row.schedule_end"> — {{ tanggal(row.schedule_end) }}</template>
                    </span>
                </template>
                <template #cell-procurement_method="{ row }">
                    <span class="badge bg-slate-100 text-slate-600">{{ methodLabel(row.procurement_method) }}</span>
                </template>
                <template #cell-status="{ row }">
                    <StatusBadge :status="row.status" />
                </template>
                <template #actions="{ row }">
                    <div class="flex justify-end gap-2">
                        <button class="btn-secondary btn-sm" @click="openEdit(row)">Ubah</button>
                        <button class="btn-danger btn-sm" @click="remove(row)">Hapus</button>
                    </div>
                </template>
            </DataTable>

            <!-- Pagination -->
            <div v-if="lastPage > 1" class="flex items-center justify-between border-t border-slate-200 px-4 py-3 text-sm">
                <button class="btn-secondary btn-sm" :disabled="page <= 1" @click="goPage(page - 1)">Sebelumnya</button>
                <span class="text-slate-500">Halaman {{ page }} dari {{ lastPage }}</span>
                <button class="btn-secondary btn-sm" :disabled="page >= lastPage" @click="goPage(page + 1)">Berikutnya</button>
            </div>
        </div>

        <!-- Modal tambah / ubah -->
        <Modal :show="showForm" :title="editingId ? 'Ubah Rencana Pengadaan' : 'Tambah Rencana Pengadaan'" wide @close="showForm = false">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Kode (opsional)</label>
                    <input v-model="form.code" class="input" placeholder="Otomatis bila kosong" />
                </div>
                <div>
                    <label class="label">Tahun *</label>
                    <input v-model.number="form.year" type="number" class="input" min="2000" max="2100" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Judul Rencana *</label>
                    <input v-model="form.title" class="input" placeholder="Contoh: Pengadaan Laptop Ruang Keuangan" />
                </div>
                <div>
                    <label class="label">Divisi *</label>
                    <select v-model="form.division_id" class="input">
                        <option value="">— Pilih Divisi —</option>
                        <option v-for="d in divisions" :key="d.id" :value="d.id">{{ d.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Kategori</label>
                    <select v-model="form.category_id" class="input">
                        <option value="">— Pilih Kategori —</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Sumber Anggaran</label>
                    <select v-model="form.budget_source_id" class="input">
                        <option value="">— Pilih Sumber Anggaran —</option>
                        <option v-for="b in budgetSources" :key="b.id" :value="b.id">{{ b.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Estimasi Anggaran *</label>
                    <input v-model.number="form.estimated_amount" type="number" min="0" class="input" />
                </div>
                <div>
                    <label class="label">Mulai Jadwal</label>
                    <input v-model="form.schedule_date" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Selesai Jadwal</label>
                    <input v-model="form.schedule_end" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Metode Pengadaan</label>
                    <select v-model="form.procurement_method" class="input">
                        <option value="rfq">RFQ</option>
                        <option value="tender">Tender</option>
                        <option value="direct">Pemilihan Langsung</option>
                    </select>
                </div>
                <div>
                    <label class="label">Status</label>
                    <select v-model="form.status" class="input">
                        <option value="draft">Draft</option>
                        <option value="active">Aktif</option>
                        <option value="in_progress">Berjalan</option>
                        <option value="completed">Selesai</option>
                        <option value="closed">Ditutup</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Deskripsi</label>
                    <textarea v-model="form.description" class="input" rows="3" placeholder="Deskripsi singkat rencana pengadaan"></textarea>
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showForm = false">Batal</button>
                <button class="btn-primary" :disabled="saving" @click="save">
                    {{ saving ? 'Menyimpan…' : 'Simpan' }}
                </button>
            </template>
        </Modal>

        <!-- Modal monitoring -->
        <Modal :show="showMonitoring" title="Monitoring Realisasi Anggaran" wide @close="showMonitoring = false">
            <div v-if="monitoringLoading" class="py-8 text-center text-slate-400">Memuat monitoring…</div>
            <template v-else-if="monitoring">
                <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <StatCard
                        label="Total Anggaran"
                        :value="rupiah(monitoring.total_estimated)"
                        accent="bg-blue-500"
                    />
                    <StatCard
                        label="Total Realisasi"
                        :value="rupiah(monitoring.total_realized)"
                        accent="bg-emerald-500"
                    />
                    <StatCard
                        label="Sisa Anggaran"
                        :value="rupiah(monitoring.total_remaining)"
                        accent="bg-amber-500"
                    />
                </div>

                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Rencana</th>
                                <th class="text-right">Estimasi</th>
                                <th class="text-right">Realisasi</th>
                                <th class="text-right">Sisa</th>
                                <th class="text-right">Pemakaian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="p in monitoring.data" :key="p.id">
                                <td>
                                    <p class="font-medium text-slate-800">{{ p.title }}</p>
                                    <p class="text-xs text-slate-400">{{ p.code }} · {{ p.division?.name || '-' }}</p>
                                </td>
                                <td class="text-right">{{ rupiah(p.estimated_amount) }}</td>
                                <td class="text-right">{{ rupiah(p.realized_amount) }}</td>
                                <td class="text-right">{{ rupiah(p.remaining) }}</td>
                                <td class="text-right">
                                    <span class="badge bg-slate-100 text-slate-600">{{ p.usage_pct }}%</span>
                                </td>
                            </tr>
                            <tr v-if="!monitoring.data?.length">
                                <td colspan="5" class="py-6 text-center text-slate-400">Tidak ada data monitoring.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
            <template #footer>
                <button class="btn-secondary" @click="showMonitoring = false">Tutup</button>
            </template>
        </Modal>
    </div>
</template>

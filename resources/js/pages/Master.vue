<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../components/DataTable.vue';
import Modal from '../components/Modal.vue';
import { rupiah } from '../utils';

const divisions = ref([]);
const categories = ref([]);

const loadReferences = async () => {
    try {
        const [d, c] = await Promise.all([
            api.get('/divisions', { params: { per_page: 100 } }),
            api.get('/categories', { params: { per_page: 100 } }),
        ]);
        divisions.value = d.data.data || d.data;
        categories.value = c.data.data || c.data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat data referensi');
    }
};

const tabs = [
    {
        key: 'divisions',
        label: 'Divisi',
        endpoint: '/divisions',
        empty: 'Belum ada divisi.',
        columns: [
            { key: 'code', label: 'Kode' },
            { key: 'name', label: 'Nama Divisi' },
            { key: 'parent', label: 'Induk' },
        ],
        fields: [
            { key: 'code', label: 'Kode', type: 'text', required: true },
            { key: 'name', label: 'Nama', type: 'text', required: true },
            {
                key: 'parent_id',
                label: 'Divisi Induk',
                type: 'select',
                options: 'divisions',
                placeholder: '— Tanpa induk —',
            },
        ],
    },
    {
        key: 'categories',
        label: 'Kategori',
        endpoint: '/categories',
        empty: 'Belum ada kategori.',
        columns: [
            { key: 'code', label: 'Kode' },
            { key: 'name', label: 'Nama Kategori' },
            { key: 'type', label: 'Jenis' },
        ],
        fields: [
            { key: 'code', label: 'Kode', type: 'text', required: true },
            { key: 'name', label: 'Nama', type: 'text', required: true },
            {
                key: 'type',
                label: 'Jenis',
                type: 'select',
                required: true,
                choices: [
                    { value: 'goods', label: 'Barang' },
                    { value: 'service', label: 'Jasa' },
                ],
            },
        ],
    },
    {
        key: 'items',
        label: 'Barang / Jasa',
        endpoint: '/items',
        empty: 'Belum ada barang / jasa.',
        columns: [
            { key: 'sku', label: 'SKU' },
            { key: 'name', label: 'Nama' },
            { key: 'unit', label: 'Satuan' },
            { key: 'category', label: 'Kategori' },
            { key: 'estimated_price', label: 'Harga Estimasi', class: 'text-right' },
        ],
        fields: [
            { key: 'sku', label: 'SKU', type: 'text', required: true },
            { key: 'name', label: 'Nama', type: 'text', required: true },
            { key: 'unit', label: 'Satuan', type: 'text', required: true, placeholder: 'mis. unit, pcs, box' },
            {
                key: 'category_id',
                label: 'Kategori',
                type: 'select',
                options: 'categories',
                placeholder: '— Pilih Kategori —',
            },
            { key: 'estimated_price', label: 'Harga Estimasi', type: 'number' },
        ],
    },
    {
        key: 'budget-sources',
        label: 'Sumber Anggaran',
        endpoint: '/budget-sources',
        empty: 'Belum ada sumber anggaran.',
        columns: [
            { key: 'code', label: 'Kode' },
            { key: 'name', label: 'Nama' },
            { key: 'year', label: 'Tahun' },
            { key: 'division', label: 'Divisi' },
            { key: 'total_amount', label: 'Total', class: 'text-right' },
            { key: 'used_amount', label: 'Terpakai', class: 'text-right' },
        ],
        fields: [
            { key: 'code', label: 'Kode', type: 'text', required: true },
            { key: 'name', label: 'Nama', type: 'text', required: true },
            { key: 'year', label: 'Tahun', type: 'number', required: true },
            {
                key: 'division_id',
                label: 'Divisi',
                type: 'select',
                options: 'divisions',
                placeholder: '— Pilih Divisi —',
            },
            { key: 'total_amount', label: 'Total Anggaran', type: 'number' },
            { key: 'used_amount', label: 'Sudah Terpakai', type: 'number' },
        ],
    },
];

const activeTab = ref('divisions');
const currentTab = computed(() => tabs.find((t) => t.key === activeTab.value) || tabs[0]);

const rows = ref([]);
const loading = ref(false);
const q = ref('');

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get(currentTab.value.endpoint, {
            params: { per_page: 100, q: q.value },
        });
        rows.value = data.data || data;
    } catch (e) {
        alert(e.response?.data?.message || `Gagal memuat data ${currentTab.value.label}`);
    } finally {
        loading.value = false;
    }
};

const switchTab = (key) => {
    activeTab.value = key;
    q.value = '';
    load();
};

const optionList = (name) => (name === 'divisions' ? divisions.value : categories.value);

const showForm = ref(false);
const saving = ref(false);
const editingId = ref(null);
const form = ref({});

const openAdd = () => {
    editingId.value = null;
    const base = {};
    currentTab.value.fields.forEach((f) => {
        base[f.key] = f.type === 'number' ? 0 : '';
    });
    if (currentTab.value.key === 'budget-sources') base.year = new Date().getFullYear();
    form.value = base;
    showForm.value = true;
};

const openEdit = (row) => {
    editingId.value = row.id;
    const base = {};
    currentTab.value.fields.forEach((f) => {
        base[f.key] = row[f.key] ?? (f.type === 'number' ? 0 : '');
    });
    form.value = base;
    showForm.value = true;
};

const save = async () => {
    const missing = currentTab.value.fields.find((f) => f.required && !form.value[f.key]);
    if (missing) {
        alert(`${missing.label} wajib diisi.`);
        return;
    }
    saving.value = true;
    try {
        const endpoint = currentTab.value.endpoint;
        if (editingId.value) {
            await api.put(`${endpoint}/${editingId.value}`, form.value);
        } else {
            await api.post(endpoint, form.value);
        }
        showForm.value = false;
        await load();
        if (['divisions', 'categories'].includes(currentTab.value.key)) await loadReferences();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menyimpan data');
    } finally {
        saving.value = false;
    }
};

const remove = async (row) => {
    const name = row.name || row.code;
    if (!confirm(`Hapus "${name}" dari ${currentTab.value.label}?`)) return;
    try {
        await api.delete(`${currentTab.value.endpoint}/${row.id}`);
        await load();
        if (['divisions', 'categories'].includes(currentTab.value.key)) await loadReferences();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghapus data');
    }
};

const tabClass = (active) =>
    active
        ? 'border-b-2 border-blue-600 px-4 py-2 text-sm font-semibold text-blue-600'
        : 'border-b-2 border-transparent px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700';

onMounted(() => {
    load();
    loadReferences();
});
</script>

<template>
    <div>
        <!-- Header -->
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Master Data</h2>
                <p class="text-sm text-slate-500">Divisi, kategori, barang/jasa, dan sumber anggaran.</p>
            </div>
            <button class="btn-primary" @click="openAdd">+ Tambah {{ currentTab.label }}</button>
        </div>

        <!-- Tab -->
        <div class="mb-4 flex flex-wrap border-b border-slate-200">
            <button
                v-for="t in tabs"
                :key="t.key"
                :class="tabClass(activeTab === t.key)"
                @click="switchTab(t.key)"
            >
                {{ t.label }}
            </button>
        </div>

        <!-- Pencarian -->
        <div class="card mb-4 flex flex-wrap items-end gap-3 p-4">
            <div class="grow">
                <label class="label">Pencarian</label>
                <input
                    v-model="q"
                    class="input"
                    placeholder="Kode atau nama…"
                    @keyup.enter="load"
                />
            </div>
            <button class="btn-secondary" @click="load">Cari</button>
        </div>

        <!-- Tabel -->
        <div class="card overflow-hidden">
            <DataTable
                :columns="currentTab.columns"
                :rows="rows"
                :loading="loading"
                :empty="currentTab.empty"
            >
                <template #cell-code="{ row }">
                    <span class="font-mono text-sm font-semibold text-slate-700">{{ row.code || '-' }}</span>
                </template>
                <template #cell-sku="{ row }">
                    <span class="font-mono text-sm font-semibold text-slate-700">{{ row.sku || '-' }}</span>
                </template>
                <template #cell-parent="{ row }">{{ row.parent?.name || '-' }}</template>
                <template #cell-category="{ row }">{{ row.category?.name || '-' }}</template>
                <template #cell-division="{ row }">{{ row.division?.name || '-' }}</template>
                <template #cell-type="{ row }">
                    {{ row.type === 'goods' ? 'Barang' : row.type === 'service' ? 'Jasa' : row.type || '-' }}
                </template>
                <template #cell-estimated_price="{ row }">{{ rupiah(row.estimated_price) }}</template>
                <template #cell-total_amount="{ row }">{{ rupiah(row.total_amount) }}</template>
                <template #cell-used_amount="{ row }">{{ rupiah(row.used_amount) }}</template>
                <template #actions="{ row }">
                    <div class="flex justify-end gap-2">
                        <button class="btn-secondary btn-sm" @click="openEdit(row)">Ubah</button>
                        <button class="btn-danger btn-sm" @click="remove(row)">Hapus</button>
                    </div>
                </template>
            </DataTable>
        </div>

        <!-- Modal tambah / ubah -->
        <Modal
            :show="showForm"
            :title="`${editingId ? 'Ubah' : 'Tambah'} ${currentTab.label}`"
            @close="showForm = false"
        >
            <div class="space-y-4">
                <div v-for="field in currentTab.fields" :key="field.key">
                    <label class="label">
                        {{ field.label }}<span v-if="field.required" class="text-red-500"> *</span>
                    </label>

                    <select
                        v-if="field.type === 'select'"
                        v-model="form[field.key]"
                        class="input"
                    >
                        <option value="">{{ field.placeholder || '— Pilih —' }}</option>
                        <option
                            v-if="field.choices"
                            v-for="c in field.choices"
                            :key="c.value"
                            :value="c.value"
                        >
                            {{ c.label }}
                        </option>
                        <option
                            v-else-if="field.options"
                            v-for="o in optionList(field.options)"
                            :key="o.id"
                            :value="o.id"
                        >
                            {{ o.name }}
                        </option>
                    </select>

                    <input
                        v-else
                        v-model="form[field.key]"
                        :type="field.type === 'number' ? 'number' : 'text'"
                        :min="field.type === 'number' ? 0 : undefined"
                        class="input"
                        :placeholder="field.placeholder || ''"
                    />
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showForm = false">Batal</button>
                <button class="btn-primary" :disabled="saving" @click="save">
                    {{ saving ? 'Menyimpan…' : 'Simpan' }}
                </button>
            </template>
        </Modal>
    </div>
</template>

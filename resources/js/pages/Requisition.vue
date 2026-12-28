<script setup>
import { ref, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../components/DataTable.vue';
import Modal from '../components/Modal.vue';
import StatusBadge from '../components/StatusBadge.vue';
import ItemEditor from '../components/ItemEditor.vue';
import { rupiah, tanggal, priorityLabel, priorityColor, statusLabel } from '../utils';

const rows = ref([]);
const loading = ref(false);
const page = ref(1);
const lastPage = ref(1);
const statusFilter = ref('');

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get('/requisitions', {
            params: { page: page.value, status: statusFilter.value || '' },
        });
        rows.value = data.data || data;
        lastPage.value = data.last_page || 1;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat data purchase requisition');
    } finally {
        loading.value = false;
    }
};

const goPage = (p) => {
    if (p < 1 || p > lastPage.value) return;
    page.value = p;
    load();
};

const divisions = ref([]);

const loadOptions = async () => {
    try {
        const { data } = await api.get('/divisions', { params: { per_page: 100 } });
        divisions.value = data.data || data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat daftar divisi');
    }
};

const showForm = ref(false);
const saving = ref(false);
const editingId = ref(null);

const emptyForm = () => ({
    title: '',
    division_id: '',
    priority: 'normal',
    needed_at: '',
    notes: '',
    items: [{ name: '', specification: '', quantity: 1, unit: 'unit', unit_price: 0 }],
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
        title: row.title || '',
        division_id: row.division_id || '',
        priority: row.priority || 'normal',
        needed_at: (row.needed_at || '').slice(0, 10),
        notes: row.notes || row.description || '',
        // ItemEditor memakai unit_price, backend memakai estimated_price
        items: (row.items || []).map((i) => ({
            name: i.name || '',
            specification: i.specification || '',
            quantity: Number(i.quantity || 1),
            unit: i.unit || 'unit',
            unit_price: Number(i.unit_price ?? i.estimated_price ?? 0),
        })),
    };
    if (!form.value.items.length) form.value.items = emptyForm().items;
    showForm.value = true;
};

const save = async () => {
    if (!form.value.title || !form.value.division_id) {
        alert('Judul dan divisi wajib diisi.');
        return;
    }
    const items = form.value.items.map((i) => ({
        name: i.name,
        specification: i.specification,
        quantity: i.quantity,
        unit: i.unit,
        estimated_price: i.unit_price,
    }));
    if (!items.some((i) => i.name)) {
        alert('Minimal isi satu item.');
        return;
    }
    saving.value = true;
    try {
        const payload = { ...form.value, items };
        if (editingId.value) {
            await api.put(`/requisitions/${editingId.value}`, payload);
        } else {
            await api.post('/requisitions', payload);
        }
        showForm.value = false;
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menyimpan PR');
    } finally {
        saving.value = false;
    }
};

const remove = async (row) => {
    if (!confirm(`Hapus PR "${row.number || row.title}"?`)) return;
    try {
        await api.delete(`/requisitions/${row.id}`);
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghapus PR');
    }
};

const submit = async (row) => {
    if (!confirm(`Ajukan PR "${row.number || row.title}" ke proses persetujuan?`)) return;
    try {
        await api.post(`/requisitions/${row.id}/submit`);
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal mengajukan PR');
    }
};

const showDetail = ref(false);
const detail = ref(null);

const openDetail = (row) => {
    detail.value = row;
    showDetail.value = true;
};

const showDocs = ref(false);
const docPr = ref(null);
const fileInput = ref(null);
const uploading = ref(false);

const openDocs = (row) => {
    docPr.value = row;
    showDocs.value = true;
};

const pickFile = () => fileInput.value?.click();

const uploadDoc = async (e) => {
    const file = e.target.files?.[0];
    if (!file || !docPr.value) return;
    uploading.value = true;
    try {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('title', file.name);
        const { data } = await api.post(`/requisitions/${docPr.value.id}/documents`, fd);
        docPr.value.documents = [...(docPr.value.documents || []), data];
        const idx = rows.value.findIndex((r) => r.id === docPr.value.id);
        if (idx !== -1) rows.value[idx] = { ...rows.value[idx], documents: docPr.value.documents };
        e.target.value = '';
    } catch (err) {
        alert(err.response?.data?.message || 'Gagal mengunggah dokumen');
    } finally {
        uploading.value = false;
    }
};

const deleteDoc = async (doc) => {
    if (!confirm(`Hapus dokumen "${doc.title || doc.original_name}"?`)) return;
    try {
        await api.delete(`/requisitions/${docPr.value.id}/documents/${doc.id}`);
        docPr.value.documents = (docPr.value.documents || []).filter((d) => d.id !== doc.id);
        const idx = rows.value.findIndex((r) => r.id === docPr.value.id);
        if (idx !== -1) rows.value[idx] = { ...rows.value[idx], documents: docPr.value.documents };
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghapus dokumen');
    }
};

const approvalStatus = (row) => row.approval?.status || row.status;
const totalItems = (row) =>
    (row.items || []).reduce(
        (sum, i) => sum + Number(i.quantity || 0) * Number(i.unit_price ?? i.estimated_price ?? 0),
        0,
    );

const columns = [
    { key: 'number', label: 'Nomor' },
    { key: 'title', label: 'Judul' },
    { key: 'division', label: 'Divisi' },
    { key: 'priority', label: 'Prioritas' },
    { key: 'needed_at', label: 'Dibutuhkan' },
    { key: 'estimated_total', label: 'Estimasi', class: 'text-right' },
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
                <h2 class="text-xl font-bold text-slate-800">Purchase Requisition</h2>
                <p class="text-sm text-slate-500">Permintaan pembelian barang & jasa dari unit kerja.</p>
            </div>
            <button class="btn-primary" @click="openAdd">+ Tambah PR</button>
        </div>

        <!-- Filter -->
        <div class="card mb-4 flex flex-wrap items-end gap-3 p-4">
            <div>
                <label class="label">Status</label>
                <select v-model="statusFilter" class="input w-auto" @change="(page = 1), load()">
                    <option value="">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="pending_approval">Menunggu Approval</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                    <option value="revision">Revisi</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
        </div>

        <!-- Tabel -->
        <div class="card overflow-hidden">
            <DataTable :columns="columns" :rows="rows" :loading="loading" empty="Tidak ada PR.">
                <template #cell-number="{ row }">
                    <span class="font-mono text-sm font-semibold text-slate-700">{{ row.number || '-' }}</span>
                </template>
                <template #cell-title="{ row }">
                    <p class="font-medium text-slate-800">{{ row.title }}</p>
                    <p class="text-xs text-slate-400">{{ row.requester?.name || '-' }}</p>
                </template>
                <template #cell-division="{ row }">{{ row.division?.name || '-' }}</template>
                <template #cell-priority="{ row }">
                    <span class="badge" :class="priorityColor(row.priority)">{{ priorityLabel(row.priority) }}</span>
                </template>
                <template #cell-needed_at="{ row }">{{ tanggal(row.needed_at) }}</template>
                <template #cell-estimated_total="{ row }">
                    <span class="text-slate-700">{{ rupiah(row.estimated_total) }}</span>
                </template>
                <template #cell-status="{ row }">
                    <StatusBadge :status="approvalStatus(row)" />
                </template>
                <template #actions="{ row }">
                    <div class="flex flex-wrap justify-end gap-2">
                        <button class="btn-secondary btn-sm" @click="openDetail(row)">Detail</button>
                        <button
                            v-if="['draft', 'revision'].includes(row.status)"
                            class="btn-success btn-sm"
                            @click="submit(row)"
                        >
                            Ajukan
                        </button>
                        <button class="btn-secondary btn-sm" @click="openDocs(row)">Dokumen</button>
                        <button
                            v-if="['draft', 'revision'].includes(row.status)"
                            class="btn-secondary btn-sm"
                            @click="openEdit(row)"
                        >
                            Ubah
                        </button>
                        <button
                            v-if="['draft', 'rejected', 'cancelled'].includes(row.status)"
                            class="btn-danger btn-sm"
                            @click="remove(row)"
                        >
                            Hapus
                        </button>
                    </div>
                </template>
            </DataTable>

            <div v-if="lastPage > 1" class="flex items-center justify-between border-t border-slate-200 px-4 py-3 text-sm">
                <button class="btn-secondary btn-sm" :disabled="page <= 1" @click="goPage(page - 1)">Sebelumnya</button>
                <span class="text-slate-500">Halaman {{ page }} dari {{ lastPage }}</span>
                <button class="btn-secondary btn-sm" :disabled="page >= lastPage" @click="goPage(page + 1)">Berikutnya</button>
            </div>
        </div>

        <!-- Modal tambah / ubah -->
        <Modal :show="showForm" :title="editingId ? 'Ubah PR' : 'Tambah PR'" wide @close="showForm = false">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">Judul *</label>
                    <input v-model="form.title" class="input" placeholder="Contoh: Pengadaan Printer Ruang HRD" />
                </div>
                <div>
                    <label class="label">Divisi *</label>
                    <select v-model="form.division_id" class="input">
                        <option value="">— Pilih Divisi —</option>
                        <option v-for="d in divisions" :key="d.id" :value="d.id">{{ d.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Prioritas *</label>
                    <select v-model="form.priority" class="input">
                        <option value="urgent">Mendesak</option>
                        <option value="high">Tinggi</option>
                        <option value="normal">Normal</option>
                        <option value="low">Rendah</option>
                    </select>
                </div>
                <div>
                    <label class="label">Dibutuhkan Pada</label>
                    <input v-model="form.needed_at" type="date" class="input" />
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Catatan</label>
                    <textarea v-model="form.notes" class="input" rows="2" placeholder="Catatan tambahan (opsional)"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <ItemEditor v-model="form.items" />
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showForm = false">Batal</button>
                <button class="btn-primary" :disabled="saving" @click="save">
                    {{ saving ? 'Menyimpan…' : 'Simpan' }}
                </button>
            </template>
        </Modal>

        <!-- Modal detail -->
        <Modal :show="showDetail" title="Detail Purchase Requisition" wide @close="showDetail = false">
            <template v-if="detail">
                <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-slate-400">Nomor</p>
                        <p class="font-mono font-semibold text-slate-800">{{ detail.number || '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-slate-400">Status</p>
                        <StatusBadge :status="approvalStatus(detail)" />
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-slate-400">Divisi</p>
                        <p class="text-sm text-slate-700">{{ detail.division?.name || '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-slate-400">Pemohon</p>
                        <p class="text-sm text-slate-700">{{ detail.requester?.name || '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-slate-400">Prioritas</p>
                        <span class="badge" :class="priorityColor(detail.priority)">{{ priorityLabel(detail.priority) }}</span>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-slate-400">Dibutuhkan Pada</p>
                        <p class="text-sm text-slate-700">{{ tanggal(detail.needed_at) }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs uppercase tracking-wide text-slate-400">Judul</p>
                        <p class="text-sm font-medium text-slate-800">{{ detail.title }}</p>
                        <p v-if="detail.notes" class="mt-1 text-sm text-slate-500">{{ detail.notes }}</p>
                    </div>
                </div>

                <!-- Rincian item -->
                <div class="mb-4">
                    <h4 class="mb-2 text-sm font-semibold text-slate-700">Rincian Item</h4>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Barang / Jasa</th>
                                    <th class="text-right">Qty</th>
                                    <th>Satuan</th>
                                    <th class="text-right">Harga</th>
                                    <th class="text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, i) in detail.items" :key="i">
                                    <td>
                                        <p class="font-medium text-slate-800">{{ item.name }}</p>
                                        <p v-if="item.specification" class="text-xs text-slate-400">{{ item.specification }}</p>
                                    </td>
                                    <td class="text-right">{{ item.quantity }}</td>
                                    <td>{{ item.unit }}</td>
                                    <td class="text-right">
                                        {{ rupiah(item.unit_price ?? item.estimated_price) }}
                                    </td>
                                    <td class="text-right font-semibold text-slate-700">
                                        {{
                                            rupiah(
                                                Number(item.quantity || 0) *
                                                    Number(item.unit_price ?? item.estimated_price ?? 0),
                                            )
                                        }}
                                    </td>
                                </tr>
                                <tr v-if="!detail.items?.length">
                                    <td colspan="5" class="py-4 text-center text-slate-400">Tidak ada item.</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="4" class="text-right text-slate-500">Total Estimasi</td>
                                    <td class="text-right font-bold text-slate-800">
                                        {{ rupiah(detail.estimated_total ?? totalItems(detail)) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Info approval -->
                <div>
                    <h4 class="mb-2 text-sm font-semibold text-slate-700">Info Persetujuan</h4>
                    <div v-if="detail.approval" class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm">
                        <div class="flex flex-wrap items-center gap-3">
                            <StatusBadge :status="detail.approval.status" />
                            <span class="text-slate-600">
                                Level saat ini: <strong>{{ detail.approval.current_level }}</strong>
                                dari {{ detail.approval.total_level }}
                            </span>
                            <span class="text-slate-600">Diajukan: {{ tanggal(detail.approval.requested_at) }}</span>
                        </div>
                        <ul v-if="detail.approval.actions?.length" class="mt-2 space-y-1">
                            <li v-for="a in detail.approval.actions" :key="a.id" class="text-xs text-slate-500">
                                Level {{ a.level }} — {{ statusLabel(a.action) }}
                                oleh {{ a.actor?.name || '-' }}
                                <span v-if="a.comment">({{ a.comment }})</span>
                                <span v-if="a.created_at">· {{ tanggal(a.created_at) }}</span>
                            </li>
                        </ul>
                    </div>
                    <p v-else class="text-sm text-slate-400">PR belum diajukan ke proses persetujuan.</p>
                </div>
            </template>
            <template #footer>
                <button class="btn-secondary" @click="showDetail = false">Tutup</button>
            </template>
        </Modal>

        <!-- Modal dokumen -->
        <Modal :show="showDocs" title="Dokumen Pendukung PR" @close="showDocs = false">
            <template v-if="docPr">
                <p class="mb-3 text-sm text-slate-500">
                    Dokumen untuk <strong class="text-slate-700">{{ docPr.number || docPr.title }}</strong>
                </p>

                <input ref="fileInput" type="file" class="hidden" @change="uploadDoc" />
                <button class="btn-secondary mb-4" :disabled="uploading" @click="pickFile">
                    {{ uploading ? 'Mengunggah…' : '+ Pilih File untuk Unggah' }}
                </button>

                <ul class="space-y-2">
                    <li
                        v-for="doc in docPr.documents"
                        :key="doc.id"
                        class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-slate-700">{{ doc.title || doc.original_name }}</p>
                            <p class="text-xs text-slate-400">{{ tanggal(doc.created_at) }}</p>
                        </div>
                        <button class="text-xs font-medium text-red-500 hover:text-red-700" @click="deleteDoc(doc)">
                            Hapus
                        </button>
                    </li>
                    <li v-if="!docPr.documents?.length" class="py-4 text-center text-sm text-slate-400">
                        Belum ada dokumen.
                    </li>
                </ul>
            </template>
            <template #footer>
                <button class="btn-secondary" @click="showDocs = false">Tutup</button>
            </template>
        </Modal>
    </div>
</template>

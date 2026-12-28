<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../components/DataTable.vue';
import Modal from '../components/Modal.vue';
import StatusBadge from '../components/StatusBadge.vue';
import { rupiah, tanggal, statusLabel } from '../utils';

const rows = ref([]);
const loading = ref(false);
const page = ref(1);
const lastPage = ref(1);
const total = ref(0);
const tab = ref('mine'); // mine | all

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get('/approvals', {
            params: { scope: tab.value, page: page.value },
        });
        rows.value = data.data || data;
        lastPage.value = data.last_page || 1;
        total.value = data.total || rows.value.length;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat daftar persetujuan');
    } finally {
        loading.value = false;
    }
};

const switchTab = (t) => {
    tab.value = t;
    page.value = 1;
    load();
};

const goPage = (p) => {
    if (p < 1 || p > lastPage.value) return;
    page.value = p;
    load();
};

const currentLevelName = (row) => {
    const level = (row.workflow?.levels || []).find((l) => Number(l.level) === Number(row.current_level));
    return level?.name || level?.role || `Level ${row.current_level}`;
};

const canDecide = (row) => row.status === 'pending' || row.status === 'in_progress';

const showDecide = ref(false);
const deciding = ref(false);
const decideRow = ref(null);
const decideAction = ref('approve');
const decideNotes = ref('');

const openDecide = (row, action) => {
    decideRow.value = row;
    decideAction.value = action;
    decideNotes.value = '';
    showDecide.value = true;
};

const confirmDecide = async () => {
    const label = decideAction.value === 'approve' ? 'menyetujui' : 'menolak';
    if (!confirm(`Anda yakin akan ${label} "${decideRow.value.subject_label}"?`)) return;
    deciding.value = true;
    try {
        // backend validasi pakai field comment; notes tetap ikut dikirim biar kompatibel
        await api.post(`/approvals/${decideRow.value.id}/decide`, {
            action: decideAction.value,
            comment: decideNotes.value,
            notes: decideNotes.value,
        });
        showDecide.value = false;
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memproses keputusan');
    } finally {
        deciding.value = false;
    }
};

const columns = [
    { key: 'subject_label', label: 'Objek Persetujuan' },
    { key: 'amount', label: 'Nilai', class: 'text-right' },
    { key: 'status', label: 'Status' },
    { key: 'current_level', label: 'Level' },
    { key: 'approver', label: 'Approver Saat Ini' },
    { key: 'requester', label: 'Pemohon' },
    { key: 'requested_at', label: 'Diajukan' },
];

const subTab = ref('workflows'); // workflows | delegations

const workflows = ref([]);
const wfLoading = ref(false);

const showWfForm = ref(false);
const wfSaving = ref(false);
const wfEditingId = ref(null);

const emptyWf = () => ({
    name: '',
    module: 'PR',
    min_amount: 0,
    max_amount: '',
    levels: [{ name: '', role: '' }],
});

const wfForm = ref(emptyWf());

const loadWorkflows = async () => {
    wfLoading.value = true;
    try {
        const { data } = await api.get('/workflows');
        workflows.value = data.data || data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat workflow');
    } finally {
        wfLoading.value = false;
    }
};

const openWfAdd = () => {
    wfEditingId.value = null;
    wfForm.value = emptyWf();
    showWfForm.value = true;
};

const openWfEdit = (wf) => {
    wfEditingId.value = wf.id;
    wfForm.value = {
        name: wf.name || '',
        module: wf.module || 'PR',
        min_amount: Number(wf.min_amount || 0),
        max_amount: wf.max_amount === null || wf.max_amount === undefined ? '' : Number(wf.max_amount),
        levels: (wf.levels || []).map((l) => ({ name: l.name || '', role: l.role || '' })),
    };
    if (!wfForm.value.levels.length) wfForm.value.levels = emptyWf().levels;
    showWfForm.value = true;
};

const addWfLevel = () => wfForm.value.levels.push({ name: '', role: '' });
const removeWfLevel = (i) => {
    if (wfForm.value.levels.length > 1) wfForm.value.levels.splice(i, 1);
};

const saveWf = async () => {
    if (!wfForm.value.name || !wfForm.value.levels.some((l) => l.name)) {
        alert('Nama workflow dan minimal satu level wajib diisi.');
        return;
    }
    wfSaving.value = true;
    try {
        const url = wfEditingId.value ? `/workflows/${wfEditingId.value}` : '/workflows';
        await api.post(url, wfForm.value);
        showWfForm.value = false;
        await loadWorkflows();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menyimpan workflow');
    } finally {
        wfSaving.value = false;
    }
};

const deleteWf = async (wf) => {
    if (!confirm(`Hapus workflow "${wf.name}"?`)) return;
    try {
        await api.delete(`/workflows/${wf.id}`);
        await loadWorkflows();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghapus workflow');
    }
};

const delegations = ref([]);
const dlgLoading = ref(false);
const users = ref([]);

const showDlgForm = ref(false);
const dlgSaving = ref(false);
const dlgEditingId = ref(null);

const emptyDlg = () => ({
    from_user_id: '',
    to_user_id: '',
    module: '',
    start_at: '',
    end_at: '',
    notes: '',
});

const dlgForm = ref(emptyDlg());

const loadDelegations = async () => {
    dlgLoading.value = true;
    try {
        const { data } = await api.get('/delegations');
        delegations.value = data.data || data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat delegasi');
    } finally {
        dlgLoading.value = false;
    }
};

const loadUsers = async () => {
    try {
        const { data } = await api.get('/users', { params: { per_page: 100 } });
        users.value = data.data || data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat daftar pengguna');
    }
};

const openDlgAdd = () => {
    dlgEditingId.value = null;
    dlgForm.value = emptyDlg();
    showDlgForm.value = true;
};

const openDlgEdit = (d) => {
    dlgEditingId.value = d.id;
    dlgForm.value = {
        from_user_id: d.from_user_id || '',
        to_user_id: d.to_user_id || '',
        module: d.module || '',
        start_at: (d.start_at || '').slice(0, 10),
        end_at: (d.end_at || '').slice(0, 10),
        notes: d.notes || '',
    };
    showDlgForm.value = true;
};

const saveDlg = async () => {
    if (!dlgForm.value.from_user_id || !dlgForm.value.to_user_id || !dlgForm.value.start_at || !dlgForm.value.end_at) {
        alert('Dari, ke, tanggal mulai, dan selesai wajib diisi.');
        return;
    }
    dlgSaving.value = true;
    try {
        const url = dlgEditingId.value ? `/delegations/${dlgEditingId.value}` : '/delegations';
        await api.post(url, dlgForm.value);
        showDlgForm.value = false;
        await loadDelegations();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menyimpan delegasi');
    } finally {
        dlgSaving.value = false;
    }
};

const deleteDlg = async (d) => {
    if (!confirm('Hapus delegasi ini?')) return;
    try {
        await api.delete(`/delegations/${d.id}`);
        await loadDelegations();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghapus delegasi');
    }
};

const userName = (id) => users.value.find((u) => Number(u.id) === Number(id))?.name || `#${id}`;

const switchSubTab = (t) => {
    subTab.value = t;
    if (t === 'workflows' && !workflows.value.length) loadWorkflows();
    if (t === 'delegations') {
        loadDelegations();
        if (!users.value.length) loadUsers();
    }
};

const tabClass = (active) =>
    active ? 'border-b-2 border-blue-600 px-4 py-2 text-sm font-semibold text-blue-600' : 'border-b-2 border-transparent px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700';

onMounted(() => {
    load();
    loadWorkflows();
    loadDelegations();
});
</script>

<template>
    <div>
        <!-- Header -->
        <div class="mb-5">
            <h2 class="text-xl font-bold text-slate-800">Approval Management</h2>
            <p class="text-sm text-slate-500">Persetujuan berjenjang, konfigurasi workflow & delegasi.</p>
        </div>

        <!-- Tab utama -->
        <div class="mb-4 flex border-b border-slate-200">
            <button :class="tabClass(tab === 'mine')" @click="switchTab('mine')">
                Menunggu Saya
            </button>
            <button :class="tabClass(tab === 'all')" @click="switchTab('all')">Semua</button>
        </div>

        <!-- Tabel approval -->
        <div class="card overflow-hidden">
            <DataTable :columns="columns" :rows="rows" :loading="loading" empty="Tidak ada persetujuan.">
                <template #cell-subject_label="{ row }">
                    <div>
                        <p class="font-medium text-slate-800">{{ row.subject_label || '-' }}</p>
                        <p class="text-xs uppercase tracking-wide text-slate-400">{{ row.subject_type }}</p>
                    </div>
                </template>
                <template #cell-amount="{ row }">
                    <span class="text-slate-700">{{ rupiah(row.amount) }}</span>
                </template>
                <template #cell-status="{ row }">
                    <StatusBadge :status="row.status" />
                </template>
                <template #cell-current_level="{ row }">
                    <span class="badge bg-slate-100 text-slate-600">
                        {{ row.current_level }} / {{ row.total_level }}
                    </span>
                </template>
                <template #cell-approver="{ row }">
                    <span class="text-sm text-slate-600">{{ currentLevelName(row) }}</span>
                </template>
                <template #cell-requester="{ row }">{{ row.requester?.name || '-' }}</template>
                <template #cell-requested_at="{ row }">
                    <span class="text-sm text-slate-600">{{ tanggal(row.requested_at) }}</span>
                </template>
                <template #actions="{ row }">
                    <div class="flex justify-end gap-2">
                        <button
                            v-if="canDecide(row)"
                            class="btn-success btn-sm"
                            @click="openDecide(row, 'approve')"
                        >
                            Setujui
                        </button>
                        <button
                            v-if="canDecide(row)"
                            class="btn-danger btn-sm"
                            @click="openDecide(row, 'reject')"
                        >
                            Tolak
                        </button>
                        <span v-else class="text-xs text-slate-400">Selesai</span>
                    </div>
                </template>
            </DataTable>

            <div v-if="lastPage > 1" class="flex items-center justify-between border-t border-slate-200 px-4 py-3 text-sm">
                <button class="btn-secondary btn-sm" :disabled="page <= 1" @click="goPage(page - 1)">Sebelumnya</button>
                <span class="text-slate-500">Halaman {{ page }} dari {{ lastPage }} · {{ total }} data</span>
                <button class="btn-secondary btn-sm" :disabled="page >= lastPage" @click="goPage(page + 1)">Berikutnya</button>
            </div>
        </div>

        <div class="mt-6">
            <div class="flex border-b border-slate-200">
                <button :class="tabClass(subTab === 'workflows')" @click="switchSubTab('workflows')">
                    Workflow Persetujuan
                </button>
                <button :class="tabClass(subTab === 'delegations')" @click="switchSubTab('delegations')">
                    Delegasi
                </button>
            </div>

            <!-- Workflow -->
            <div v-if="subTab === 'workflows'" class="mt-4">
                <div class="mb-3 flex justify-end">
                    <button class="btn-primary" @click="openWfAdd">+ Tambah Workflow</button>
                </div>
                <div class="card overflow-hidden">
                    <DataTable
                        :columns="[
                            { key: 'name', label: 'Nama' },
                            { key: 'module', label: 'Modul' },
                            { key: 'min_amount', label: 'Nilai Minimum', class: 'text-right' },
                            { key: 'max_amount', label: 'Nilai Maksimum', class: 'text-right' },
                            { key: 'levels', label: 'Level' },
                        ]"
                        :rows="workflows"
                        :loading="wfLoading"
                        empty="Belum ada workflow."
                    >
                        <template #cell-min_amount="{ row }">{{ rupiah(row.min_amount) }}</template>
                        <template #cell-max_amount="{ row }">
                            {{ row.max_amount === null || row.max_amount === undefined ? 'Tanpa batas' : rupiah(row.max_amount) }}
                        </template>
                        <template #cell-levels="{ row }">
                            <ol class="space-y-0.5">
                                <li v-for="l in (row.levels || []).sort((a, b) => a.level - b.level)" :key="l.id" class="text-sm text-slate-600">
                                    {{ l.level }}. {{ l.name }}
                                    <span v-if="l.role" class="text-xs text-slate-400">({{ l.role }})</span>
                                </li>
                            </ol>
                        </template>
                        <template #actions="{ row }">
                            <div class="flex justify-end gap-2">
                                <button class="btn-secondary btn-sm" @click="openWfEdit(row)">Ubah</button>
                                <button class="btn-danger btn-sm" @click="deleteWf(row)">Hapus</button>
                            </div>
                        </template>
                    </DataTable>
                </div>
            </div>

            <!-- Delegasi -->
            <div v-if="subTab === 'delegations'" class="mt-4">
                <div class="mb-3 flex justify-end">
                    <button class="btn-primary" @click="openDlgAdd">+ Tambah Delegasi</button>
                </div>
                <div class="card overflow-hidden">
                    <DataTable
                        :columns="[
                            { key: 'from', label: 'Dari' },
                            { key: 'to', label: 'Ke' },
                            { key: 'module', label: 'Modul' },
                            { key: 'period', label: 'Periode' },
                            { key: 'is_active', label: 'Status' },
                        ]"
                        :rows="delegations"
                        :loading="dlgLoading"
                        empty="Belum ada delegasi."
                    >
                        <template #cell-from="{ row }">{{ row.fromUser?.name || userName(row.from_user_id) }}</template>
                        <template #cell-to="{ row }">{{ row.toUser?.name || userName(row.to_user_id) }}</template>
                        <template #cell-module="{ row }">{{ row.module || 'Semua modul' }}</template>
                        <template #cell-period="{ row }">
                            <span class="text-sm text-slate-600">{{ tanggal(row.start_at) }} — {{ tanggal(row.end_at) }}</span>
                        </template>
                        <template #cell-is_active="{ row }">
                            <span class="badge" :class="row.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'">
                                {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </template>
                        <template #actions="{ row }">
                            <div class="flex justify-end gap-2">
                                <button class="btn-secondary btn-sm" @click="openDlgEdit(row)">Ubah</button>
                                <button class="btn-danger btn-sm" @click="deleteDlg(row)">Hapus</button>
                            </div>
                        </template>
                    </DataTable>
                </div>
            </div>
        </div>

        <!-- Modal keputusan -->
        <Modal
            :show="showDecide"
            :title="decideAction === 'approve' ? 'Setujui Persetujuan' : 'Tolak Persetujuan'"
            @close="showDecide = false"
        >
            <template v-if="decideRow">
                <p class="mb-1 text-sm text-slate-600">
                    Objek: <strong class="text-slate-800">{{ decideRow.subject_label }}</strong>
                </p>
                <p class="mb-4 text-sm text-slate-600">Nilai: <strong>{{ rupiah(decideRow.amount) }}</strong></p>
                <label class="label">Catatan (opsional)</label>
                <textarea
                    v-model="decideNotes"
                    class="input"
                    rows="3"
                    :placeholder="decideAction === 'approve' ? 'Catatan persetujuan…' : 'Alasan penolakan…'"
                ></textarea>
            </template>
            <template #footer>
                <button class="btn-secondary" @click="showDecide = false">Batal</button>
                <button
                    :class="decideAction === 'approve' ? 'btn-success' : 'btn-danger'"
                    :disabled="deciding"
                    @click="confirmDecide"
                >
                    {{ deciding ? 'Memproses…' : 'Ya, ' + (decideAction === 'approve' ? 'Setujui' : 'Tolak') }}
                </button>
            </template>
        </Modal>

        <!-- Modal workflow -->
        <Modal :show="showWfForm" :title="wfEditingId ? 'Ubah Workflow' : 'Tambah Workflow'" wide @close="showWfForm = false">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Nama Workflow *</label>
                    <input v-model="wfForm.name" class="input" placeholder="Contoh: Approval PR Kecil" />
                </div>
                <div>
                    <label class="label">Modul *</label>
                    <select v-model="wfForm.module" class="input">
                        <option value="PR">Purchase Requisition</option>
                        <option value="PO">Purchase Order</option>
                        <option value="TENDER">Tender</option>
                        <option value="RFQ">RFQ</option>
                        <option value="INVOICE">Invoice</option>
                        <option value="CONTRACT">Kontrak</option>
                    </select>
                </div>
                <div>
                    <label class="label">Nilai Minimum *</label>
                    <input v-model.number="wfForm.min_amount" type="number" min="0" class="input" />
                </div>
                <div>
                    <label class="label">Nilai Maksimum (kosongkan = tanpa batas)</label>
                    <input v-model.number="wfForm.max_amount" type="number" min="0" class="input" />
                </div>
                <div class="sm:col-span-2">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="label mb-0">Level Persetujuan *</span>
                        <button type="button" class="btn-secondary btn-sm" @click="addWfLevel">+ Tambah Level</button>
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="(lvl, i) in wfForm.levels"
                            :key="i"
                            class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2"
                        >
                            <span class="w-6 text-center text-sm font-bold text-slate-500">{{ i + 1 }}</span>
                            <input v-model="lvl.name" class="input" placeholder="Nama level (mis. Kepala Divisi)" />
                            <input v-model="lvl.role" class="input" placeholder="Role (opsional)" />
                            <button
                                v-if="wfForm.levels.length > 1"
                                type="button"
                                class="text-xs font-medium text-red-500 hover:text-red-700"
                                @click="removeWfLevel(i)"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showWfForm = false">Batal</button>
                <button class="btn-primary" :disabled="wfSaving" @click="saveWf">
                    {{ wfSaving ? 'Menyimpan…' : 'Simpan' }}
                </button>
            </template>
        </Modal>

        <!-- Modal delegasi -->
        <Modal :show="showDlgForm" :title="dlgEditingId ? 'Ubah Delegasi' : 'Tambah Delegasi'" @close="showDlgForm = false">
            <div class="grid grid-cols-1 gap-4">
                <div>
                    <label class="label">Dari Pengguna *</label>
                    <select v-model="dlgForm.from_user_id" class="input">
                        <option value="">— Pilih Pengguna —</option>
                        <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Ke Pengguna *</label>
                    <select v-model="dlgForm.to_user_id" class="input">
                        <option value="">— Pilih Pengguna —</option>
                        <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Modul (kosongkan untuk semua)</label>
                    <input v-model="dlgForm.module" class="input" placeholder="mis. PR, PO, TENDER" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Mulai *</label>
                        <input v-model="dlgForm.start_at" type="date" class="input" />
                    </div>
                    <div>
                        <label class="label">Selesai *</label>
                        <input v-model="dlgForm.end_at" type="date" class="input" />
                    </div>
                </div>
                <div>
                    <label class="label">Catatan</label>
                    <textarea v-model="dlgForm.notes" class="input" rows="2"></textarea>
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showDlgForm = false">Batal</button>
                <button class="btn-primary" :disabled="dlgSaving" @click="saveDlg">
                    {{ dlgSaving ? 'Menyimpan…' : 'Simpan' }}
                </button>
            </template>
        </Modal>
    </div>
</template>

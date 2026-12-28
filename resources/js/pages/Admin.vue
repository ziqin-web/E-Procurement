<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../components/DataTable.vue';
import Modal from '../components/Modal.vue';
import StatCard from '../components/StatCard.vue';
import { rupiah, tanggal } from '../utils';

const tab = ref('settings'); // settings | roles | organization | templates | audit | backup

const tabClass = (active) =>
    active
        ? 'border-b-2 border-blue-600 px-4 py-2 text-sm font-semibold text-blue-600'
        : 'border-b-2 border-transparent px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700';

// 1. Pengaturan sistem
const settings = ref([]);
const settingsLoading = ref(false);
const settingsSaving = ref(false);

const loadSettings = async () => {
    settingsLoading.value = true;
    try {
        const { data } = await api.get('/admin/settings');
        settings.value = data.data || data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat pengaturan');
    } finally {
        settingsLoading.value = false;
    }
};

const settingGroups = computed(() => {
    const map = new Map();
    settings.value.forEach((s) => {
        const g = s.group || 'Umum';
        if (!map.has(g)) map.set(g, []);
        map.get(g).push(s);
    });
    return Array.from(map.entries());
});

const saveSettings = async () => {
    settingsSaving.value = true;
    try {
        const { data } = await api.post('/admin/settings', {
            settings: settings.value.map((s) => ({
                key: s.key,
                value: s.type === 'boolean' ? (s.value ? '1' : '0') : s.value,
                type: s.type,
                group: s.group,
                label: s.label,
            })),
        });
        settings.value = data.data || data;
        alert('Pengaturan tersimpan.');
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menyimpan pengaturan');
    } finally {
        settingsSaving.value = false;
    }
};

// 2. Role & Permission
const roles = ref([]);
const permissions = ref({}); // { group: [permission] }
const rolesLoading = ref(false);

const showRoleForm = ref(false);
const roleSaving = ref(false);
const roleForm = ref({ name: '', permissions: [] });

const loadRoles = async () => {
    rolesLoading.value = true;
    try {
        const [r, p] = await Promise.all([api.get('/admin/roles'), api.get('/admin/permissions')]);
        roles.value = r.data.data || r.data;
        permissions.value = p.data.data || p.data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat role & permission');
    } finally {
        rolesLoading.value = false;
    }
};

const permissionGroups = computed(() => Object.entries(permissions.value));

const openRoleAdd = () => {
    roleForm.value = { name: '', permissions: [] };
    showRoleForm.value = true;
};

const openRoleEdit = (role) => {
    roleForm.value = {
        name: role.name,
        permissions: (role.permissions || []).map((p) => p.name),
    };
    showRoleForm.value = true;
};

const togglePermission = (name) => {
    const list = roleForm.value.permissions;
    roleForm.value.permissions = list.includes(name)
        ? list.filter((p) => p !== name)
        : [...list, name];
};

const saveRole = async () => {
    if (!roleForm.value.name) {
        alert('Nama role wajib diisi.');
        return;
    }
    roleSaving.value = true;
    try {
        await api.post(`/admin/roles/${encodeURIComponent(roleForm.value.name)}`, {
            name: roleForm.value.name,
            permissions: roleForm.value.permissions,
        });
        showRoleForm.value = false;
        await loadRoles();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menyimpan role');
    } finally {
        roleSaving.value = false;
    }
};

const deleteRole = async (role) => {
    if (!confirm(`Hapus role "${role.name}"?`)) return;
    try {
        await api.delete(`/admin/roles/${encodeURIComponent(role.name)}`);
        await loadRoles();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menghapus role');
    }
};

// 3. Organisasi
const org = ref(null);
const orgLoading = ref(false);

const loadOrg = async () => {
    orgLoading.value = true;
    try {
        const { data } = await api.get('/admin/organization');
        org.value = data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat struktur organisasi');
    } finally {
        orgLoading.value = false;
    }
};

// 4. Template Dokumen
const templates = ref([]);
const tmplLoading = ref(false);

const showTmplForm = ref(false);
const tmplSaving = ref(false);
const tmplEditingId = ref(null);
const tmplForm = ref({ code: '', name: '', type: 'pdf', body: '', is_active: true });

const loadTemplates = async () => {
    tmplLoading.value = true;
    try {
        const { data } = await api.get('/admin/templates');
        templates.value = data.data || data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat template dokumen');
    } finally {
        tmplLoading.value = false;
    }
};

const openTmplAdd = () => {
    tmplEditingId.value = null;
    tmplForm.value = { code: '', name: '', type: 'pdf', body: '', is_active: true };
    showTmplForm.value = true;
};

const openTmplEdit = (t) => {
    tmplEditingId.value = t.id;
    tmplForm.value = {
        code: t.code || '',
        name: t.name || '',
        type: t.type || 'pdf',
        body: t.body || '',
        is_active: !!t.is_active,
    };
    showTmplForm.value = true;
};

const saveTmpl = async () => {
    if (!tmplForm.value.code || !tmplForm.value.name) {
        alert('Kode dan nama template wajib diisi.');
        return;
    }
    tmplSaving.value = true;
    try {
        const url = tmplEditingId.value
            ? `/admin/templates/${tmplEditingId.value}`
            : '/admin/templates';
        await api.post(url, tmplForm.value);
        showTmplForm.value = false;
        await loadTemplates();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menyimpan template');
    } finally {
        tmplSaving.value = false;
    }
};

// 5. Audit Log
const logs = ref([]);
const logsLoading = ref(false);
const logPage = ref(1);
const logLastPage = ref(1);
const logTotal = ref(0);
const users = ref([]);

const logFilter = ref({ action: '', user_id: '', from: '', to: '', q: '' });

const loadLogs = async () => {
    logsLoading.value = true;
    try {
        const { data } = await api.get('/admin/audit-logs', {
            params: {
                page: logPage.value,
                action: logFilter.value.action || '',
                user_id: logFilter.value.user_id || '',
                from: logFilter.value.from || '',
                to: logFilter.value.to || '',
                q: logFilter.value.q || '',
            },
        });
        logs.value = data.data || data;
        logLastPage.value = data.last_page || 1;
        logTotal.value = data.total || logs.value.length;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat audit log');
    } finally {
        logsLoading.value = false;
    }
};

const goLogPage = (p) => {
    if (p < 1 || p > logLastPage.value) return;
    logPage.value = p;
    loadLogs();
};

const searchLogs = () => {
    logPage.value = 1;
    loadLogs();
};

const loadUsers = async () => {
    try {
        const { data } = await api.get('/users', { params: { per_page: 100 } });
        users.value = data.data || data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat daftar pengguna');
    }
};

const userName = (id) => users.value.find((u) => Number(u.id) === Number(id))?.name || `#${id}`;

// 6. Backup
const backupStatus = ref(null);
const backupLoading = ref(false);
const backupRunning = ref(false);

const loadBackup = async () => {
    backupLoading.value = true;
    try {
        const { data } = await api.get('/admin/backup');
        backupStatus.value = data;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat status backup');
    } finally {
        backupLoading.value = false;
    }
};

const runBackup = async () => {
    if (!confirm('Buat backup database sekarang? File SQL akan diunduh.')) return;
    backupRunning.value = true;
    try {
        const res = await api.post('/admin/backup', {}, { responseType: 'blob' });
        const url = URL.createObjectURL(res.data);
        const a = document.createElement('a');
        a.href = url;
        a.download = `backup-${new Date().toISOString().slice(0, 19).replace(/[:T]/g, '-')}.sql`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
        await loadBackup();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal membuat backup');
    } finally {
        backupRunning.value = false;
    }
};

// Pindah tab → muat data sesuai kebutuhan
const switchTab = (t) => {
    tab.value = t;
    if (t === 'settings' && !settings.value.length) loadSettings();
    if (t === 'roles' && !roles.value.length) loadRoles();
    if (t === 'organization' && !org.value) loadOrg();
    if (t === 'templates' && !templates.value.length) loadTemplates();
    if (t === 'audit' && !logs.value.length) {
        loadLogs();
        if (!users.value.length) loadUsers();
    }
    if (t === 'backup' && !backupStatus.value) loadBackup();
};

const actionColor = (a) =>
    ({
        created: 'bg-emerald-100 text-emerald-700',
        updated: 'bg-sky-100 text-sky-700',
        deleted: 'bg-red-100 text-red-700',
        submitted: 'bg-amber-100 text-amber-700',
        backup: 'bg-purple-100 text-purple-700',
    }[a] || 'bg-slate-100 text-slate-600');

const bytes = (n) => {
    if (!n && n !== 0) return '-';
    const units = ['B', 'KB', 'MB', 'GB'];
    let i = 0;
    let v = Number(n);
    while (v >= 1024 && i < units.length - 1) {
        v /= 1024;
        i++;
    }
    return `${v.toFixed(1)} ${units[i]}`;
};

onMounted(() => loadSettings());
</script>

<template>
    <div>
        <!-- Header -->
        <div class="mb-5">
            <h2 class="text-xl font-bold text-slate-800">System Administration</h2>
            <p class="text-sm text-slate-500">Pengaturan, hak akses, organisasi, template, audit & backup.</p>
        </div>

        <!-- Tab -->
        <div class="mb-4 flex flex-wrap border-b border-slate-200">
            <button :class="tabClass(tab === 'settings')" @click="switchTab('settings')">Pengaturan</button>
            <button :class="tabClass(tab === 'roles')" @click="switchTab('roles')">Role &amp; Permission</button>
            <button :class="tabClass(tab === 'organization')" @click="switchTab('organization')">Organisasi</button>
            <button :class="tabClass(tab === 'templates')" @click="switchTab('templates')">Template Dokumen</button>
            <button :class="tabClass(tab === 'audit')" @click="switchTab('audit')">Audit Log</button>
            <button :class="tabClass(tab === 'backup')" @click="switchTab('backup')">Backup</button>
        </div>

        <!-- Pengaturan -->
        <template v-if="tab === 'settings'">
            <div v-if="settingsLoading" class="card p-10 text-center text-slate-400">Memuat pengaturan…</div>
            <div v-else class="space-y-5">
                <div v-for="[group, items] in settingGroups" :key="group" class="card p-5">
                    <h3 class="mb-4 font-semibold text-slate-800">{{ group }}</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div v-for="s in items" :key="s.key">
                            <label class="label">{{ s.label || s.key }}</label>

                            <input
                                v-if="s.type === 'boolean'"
                                type="checkbox"
                                v-model="s.value"
                                class="h-5 w-5 rounded border-slate-300 text-blue-600"
                            />
                            <input
                                v-else-if="s.type === 'number'"
                                v-model.number="s.value"
                                type="number"
                                class="input"
                            />
                            <textarea
                                v-else-if="s.type === 'json'"
                                v-model="s.value"
                                class="input"
                                rows="2"
                            ></textarea>
                            <input v-else v-model="s.value" class="input" />

                            <p class="mt-0.5 text-xs text-slate-400">{{ s.key }}</p>
                        </div>
                    </div>
                </div>

                <div v-if="!settingGroups.length" class="card p-10 text-center text-slate-400">
                    Belum ada pengaturan.
                </div>

                <div class="flex justify-end">
                    <button class="btn-primary" :disabled="settingsSaving" @click="saveSettings">
                        {{ settingsSaving ? 'Menyimpan…' : 'Simpan Semua Pengaturan' }}
                    </button>
                </div>
            </div>
        </template>

        <!-- Role & Permission -->
        <template v-if="tab === 'roles'">
            <div class="mb-3 flex justify-end">
                <button class="btn-primary" @click="openRoleAdd">+ Tambah Role</button>
            </div>
            <div class="card overflow-hidden">
                <DataTable
                    :columns="[
                        { key: 'name', label: 'Nama Role' },
                        { key: 'permissions', label: 'Permission' },
                        { key: 'guard_name', label: 'Guard' },
                    ]"
                    :rows="roles"
                    :loading="rolesLoading"
                    empty="Belum ada role."
                >
                    <template #cell-name="{ row }">
                        <span class="font-medium text-slate-800">{{ row.name }}</span>
                    </template>
                    <template #cell-permissions="{ row }">
                        <div class="flex flex-wrap gap-1">
                            <span
                                v-for="p in (row.permissions || []).slice(0, 6)"
                                :key="p.id"
                                class="badge bg-slate-100 text-slate-600"
                            >{{ p.name }}</span>
                            <span v-if="(row.permissions || []).length > 6" class="text-xs text-slate-400">
                                +{{ row.permissions.length - 6 }} lainnya
                            </span>
                            <span v-if="!row.permissions?.length" class="text-xs text-slate-400">Tidak ada</span>
                        </div>
                    </template>
                    <template #actions="{ row }">
                        <div class="flex justify-end gap-2">
                            <button class="btn-secondary btn-sm" @click="openRoleEdit(row)">Ubah</button>
                            <button class="btn-danger btn-sm" @click="deleteRole(row)">Hapus</button>
                        </div>
                    </template>
                </DataTable>
            </div>
        </template>

        <!-- Organisasi -->
        <template v-if="tab === 'organization'">
            <div v-if="orgLoading" class="card p-10 text-center text-slate-400">Memuat organisasi…</div>
            <template v-else-if="org">
                <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <StatCard label="Total Pengguna" :value="org.users_count" accent="bg-blue-500" />
                    <StatCard label="Jumlah Divisi" :value="org.divisions?.length || 0" accent="bg-indigo-500" />
                    <StatCard label="Jumlah Role" :value="org.roles?.length || 0" accent="bg-emerald-500" />
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <div class="card overflow-hidden">
                        <div class="border-b border-slate-200 px-5 py-4">
                            <h3 class="font-semibold text-slate-800">Struktur Divisi</h3>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            <li v-for="d in org.divisions" :key="d.id" class="flex items-center justify-between px-5 py-3">
                                <div>
                                    <p class="text-sm font-medium text-slate-800">
                                        <span class="font-mono text-xs text-slate-400">{{ d.code }}</span>
                                        {{ d.name }}
                                    </p>
                                    <p class="text-xs text-slate-400">
                                        Kepala: {{ d.head?.name || '-' }}
                                    </p>
                                </div>
                                <span class="badge bg-slate-100 text-slate-600">
                                    {{ d.users?.length || 0 }} pengguna
                                </span>
                            </li>
                            <li v-if="!org.divisions?.length" class="px-5 py-4 text-sm text-slate-400">
                                Belum ada divisi.
                            </li>
                        </ul>
                    </div>

                    <div class="card overflow-hidden">
                        <div class="border-b border-slate-200 px-5 py-4">
                            <h3 class="font-semibold text-slate-800">Role &amp; Jumlah Pengguna</h3>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            <li v-for="r in org.roles" :key="r.id" class="flex items-center justify-between px-5 py-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-slate-800">{{ r.name }}</p>
                                    <p class="truncate text-xs text-slate-400">
                                        {{ (r.permissions || []).length }} permission
                                    </p>
                                </div>
                                <span class="badge bg-emerald-100 text-emerald-700">
                                    {{ r.users_count }} pengguna
                                </span>
                            </li>
                            <li v-if="!org.roles?.length" class="px-5 py-4 text-sm text-slate-400">
                                Belum ada role.
                            </li>
                        </ul>
                    </div>
                </div>
            </template>
        </template>

        <!-- Template Dokumen -->
        <template v-if="tab === 'templates'">
            <div class="mb-3 flex justify-end">
                <button class="btn-primary" @click="openTmplAdd">+ Tambah Template</button>
            </div>
            <div class="card overflow-hidden">
                <DataTable
                    :columns="[
                        { key: 'code', label: 'Kode' },
                        { key: 'name', label: 'Nama' },
                        { key: 'type', label: 'Tipe' },
                        { key: 'is_active', label: 'Status' },
                    ]"
                    :rows="templates"
                    :loading="tmplLoading"
                    empty="Belum ada template dokumen."
                >
                    <template #cell-code="{ row }">
                        <span class="font-mono text-sm font-semibold text-slate-700">{{ row.code }}</span>
                    </template>
                    <template #cell-type="{ row }">
                        <span class="badge bg-slate-100 text-slate-600 uppercase">{{ row.type || '-' }}</span>
                    </template>
                    <template #cell-is_active="{ row }">
                        <span
                            class="badge"
                            :class="row.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                        >
                            {{ row.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </template>
                    <template #actions="{ row }">
                        <div class="flex justify-end">
                            <button class="btn-secondary btn-sm" @click="openTmplEdit(row)">Ubah</button>
                        </div>
                    </template>
                </DataTable>
            </div>
        </template>

        <!-- Audit Log -->
        <template v-if="tab === 'audit'">
            <div class="card mb-4 flex flex-wrap items-end gap-3 p-4">
                <div>
                    <label class="label">Aksi</label>
                    <select v-model="logFilter.action" class="input w-auto" @change="searchLogs">
                        <option value="">Semua Aksi</option>
                        <option value="created">Dibuat</option>
                        <option value="updated">Diubah</option>
                        <option value="deleted">Dihapus</option>
                        <option value="submitted">Diajukan</option>
                        <option value="backup">Backup</option>
                    </select>
                </div>
                <div>
                    <label class="label">Pengguna</label>
                    <select v-model="logFilter.user_id" class="input w-auto" @change="searchLogs">
                        <option value="">Semua Pengguna</option>
                        <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Dari Tanggal</label>
                    <input v-model="logFilter.from" type="date" class="input" @change="searchLogs" />
                </div>
                <div>
                    <label class="label">Sampai Tanggal</label>
                    <input v-model="logFilter.to" type="date" class="input" @change="searchLogs" />
                </div>
                <div class="grow">
                    <label class="label">Cari</label>
                    <input
                        v-model="logFilter.q"
                        class="input"
                        placeholder="Deskripsi / objek…"
                        @keyup.enter="searchLogs"
                    />
                </div>
                <button class="btn-secondary" @click="searchLogs">Cari</button>
            </div>

            <div class="card overflow-hidden">
                <DataTable
                    :columns="[
                        { key: 'created_at', label: 'Waktu' },
                        { key: 'user', label: 'Pengguna' },
                        { key: 'action', label: 'Aksi' },
                        { key: 'description', label: 'Keterangan' },
                        { key: 'subject', label: 'Objek' },
                    ]"
                    :rows="logs"
                    :loading="logsLoading"
                    empty="Tidak ada log."
                >
                    <template #cell-created_at="{ row }">
                        <span class="text-sm text-slate-600">{{ tanggal(row.created_at) }}</span>
                    </template>
                    <template #cell-user="{ row }">
                        {{ row.user?.name || userName(row.user_id) || 'Sistem' }}
                    </template>
                    <template #cell-action="{ row }">
                        <span class="badge" :class="actionColor(row.action)">{{ row.action }}</span>
                    </template>
                    <template #cell-description="{ row }">
                        <span class="text-sm text-slate-700">{{ row.description || '-' }}</span>
                    </template>
                    <template #cell-subject="{ row }">
                        <span class="text-sm text-slate-500">
                            {{ row.subject_label || row.subject_type || '-' }}
                        </span>
                    </template>
                </DataTable>

                <div v-if="logLastPage > 1" class="flex items-center justify-between border-t border-slate-200 px-4 py-3 text-sm">
                    <button class="btn-secondary btn-sm" :disabled="logPage <= 1" @click="goLogPage(logPage - 1)">
                        Sebelumnya
                    </button>
                    <span class="text-slate-500">
                        Halaman {{ logPage }} dari {{ logLastPage }} · {{ logTotal }} data
                    </span>
                    <button class="btn-secondary btn-sm" :disabled="logPage >= logLastPage" @click="goLogPage(logPage + 1)">
                        Berikutnya
                    </button>
                </div>
            </div>
        </template>

        <!-- Backup -->
        <template v-if="tab === 'backup'">
            <div v-if="backupLoading" class="card p-10 text-center text-slate-400">Memuat status backup…</div>
            <template v-else-if="backupStatus">
                <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <StatCard
                        label="Database"
                        :value="backupStatus.database || '-'"
                        sub="Basis data aktif"
                        accent="bg-blue-500"
                    />
                    <StatCard
                        label="Total Tabel"
                        :value="backupStatus.tables"
                        :sub="`${backupStatus.rows} baris data`"
                        accent="bg-indigo-500"
                    />
                    <StatCard
                        label="Storage Terpakai"
                        :value="bytes(backupStatus.storage_used)"
                        accent="bg-amber-500"
                    />
                </div>

                <div class="card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-slate-800">Backup Database</h3>
                            <p class="text-sm text-slate-500">
                                Terakhir backup:
                                <strong>{{ backupStatus.last_backup ? tanggal(backupStatus.last_backup) : 'Belum pernah' }}</strong>
                            </p>
                        </div>
                        <button class="btn-primary" :disabled="backupRunning" @click="runBackup">
                            {{ backupRunning ? 'Membuat Backup…' : 'Buat Backup &amp; Unduh' }}
                        </button>
                    </div>

                    <div v-if="backupStatus.row_counts" class="mt-4">
                        <h4 class="mb-2 text-sm font-semibold text-slate-700">Jumlah Baris per Tabel</h4>
                        <div class="flex flex-wrap gap-1.5">
                            <span
                                v-for="(count, table) in backupStatus.row_counts"
                                :key="table"
                                class="badge bg-slate-100 text-slate-600"
                            >
                                {{ table }}: {{ count ?? '-' }}
                            </span>
                        </div>
                    </div>
                </div>
            </template>
        </template>

        <!-- Modal Role -->
        <Modal :show="showRoleForm" title="Form Role & Permission" wide @close="showRoleForm = false">
            <div class="space-y-4">
                <div>
                    <label class="label">Nama Role *</label>
                    <input v-model="roleForm.name" class="input" placeholder="mis. kepala_divisi" />
                </div>
                <div>
                    <span class="label">Permission</span>
                    <div class="space-y-3">
                        <div v-for="[group, perms] in permissionGroups" :key="group">
                            <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ group }}
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <label
                                    v-for="p in perms"
                                    :key="p.id || p.name"
                                    class="flex cursor-pointer items-center gap-1.5 rounded-md border border-slate-200 px-2 py-1 text-sm text-slate-600 hover:bg-slate-50"
                                >
                                    <input
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-slate-300 text-blue-600"
                                        :checked="roleForm.permissions.includes(p.name)"
                                        @change="togglePermission(p.name)"
                                    />
                                    {{ p.name }}
                                </label>
                            </div>
                        </div>
                        <p v-if="!permissionGroups.length" class="text-sm text-slate-400">
                            Tidak ada permission tersedia.
                        </p>
                    </div>
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showRoleForm = false">Batal</button>
                <button class="btn-primary" :disabled="roleSaving" @click="saveRole">
                    {{ roleSaving ? 'Menyimpan…' : 'Simpan Role' }}
                </button>
            </template>
        </Modal>

        <!-- Modal Template -->
        <Modal :show="showTmplForm" :title="tmplEditingId ? 'Ubah Template' : 'Tambah Template'" wide @close="showTmplForm = false">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Kode *</label>
                    <input v-model="tmplForm.code" class="input" placeholder="mis. PO-STD" />
                </div>
                <div>
                    <label class="label">Nama *</label>
                    <input v-model="tmplForm.name" class="input" placeholder="mis. Template PO Standar" />
                </div>
                <div>
                    <label class="label">Tipe</label>
                    <select v-model="tmplForm.type" class="input">
                        <option value="pdf">PDF</option>
                        <option value="excel">Excel</option>
                        <option value="word">Word</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input v-model="tmplForm.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-blue-600" />
                        Template aktif
                    </label>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Isi Template / Konten</label>
                    <textarea v-model="tmplForm.body" class="input" rows="6" placeholder="Isi template…"></textarea>
                </div>
            </div>
            <template #footer>
                <button class="btn-secondary" @click="showTmplForm = false">Batal</button>
                <button class="btn-primary" :disabled="tmplSaving" @click="saveTmpl">
                    {{ tmplSaving ? 'Menyimpan…' : 'Simpan' }}
                </button>
            </template>
        </Modal>
    </div>
</template>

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

const selected = ref(null);
const showDetail = ref(false);

const columns = [
    { key: 'number', label: 'No. Kontrak' },
    { key: 'title', label: 'Judul' },
    { key: 'value', label: 'Nilai', class: 'text-right' },
    { key: 'start_date', label: 'Mulai' },
    { key: 'end_date', label: 'Selesai' },
    { key: 'status', label: 'Status' },
];

const milestoneStatuses = {
    pending: 'Menunggu',
    ready: 'Siap Dibayar',
    invoiced: 'Sudah Invoice',
    paid: 'Lunas',
    overdue: 'Jatuh Tempo',
    cancelled: 'Dibatalkan',
};

const addendumStatuses = {
    draft: 'Draft',
    active: 'Aktif',
    approved: 'Disetujui',
    rejected: 'Ditolak',
};

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get('/portal/contracts', { params: { page: page.value } });
        rows.value = data.data || [];
        lastPage.value = data.last_page || 1;
        page.value = data.current_page || page.value;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat data kontrak.');
    } finally {
        loading.value = false;
    }
};

const goTo = (p) => {
    if (p >= 1 && p <= lastPage.value && p !== page.value) {
        page.value = p;
        load();
    }
};

const openDetail = (row) => {
    selected.value = row;
    showDetail.value = true;
};

onMounted(load);
</script>

<template>
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Kontrak</h1>
                <p class="text-sm text-slate-500">Daftar kontrak kerja sama antara perusahaan Anda dengan panitia.</p>
            </div>
            <button class="btn-secondary" :disabled="loading" @click="load">Muat Ulang</button>
        </div>

        <section class="card overflow-hidden">
            <DataTable
                :columns="columns"
                :rows="rows"
                :loading="loading"
                empty="Belum ada kontrak."
                @row-click="openDetail"
            >
                <template #cell-value="{ row }">
                    <span class="whitespace-nowrap">{{ rupiah(row.value) }}</span>
                </template>
                <template #cell-start_date="{ row }">
                    <span class="whitespace-nowrap">{{ tanggal(row.start_date) }}</span>
                </template>
                <template #cell-end_date="{ row }">
                    <span class="whitespace-nowrap">{{ tanggal(row.end_date) }}</span>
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

        <!-- Modal detail -->
        <Modal :show="showDetail" title="Detail Kontrak" wide @close="showDetail = false">
            <template v-if="selected">
                <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="label">Nomor Kontrak</p>
                        <p class="text-sm font-medium text-slate-800">{{ selected.number }}</p>
                    </div>
                    <div>
                        <p class="label">Judul</p>
                        <p class="text-sm text-slate-800">{{ selected.title }}</p>
                    </div>
                    <div>
                        <p class="label">Status</p>
                        <StatusBadge :status="selected.status" />
                    </div>
                    <div>
                        <p class="label">Nilai Kontrak</p>
                        <p class="text-sm font-semibold text-slate-800">{{ rupiah(selected.value) }}</p>
                    </div>
                    <div>
                        <p class="label">Mulai</p>
                        <p class="text-sm text-slate-800">{{ tanggal(selected.start_date) }}</p>
                    </div>
                    <div>
                        <p class="label">Selesai</p>
                        <p class="text-sm text-slate-800">{{ tanggal(selected.end_date) }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="label">Ketentuan Pembayaran</p>
                        <p class="text-sm text-slate-800">{{ selected.payment_terms || '-' }}</p>
                    </div>
                    <div>
                        <p class="label">Progres</p>
                        <p class="text-sm text-slate-800">{{ Number(selected.progress || 0) }}%</p>
                    </div>
                </div>

                <div v-if="selected.description" class="mt-4 border-t border-slate-100 pt-4">
                    <p class="label">Keterangan</p>
                    <p class="whitespace-pre-line text-sm text-slate-600">{{ selected.description }}</p>
                </div>

                <!-- termin pembayaran -->
                <div class="mt-5">
                    <p class="label">Termin Pembayaran (Milestones)</p>
                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Termin</th>
                                    <th class="text-right">Nominal</th>
                                    <th>Jatuh Tempo</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!selected.milestones?.length">
                                    <td colspan="4" class="py-6 text-center text-slate-400">Belum ada termin.</td>
                                </tr>
                                <tr v-for="m in selected.milestones" :key="m.id">
                                    <td>
                                        <p class="font-medium text-slate-800">{{ m.name }}</p>
                                        <p v-if="m.percentage" class="text-xs text-slate-400">{{ m.percentage }}%</p>
                                    </td>
                                    <td class="whitespace-nowrap text-right">{{ rupiah(m.amount) }}</td>
                                    <td class="whitespace-nowrap">{{ tanggal(m.due_date) }}</td>
                                    <td>
                                        <span
                                            class="badge"
                                            :class="
                                                m.status === 'paid'
                                                    ? 'bg-emerald-100 text-emerald-700'
                                                    : m.status === 'overdue'
                                                      ? 'bg-red-100 text-red-700'
                                                      : m.status === 'ready'
                                                        ? 'bg-sky-100 text-sky-700'
                                                        : 'bg-slate-100 text-slate-600'
                                            "
                                        >
                                            {{ milestoneStatuses[m.status] || m.status }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- addendum -->
                <div class="mt-5">
                    <p class="label">Addendum</p>
                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Judul</th>
                                    <th class="text-right">Perubahan Nilai</th>
                                    <th class="text-right">Nilai Baru</th>
                                    <th>Selesai Baru</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!selected.addenda?.length">
                                    <td colspan="6" class="py-6 text-center text-slate-400">Belum ada addendum.</td>
                                </tr>
                                <tr v-for="a in selected.addenda" :key="a.id">
                                    <td class="whitespace-nowrap">{{ a.addendum_no }}</td>
                                    <td>
                                        <p class="font-medium text-slate-800">{{ a.title }}</p>
                                        <p v-if="a.description" class="text-xs text-slate-400">{{ a.description }}</p>
                                    </td>
                                    <td class="text-right">{{ rupiah(a.value_change) }}</td>
                                    <td class="text-right">{{ rupiah(a.new_value) }}</td>
                                    <td class="whitespace-nowrap">{{ tanggal(a.new_end_date) }}</td>
                                    <td>
                                        <span
                                            class="badge"
                                            :class="
                                                a.status === 'approved' || a.status === 'active'
                                                    ? 'bg-emerald-100 text-emerald-700'
                                                    : a.status === 'rejected'
                                                      ? 'bg-red-100 text-red-700'
                                                      : 'bg-slate-100 text-slate-600'
                                            "
                                        >
                                            {{ addendumStatuses[a.status] || a.status }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>

            <template #footer>
                <button class="btn-secondary" @click="showDetail = false">Tutup</button>
            </template>
        </Modal>
    </div>
</template>

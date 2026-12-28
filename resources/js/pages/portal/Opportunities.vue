<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import api from '@/api';
import DataTable from '../../components/DataTable.vue';
import StatCard from '../../components/StatCard.vue';
import { rupiah, tanggal } from '../../utils';

const rfqs = ref([]);
const tenders = ref([]);
const loading = ref(false);

const rfqColumns = [
    { key: 'number', label: 'No. RFQ' },
    { key: 'title', label: 'Judul' },
    { key: 'division', label: 'Divisi' },
    { key: 'budget_amount', label: 'Anggaran', class: 'text-right' },
    { key: 'close_at', label: 'Batas Tutup' },
    { key: 'invited', label: 'Undangan' },
];

const tenderColumns = [
    { key: 'number', label: 'No. Tender' },
    { key: 'title', label: 'Judul' },
    { key: 'tender_type', label: 'Jenis' },
    { key: 'estimated_budget', label: 'Anggaran', class: 'text-right' },
    { key: 'schedule', label: 'Batas Waktu' },
    { key: 'registered', label: 'Status' },
];

const typeLabel = (type) => (type === 'limited' ? 'Terbatas' : 'Open');

const tenderSchedule = (row) => {
    if (row.status === 'published' || row.status === 'registration') {
        return row.registration_close_at ? `Pendaftaran: ${tanggal(row.registration_close_at)}` : '-';
    }
    return row.bid_close_at ? `Penawaran: ${tanggal(row.bid_close_at)}` : '-';
};

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get('/portal/opportunities');
        rfqs.value = data.rfqs || [];
        tenders.value = data.tenders || [];
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat data peluang pengadaan.');
    } finally {
        loading.value = false;
    }
};

onMounted(load);
</script>

<template>
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Peluang Pengadaan</h1>
                <p class="text-sm text-slate-500">Daftar RFQ dan tender terbuka untuk perusahaan Anda</p>
            </div>
            <button class="btn-secondary" :disabled="loading" @click="load">Muat Ulang</button>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <StatCard label="RFQ Terbuka" :value="rfqs.length" sub="Request for Quotation" accent="bg-blue-500" />
            <StatCard label="Tender Terbuka" :value="tenders.length" sub="E-Tendering aktif" accent="bg-indigo-500" />
            <StatCard
                label="Diundang"
                :value="rfqs.filter((r) => r.invited).length"
                sub="RFQ dengan undangan langsung"
                color="text-emerald-600"
                accent="bg-emerald-500"
            />
        </div>

        <!-- Daftar RFQ -->
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                <h2 class="text-base font-semibold text-slate-800">Daftar RFQ Terbuka</h2>
                <span class="badge bg-blue-100 text-blue-700">{{ rfqs.length }} RFQ</span>
            </div>
            <DataTable :columns="rfqColumns" :rows="rfqs" :loading="loading" empty="Belum ada RFQ terbuka.">
                <template #cell-division="{ row }">
                    {{ row.division?.name || '-' }}
                </template>
                <template #cell-budget_amount="{ row }">
                    <span class="whitespace-nowrap">{{ rupiah(row.budget_amount) }}</span>
                </template>
                <template #cell-close_at="{ row }">
                    <span class="whitespace-nowrap">{{ tanggal(row.close_at) }}</span>
                </template>
                <template #cell-invited="{ row }">
                    <span v-if="row.invited" class="badge bg-emerald-100 text-emerald-700">Diundang</span>
                    <span v-else class="badge bg-slate-100 text-slate-500">Terbuka</span>
                </template>
                <template #actions="{ row }">
                    <RouterLink :to="`/portal/rfqs/${row.id}`" class="btn-primary btn-sm">Lihat</RouterLink>
                </template>
            </DataTable>
        </section>

        <!-- Daftar Tender -->
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                <h2 class="text-base font-semibold text-slate-800">Daftar Tender Terbuka</h2>
                <span class="badge bg-indigo-100 text-indigo-700">{{ tenders.length }} Tender</span>
            </div>
            <DataTable :columns="tenderColumns" :rows="tenders" :loading="loading" empty="Belum ada tender terbuka.">
                <template #cell-tender_type="{ row }">
                    <span
                        class="badge"
                        :class="row.tender_type === 'limited' ? 'bg-amber-100 text-amber-700' : 'bg-sky-100 text-sky-700'"
                    >
                        {{ typeLabel(row.tender_type) }}
                    </span>
                </template>
                <template #cell-estimated_budget="{ row }">
                    <span class="whitespace-nowrap">{{ rupiah(row.estimated_budget) }}</span>
                </template>
                <template #cell-schedule="{ row }">
                    <span class="whitespace-nowrap text-xs">{{ tenderSchedule(row) }}</span>
                </template>
                <template #cell-registered="{ row }">
                    <span v-if="row.registered" class="badge bg-emerald-100 text-emerald-700">Terdaftar</span>
                    <span v-else class="badge bg-slate-100 text-slate-500">Belum Daftar</span>
                </template>
                <template #actions="{ row }">
                    <RouterLink :to="`/portal/tenders/${row.id}`" class="btn-primary btn-sm">Lihat</RouterLink>
                </template>
            </DataTable>
        </section>
    </div>
</template>

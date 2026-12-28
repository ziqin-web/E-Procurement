<script setup>
import { ref, computed, onMounted } from 'vue';
import api from '@/api';
import DataTable from '../components/DataTable.vue';
import StatCard from '../components/StatCard.vue';
import { rupiah, tanggal } from '../utils';

const year = ref(new Date().getFullYear());
const status = ref('');
const years = computed(() => {
    const now = new Date().getFullYear();
    return Array.from({ length: 6 }, (_, i) => now - i);
});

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

const num = (v) => Number(v || 0).toLocaleString('id-ID');

const summary = ref(null);
const summaryLoading = ref(false);

const loadSummary = async () => {
    summaryLoading.value = true;
    error.value = '';
    try {
        const res = await api.get('/reports/summary', { params: { year: year.value } });
        summary.value = res.data;
    } catch (e) {
        error.value = msg(e);
    } finally {
        summaryLoading.value = false;
    }
};

const budget = ref(null);

const loadBudget = async () => {
    try {
        const res = await api.get('/reports/budget', { params: { year: year.value } });
        budget.value = res.data;
    } catch (e) {
        error.value = msg(e);
    }
};

const activityBars = computed(() => {
    const s = summary.value;
    if (!s) return [];
    const items = [
        { label: 'PR', value: Number(s.requisitions || 0) },
        { label: 'RFQ', value: Number(s.rfq_count || 0) },
        { label: 'Tender', value: Number(s.tender_count || 0) },
        { label: 'PO', value: Number(s.po_count || 0) },
        { label: 'Kontrak', value: Number(s.contract_count || 0) },
        { label: 'Invoice', value: Number(s.invoice_count || 0) },
    ];
    const max = Math.max(...items.map((i) => i.value), 1);
    return items.map((i) => ({ ...i, pct: Math.max(4, Math.round((i.value / max) * 100)) }));
});

const budgetBars = computed(() => {
    const list = budget.value?.by_division ?? [];
    const max = Math.max(...list.map((d) => Number(d.planned || 0)), 1);
    return list.map((d) => ({
        division: d.division,
        planned: Number(d.planned || 0),
        realized: Number(d.realized || 0),
        plannedPct: Math.max(3, Math.round((Number(d.planned || 0) / max) * 100)),
        realizedPct: Math.max(3, Math.round((Number(d.realized || 0) / max) * 100)),
    }));
});

const REPORT_TYPES = [
    { key: 'requisitions', label: 'Purchase Requisition' },
    { key: 'purchase-orders', label: 'Purchase Order' },
    { key: 'tenders', label: 'Tender' },
    { key: 'contracts', label: 'Kontrak' },
    { key: 'invoices', label: 'Invoice' },
    { key: 'vendors', label: 'Vendor' },
    { key: 'budget', label: 'Realisasi Anggaran' },
    { key: 'efficiency', label: 'Efisiensi Pengadaan' },
    { key: 'vendor-performance', label: 'Kinerja Vendor' },
];

const COLLECTION_TYPES = ['requisitions', 'purchase-orders', 'tenders', 'contracts', 'invoices', 'vendors'];
const EXPORTABLE = [...COLLECTION_TYPES, 'budget', 'summary'];

const reportType = ref('purchase-orders');
const reportRows = ref([]);
const reportHeaders = ref([]);
const reportMeta = ref(null);
const reportLoading = ref(false);

const canExport = computed(() => EXPORTABLE.includes(reportType.value));

const setCustomReport = (headers, rows, meta = null) => {
    reportHeaders.value = headers;
    reportRows.value = rows;
    reportMeta.value = meta;
};

const loadReport = async () => {
    reportLoading.value = true;
    error.value = '';
    reportMeta.value = null;
    try {
        const type = reportType.value;

        if (COLLECTION_TYPES.includes(type)) {
            const res = await api.get(`/reports/${type}`, {
                params: { year: year.value, status: status.value || undefined },
            });
            // Respons: [rows, headers]
            reportRows.value = res.data?.[0] ?? [];
            reportHeaders.value = res.data?.[1] ?? [];
            return;
        }

        if (type === 'budget') {
            const res = await api.get('/reports/budget', { params: { year: year.value } });
            budget.value = res.data;
            setCustomReport(
                ['Sumber Anggaran', 'Divisi', 'Total', 'Terpakai', 'Sisa', 'Pemakaian'],
                (res.data.sources ?? []).map((s) => ({
                    'Sumber Anggaran': `${s.code} — ${s.name}`,
                    Divisi: s.division?.name ?? '-',
                    Total: Number(s.total_amount),
                    Terpakai: Number(s.used_amount),
                    Sisa: Number(s.remaining),
                    'Pemakaian (%)': Number(s.usage_pct),
                })),
                {
                    totalPlanned: res.data.total_planned,
                    totalUsed: res.data.total_used,
                }
            );
            return;
        }

        if (type === 'efficiency') {
            const res = await api.get('/reports/efficiency', { params: { year: year.value } });
            setCustomReport(
                ['Nomor PO', 'Uraian', 'Estimasi', 'Aktual', 'Penghematan', 'Penghematan (%)'],
                (res.data.rows ?? []).map((r) => ({
                    'Nomor PO': r.number,
                    Uraian: r.subject,
                    Estimasi: Number(r.estimated),
                    Aktual: Number(r.actual),
                    'Penghematan': Number(r.saving),
                    'Penghematan (%)': Number(r.saving_pct),
                })),
                {
                    totalEstimated: res.data.total_estimated,
                    totalActual: res.data.total_actual,
                    totalSaving: res.data.total_saving,
                    avgSavingPct: res.data.avg_saving_pct,
                }
            );
            return;
        }

        if (type === 'vendor-performance') {
            const res = await api.get('/reports/vendor-performance', { params: { year: year.value } });
            setCustomReport(
                ['Vendor', 'Klasifikasi', 'Skor', 'Jumlah PO', 'Jumlah Kontrak', 'Nilai PO'],
                listOf(res.data).map((v) => ({
                    Vendor: v.company_name,
                    Klasifikasi: v.classification ?? '-',
                    Skor: Number(v.score),
                    'Jumlah PO': Number(v.po_count),
                    'Jumlah Kontrak': Number(v.contract_count),
                    'Nilai PO': Number(v.po_total),
                }))
            );
        }
    } catch (e) {
        error.value = msg(e);
    } finally {
        reportLoading.value = false;
    }
};

const isMoneyHeader = (h) =>
    /nilai|total|estimasi|realisasi|rencana|anggaran|dibayar|penghematan|terpakai|sisa/i.test(h);

const cellText = (value, header) => {
    if (value === null || value === undefined || value === '') return '-';
    if (typeof value === 'boolean') return value ? 'Ya' : 'Tidak';
    if (typeof value === 'number') {
        if (isMoneyHeader(header) && !/%/.test(header)) return rupiah(value);
        return num(value);
    }
    if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}/.test(value)) return tanggal(value);
    return value;
};

const columns = computed(() => reportHeaders.value.map((h) => ({ key: h, label: h })));

const download = async (url, params, filename) => {
    try {
        const res = await api.get(url, { params, responseType: 'blob' });
        const blobUrl = URL.createObjectURL(res.data);
        const a = document.createElement('a');
        a.href = blobUrl;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(blobUrl), 5000);
        flash(`Berkas ${filename} berhasil diunduh.`);
    } catch (e) {
        error.value = msg(e);
    }
};

const exportReport = (format) => {
    if (!canExport.value) return;
    download(
        '/reports/export',
        { type: reportType.value, format, year: year.value, status: status.value || undefined },
        `laporan-${reportType.value}-${year.value}.${format === 'pdf' ? 'pdf' : 'csv'}`
    );
};

const applyFilters = () => {
    loadSummary();
    loadBudget();
    loadReport();
};

onMounted(() => {
    loadSummary();
    loadBudget();
    loadReport();
});
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-800">Reporting &amp; Analytics</h1>
                <p class="text-sm text-slate-500">
                    Ringkasan pengadaan, realisasi anggaran, efisiensi, dan ekspor laporan.
                </p>
            </div>
            <div class="flex flex-wrap items-end gap-2">
                <div>
                    <label class="label">Tahun</label>
                    <select v-model="year" class="input">
                        <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Status</label>
                    <select v-model="status" class="input">
                        <option value="">Semua</option>
                        <option value="draft">Draft</option>
                        <option value="published">Terbit</option>
                        <option value="approved">Disetujui</option>
                        <option value="completed">Selesai</option>
                        <option value="cancelled">Dibatalkan</option>
                    </select>
                </div>
                <button class="btn-primary" @click="applyFilters">Terapkan</button>
            </div>
        </div>

        <div v-if="notice" class="rounded-lg bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700">
            {{ notice }}
        </div>
        <div v-if="error" class="rounded-lg bg-red-50 px-4 py-2.5 text-sm font-medium text-red-700">
            {{ error }}
        </div>

        <!-- Kartu statistik -->
        <div
            v-if="summary"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
        >
            <StatCard
                label="Anggaran Rencana"
                :value="rupiah(summary.planned)"
                :sub="`${num(summary.requisitions)} paket perencanaan`"
                accent="bg-blue-500"
            />
            <StatCard
                label="Realisasi Anggaran"
                :value="rupiah(summary.realized)"
                :sub="`Tahun ${summary.year}`"
                color="text-emerald-600"
                accent="bg-emerald-500"
            />
            <StatCard
                label="Nilai Purchase Order"
                :value="rupiah(summary.po_value)"
                :sub="`${num(summary.po_count)} PO terbit`"
                accent="bg-violet-500"
            />
            <StatCard
                label="Nilai Kontrak"
                :value="rupiah(summary.contract_value)"
                :sub="`${num(summary.contract_count)} kontrak`"
                accent="bg-amber-500"
            />
            <StatCard
                label="Tender"
                :value="num(summary.tender_count)"
                :sub="`RFQ: ${num(summary.rfq_count)}`"
                accent="bg-cyan-500"
            />
            <StatCard
                label="Invoice"
                :value="num(summary.invoice_count)"
                :sub="`Nilai ${rupiah(summary.invoice_value)}`"
                accent="bg-pink-500"
            />
            <StatCard
                label="Vendor Terdaftar"
                :value="num(summary.vendor_count)"
                :sub="`${num(summary.approved_vendor_count)} terverifikasi`"
                accent="bg-slate-500"
            />
            <StatCard
                label="Rasio Award"
                :value="`${num(summary.avg_award_ratio)}%`"
                :sub="`Evaluasi ${num(summary.avg_evaluation_days)} hari · PR→PO ${num(summary.pr_to_po_days)} hari`"
                color="text-indigo-600"
                accent="bg-indigo-500"
            />
        </div>
        <div v-else class="card p-6 text-center text-sm text-slate-400">
            {{ summaryLoading ? 'Memuat ringkasan…' : 'Ringkasan tidak tersedia.' }}
        </div>

        <!-- Grafik batang -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div class="card p-5">
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">
                    Aktivitas Pengadaan {{ year }} (jumlah dokumen)
                </h3>
                <div class="flex h-44 items-end gap-3">
                    <div
                        v-for="bar in activityBars"
                        :key="bar.label"
                        class="flex h-full flex-1 flex-col items-center justify-end gap-1"
                    >
                        <span class="text-xs font-semibold text-slate-600">{{ bar.value }}</span>
                        <div
                            class="w-full rounded-t bg-blue-500/80 transition-all"
                            :style="{ height: bar.pct + '%' }"
                        ></div>
                        <span class="text-xs text-slate-500">{{ bar.label }}</span>
                    </div>
                </div>
                <p v-if="!activityBars.length" class="py-6 text-center text-sm text-slate-400">
                    Belum ada data.
                </p>
            </div>

            <div class="card p-5">
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">
                    Rencana vs Realisasi Anggaran per Divisi
                </h3>
                <div class="flex h-44 items-end gap-4 overflow-x-auto">
                    <div
                        v-for="bar in budgetBars"
                        :key="bar.division"
                        class="flex h-full min-w-16 flex-1 flex-col items-center justify-end gap-1"
                    >
                        <span class="text-[10px] font-semibold text-slate-600">
                            {{ Math.round((bar.realized / (bar.planned || 1)) * 100) }}%
                        </span>
                        <div class="flex h-full w-full items-end justify-center gap-1">
                            <div
                                class="w-1/3 rounded-t bg-slate-300"
                                :style="{ height: bar.plannedPct + '%' }"
                                title="Rencana"
                            ></div>
                            <div
                                class="w-1/3 rounded-t bg-emerald-500"
                                :style="{ height: bar.realizedPct + '%' }"
                                title="Realisasi"
                            ></div>
                        </div>
                        <span class="w-full truncate text-center text-[10px] text-slate-500">
                            {{ bar.division }}
                        </span>
                    </div>
                </div>
                <div class="mt-2 flex items-center gap-4 text-xs text-slate-500">
                    <span class="flex items-center gap-1.5">
                        <span class="inline-block h-2.5 w-2.5 rounded-sm bg-slate-300"></span> Rencana
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="inline-block h-2.5 w-2.5 rounded-sm bg-emerald-500"></span> Realisasi
                    </span>
                </div>
                <p v-if="!budgetBars.length" class="py-6 text-center text-sm text-slate-400">
                    Belum ada data anggaran.
                </p>
            </div>
        </div>

        <!-- Tabel laporan -->
        <div class="card p-0">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-4 py-3">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="label mb-0">Jenis Laporan</label>
                    <select v-model="reportType" class="input w-auto py-1.5 text-sm" @change="loadReport">
                        <option v-for="t in REPORT_TYPES" :key="t.key" :value="t.key">
                            {{ t.label }}
                        </option>
                    </select>
                    <span v-if="reportLoading" class="text-sm text-slate-400">Memuat…</span>
                </div>
                <div class="flex gap-2">
                    <button
                        class="btn-secondary btn-sm"
                        :disabled="!canExport"
                        :title="canExport ? '' : 'Jenis laporan ini tidak mendukung ekspor'"
                        @click="exportReport('csv')"
                    >
                      Ekspor CSV
                    </button>
                    <button
                        class="btn-primary btn-sm"
                        :disabled="!canExport"
                        :title="canExport ? '' : 'Jenis laporan ini tidak mendukung ekspor'"
                        @click="exportReport('pdf')"
                    >
                      Ekspor PDF
                    </button>
                </div>
            </div>

            <!-- Ringkasan angka laporan tertentu -->
            <div
                v-if="reportMeta"
                class="flex flex-wrap gap-4 border-b border-slate-100 bg-slate-50 px-4 py-2.5 text-sm text-slate-600"
            >
                <span v-if="reportMeta.totalPlanned !== undefined">
                    Total Rencana: <strong>{{ rupiah(reportMeta.totalPlanned) }}</strong>
                </span>
                <span v-if="reportMeta.totalUsed !== undefined">
                    Total Terpakai: <strong>{{ rupiah(reportMeta.totalUsed) }}</strong>
                </span>
                <span v-if="reportMeta.totalEstimated !== undefined">
                    Estimasi: <strong>{{ rupiah(reportMeta.totalEstimated) }}</strong>
                </span>
                <span v-if="reportMeta.totalActual !== undefined">
                    Aktual: <strong>{{ rupiah(reportMeta.totalActual) }}</strong>
                </span>
                <span v-if="reportMeta.totalSaving !== undefined">
                    Penghematan: <strong class="text-emerald-700">{{ rupiah(reportMeta.totalSaving) }}</strong>
                </span>
                <span v-if="reportMeta.avgSavingPct !== undefined">
                    Rata-rata: <strong>{{ reportMeta.avgSavingPct }}%</strong>
                </span>
            </div>

            <DataTable
                :columns="columns"
                :rows="reportRows"
                :loading="reportLoading"
                :row-key="reportHeaders[0] || 'id'"
                empty="Tidak ada data laporan untuk filter ini."
            >
                <template
                    v-for="h in reportHeaders"
                    :key="h"
                    #[`cell-${h}`]="{ row }"
                >
                    {{ cellText(row[h], h) }}
                </template>
            </DataTable>
        </div>
    </div>
</template>

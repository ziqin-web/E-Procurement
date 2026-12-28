<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import api from '../api';
import { rupiah, tanggal, statusLabel, statusColor } from '../utils';
import StatCard from '../components/StatCard.vue';
import StatusBadge from '../components/StatusBadge.vue';

const data = ref(null);
const loading = ref(true);
const year = ref(new Date().getFullYear());

const load = async () => {
    loading.value = true;
    try {
        const { data: res } = await api.get('/dashboard', { params: { year: year.value } });
        data.value = res;
    } catch (e) {
        console.error(e);
    } finally {
        loading.value = false;
    }
};

const s = computed(() => data.value?.summary || {});
const chart = computed(() => data.value?.chart || { labels: [], po: [], pr: [] });

const maxChart = computed(() =>
    Math.max(1, ...(chart.value.po || []), ...(chart.value.pr || [])),
);

const statusRows = computed(() => {
    if (!data.value?.status) return [];
    const labels = {
        requisition: 'Purchase Requisition',
        rfq: 'RFQ',
        tender: 'Tender',
        purchase_order: 'Purchase Order',
        invoice: 'Invoice',
        contract: 'Kontrak',
    };
    return Object.entries(data.value.status).map(([key, counts]) => ({
        key,
        label: labels[key] || key,
        counts: Object.entries(counts || {}).map(([status, total]) => ({ status, total })),
        total: Object.values(counts || {}).reduce((a, b) => a + Number(b), 0),
    }));
});

onMounted(load);
</script>

<template>
    <div>
        <!-- Header -->
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Dashboard Pengadaan</h2>
                <p class="text-sm text-slate-500">Ringkasan aktivitas E-Procurement tahun berjalan.</p>
            </div>
            <select v-model="year" class="input w-auto" @change="load">
                <option v-for="y in [2024, 2025, 2026, 2027]" :key="y" :value="y">{{ y }}</option>
            </select>
        </div>

        <div v-if="loading" class="card p-10 text-center text-slate-400">Memuat dashboard…</div>

        <template v-else-if="data">
            <!-- Kartu statistik -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Total Anggaran Rencana"
                    :value="rupiah(s.total_procurement)"
                    :sub="`Realisasi ${rupiah(s.realized_budget)} (${s.budget_usage_pct}%)`"
                    accent="bg-blue-500"
                />
                <StatCard
                    label="Menunggu Approval"
                    :value="s.pending_approvals"
                    sub="Tugas persetujuan Anda"
                    :color="s.pending_approvals > 0 ? 'text-amber-600' : 'text-emerald-600'"
                    accent="bg-amber-500"
                />
                <StatCard
                    label="Tender Aktif"
                    :value="s.active_tenders"
                    :sub="`${s.open_rfqs} RFQ berjalan`"
                    accent="bg-indigo-500"
                />
                <StatCard
                    label="Nilai PO Terbit"
                    :value="rupiah(s.po_value)"
                    :sub="`${s.purchase_orders} purchase order`"
                    accent="bg-emerald-500"
                />
                <StatCard
                    label="Invoice Menunggu"
                    :value="s.pending_invoices"
                    :sub="`${s.overdue_invoices} jatuh tempo`"
                    :color="s.overdue_invoices > 0 ? 'text-red-600' : 'text-slate-800'"
                    accent="bg-rose-500"
                />
                <StatCard
                    label="Vendor Terdaftar"
                    :value="s.total_vendors"
                    :sub="`${s.approved_vendors} disetujui · ${s.blacklisted_vendors} blacklist`"
                    accent="bg-cyan-500"
                />
                <StatCard
                    label="Kontrak Aktif"
                    :value="s.active_contracts"
                    :sub="`${s.expiring_contracts} jatuh tempo ≤30 hari`"
                    accent="bg-violet-500"
                />
                <StatCard
                    label="Skor Vendor Rata-rata"
                    :value="s.avg_vendor_score"
                    sub="Performa rata-rata AVL"
                    accent="bg-teal-500"
                />
            </div>

            <!-- Grafik + aktivitas -->
            <div class="mt-5 grid grid-cols-1 gap-4 xl:grid-cols-3">
                <!-- Grafik batang bulanan -->
                <div class="card p-5 xl:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="font-semibold text-slate-800">Nilai PR &amp; PO per Bulan</h3>
                        <div class="flex gap-3 text-xs">
                            <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-sm bg-blue-500"></i> PO</span>
                            <span class="flex items-center gap-1.5"><i class="h-2.5 w-2.5 rounded-sm bg-amber-400"></i> PR</span>
                        </div>
                    </div>
                    <div class="flex h-48 items-end gap-1.5">
                        <div v-for="(label, i) in chart.labels" :key="label" class="flex h-full flex-1 flex-col justify-end gap-0.5">
                            <div class="flex h-full items-end gap-0.5">
                                <div
                                    class="flex-1 rounded-t bg-blue-500 transition-all"
                                    :style="{ height: Math.max(2, (chart.po[i] / maxChart) * 100) + '%' }"
                                    :title="'PO: ' + rupiah(chart.po[i])"
                                ></div>
                                <div
                                    class="flex-1 rounded-t bg-amber-400 transition-all"
                                    :style="{ height: Math.max(2, (chart.pr[i] / maxChart) * 100) + '%' }"
                                    :title="'PR: ' + rupiah(chart.pr[i])"
                                ></div>
                            </div>
                            <span class="text-center text-[9px] text-slate-400">{{ label }}</span>
                        </div>
                    </div>
                </div>

                <!-- Aktivitas terakhir -->
                <div class="card p-5">
                    <h3 class="mb-3 font-semibold text-slate-800">Aktivitas Terakhir</h3>
                    <ul class="space-y-2.5">
                        <li v-for="act in data.recent_activities" :key="act.id" class="flex gap-2.5 text-sm">
                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-500"></span>
                            <div class="min-w-0">
                                <p class="truncate text-slate-700">
                                    <strong>{{ act.user?.name || 'Sistem' }}</strong> — {{ act.description || act.action }}
                                </p>
                                <p class="text-xs text-slate-400">{{ tanggal(act.created_at) }}</p>
                            </div>
                        </li>
                        <li v-if="!data.recent_activities?.length" class="text-sm text-slate-400">Belum ada aktivitas.</li>
                    </ul>
                </div>
            </div>

            <!-- Status dokumen -->
            <div class="card mt-5 overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="font-semibold text-slate-800">Status Dokumen Pengadaan</h3>
                </div>
                <div class="grid grid-cols-1 gap-x-8 gap-y-5 p-5 md:grid-cols-2 xl:grid-cols-3">
                    <div v-for="row in statusRows" :key="row.key">
                        <div class="mb-2 flex items-baseline justify-between">
                            <span class="text-sm font-semibold text-slate-700">{{ row.label }}</span>
                            <span class="text-xs text-slate-400">{{ row.total }} dokumen</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <span
                                v-for="c in row.counts"
                                :key="c.status"
                                class="badge"
                                :class="statusColor(c.status)"
                            >{{ statusLabel(c.status) }} · {{ c.total }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Vendor teratas, kontrak jatuh tempo, rencana -->
            <div class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div class="card p-5">
                    <h3 class="mb-3 font-semibold text-slate-800">Vendor Teratas</h3>
                    <ul class="space-y-2">
                        <li v-for="(v, i) in data.top_vendors" :key="v.id" class="flex items-center justify-between text-sm">
                            <span class="flex items-center gap-2 text-slate-700">
                                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-500">{{ i + 1 }}</span>
                                <RouterLink to="/vendors" class="hover:text-blue-600 hover:underline">{{ v.company_name }}</RouterLink>
                            </span>
                            <span class="badge bg-emerald-100 text-emerald-700">{{ v.score }}</span>
                        </li>
                    </ul>
                </div>

                <div class="card p-5">
                    <h3 class="mb-3 font-semibold text-slate-800">Kontrak Jatuh Tempo (30 hari)</h3>
                    <ul class="space-y-2">
                        <li v-for="c in data.contracts_expiring" :key="c.id" class="flex items-center justify-between text-sm">
                            <span class="min-w-0 truncate text-slate-700">{{ c.title }}</span>
                            <span class="ml-2 shrink-0 text-xs text-amber-600">{{ tanggal(c.end_date) }}</span>
                        </li>
                        <li v-if="!data.contracts_expiring?.length" class="text-sm text-slate-400">Tidak ada kontrak jatuh tempo.</li>
                    </ul>
                </div>

                <div class="card p-5">
                    <h3 class="mb-3 font-semibold text-slate-800">Rencana Pengadaan Terbesar</h3>
                    <ul class="space-y-2.5">
                        <li v-for="p in data.plans" :key="p.id" class="text-sm">
                            <div class="flex items-center justify-between">
                                <RouterLink to="/planning" class="truncate text-slate-700 hover:text-blue-600 hover:underline">{{ p.title }}</RouterLink>
                                <StatusBadge :status="p.status" />
                            </div>
                            <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full bg-blue-500"
                                    :style="{ width: Math.min(100, (p.realized_amount / (p.estimated_amount || 1)) * 100) + '%' }"
                                ></div>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-400">{{ rupiah(p.realized_amount) }} / {{ rupiah(p.estimated_amount) }}</p>
                        </li>
                    </ul>
                </div>
            </div>
        </template>
    </div>
</template>

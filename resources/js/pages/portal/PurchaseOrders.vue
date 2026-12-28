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
    { key: 'number', label: 'No. PO' },
    { key: 'subject', label: 'Perihal' },
    { key: 'grand_total', label: 'Grand Total', class: 'text-right' },
    { key: 'delivery_date', label: 'Tgl. Pengiriman' },
    { key: 'status', label: 'Status' },
];

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get('/portal/purchase-orders', { params: { page: page.value } });
        rows.value = data.data || [];
        lastPage.value = data.last_page || 1;
        page.value = data.current_page || page.value;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat data purchase order.');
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
                <h1 class="text-2xl font-bold text-slate-800">Purchase Order</h1>
                <p class="text-sm text-slate-500">Daftar purchase order yang diterbitkan untuk perusahaan Anda.</p>
            </div>
            <button class="btn-secondary" :disabled="loading" @click="load">Muat Ulang</button>
        </div>

        <section class="card overflow-hidden">
            <DataTable
                :columns="columns"
                :rows="rows"
                :loading="loading"
                empty="Belum ada purchase order."
                @row-click="openDetail"
            >
                <template #cell-grand_total="{ row }">
                    <span class="whitespace-nowrap">{{ rupiah(row.grand_total) }}</span>
                </template>
                <template #cell-delivery_date="{ row }">
                    <span class="whitespace-nowrap">{{ tanggal(row.delivery_date) }}</span>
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
        <Modal :show="showDetail" title="Detail Purchase Order" wide @close="showDetail = false">
            <template v-if="selected">
                <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="label">Nomor PO</p>
                        <p class="text-sm font-medium text-slate-800">{{ selected.number }}</p>
                    </div>
                    <div>
                        <p class="label">Perihal</p>
                        <p class="text-sm text-slate-800">{{ selected.subject }}</p>
                    </div>
                    <div>
                        <p class="label">Status</p>
                        <StatusBadge :status="selected.status" />
                    </div>
                    <div>
                        <p class="label">Tanggal Terbit</p>
                        <p class="text-sm text-slate-800">{{ tanggal(selected.issue_date) }}</p>
                    </div>
                    <div>
                        <p class="label">Tanggal Pengiriman</p>
                        <p class="text-sm text-slate-800">{{ tanggal(selected.delivery_date) }}</p>
                    </div>
                    <div>
                        <p class="label">Tempat Pengiriman</p>
                        <p class="text-sm text-slate-800">{{ selected.delivery_place || '-' }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <p class="label">Ketentuan Pembayaran</p>
                        <p class="text-sm text-slate-800">{{ selected.payment_terms || '-' }}</p>
                    </div>
                </div>

                <div class="mt-5">
                    <p class="label">Rincian Item</p>
                    <div class="overflow-x-auto rounded-lg border border-slate-200">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="text-right">Qty</th>
                                    <th>Satuan</th>
                                    <th class="text-right">Harga Satuan</th>
                                    <th class="text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!selected.items?.length">
                                    <td colspan="5" class="py-6 text-center text-slate-400">Belum ada item.</td>
                                </tr>
                                <tr v-for="it in selected.items" :key="it.id">
                                    <td>
                                        <p class="font-medium text-slate-800">{{ it.name }}</p>
                                        <p class="text-xs text-slate-400">{{ it.specification || '' }}</p>
                                    </td>
                                    <td class="text-right">{{ it.quantity }}</td>
                                    <td>{{ it.unit }}</td>
                                    <td class="text-right">{{ rupiah(it.unit_price) }}</td>
                                    <td class="whitespace-nowrap text-right">{{ rupiah(it.total_price) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-5 grid gap-x-6 gap-y-2 border-t border-slate-100 pt-4 text-sm sm:grid-cols-3">
                    <div class="flex justify-between sm:block">
                        <span class="text-slate-500">Subtotal</span>
                        <p class="font-medium text-slate-800 sm:mt-0.5">{{ rupiah(selected.subtotal) }}</p>
                    </div>
                    <div class="flex justify-between sm:block">
                        <span class="text-slate-500">Pajak ({{ selected.tax_rate || 0 }}%)</span>
                        <p class="font-medium text-slate-800 sm:mt-0.5">{{ rupiah(selected.tax_amount) }}</p>
                    </div>
                    <div class="flex justify-between sm:block">
                        <span class="text-slate-500">Grand Total</span>
                        <p class="font-semibold text-slate-800 sm:mt-0.5">{{ rupiah(selected.grand_total) }}</p>
                    </div>
                </div>

                <div v-if="selected.notes" class="mt-4">
                    <p class="label">Catatan</p>
                    <p class="whitespace-pre-line text-sm text-slate-600">{{ selected.notes }}</p>
                </div>
            </template>

            <template #footer>
                <button class="btn-secondary" @click="showDetail = false">Tutup</button>
            </template>
        </Modal>
    </div>
</template>

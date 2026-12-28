<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import api from '@/api';
import StatusBadge from '../../components/StatusBadge.vue';
import { rupiah, tanggal, statusLabel } from '../../utils';

const route = useRoute();
const id = route.params.id;

const rfq = ref(null);
const invited = ref(false);
const myQuotation = ref(null);
const canSubmit = ref(false);
const clarifications = ref([]);
const loading = ref(true);

const saving = ref(false);
const asking = ref(false);
const question = ref('');
const form = ref({ valid_until: '', notes: '', document: null });
const prices = ref({});

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get(`/portal/rfqs/${id}`);
        rfq.value = data.rfq;
        invited.value = !!data.invited;
        myQuotation.value = data.my_quotation;
        canSubmit.value = !!data.can_submit;

        const init = {};
        (data.rfq?.items || []).forEach((it) => {
            init[it.id] = Number(it.target_price || 0);
        });
        prices.value = init;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat detail RFQ.');
    } finally {
        loading.value = false;
    }
};

const loadClarifications = async () => {
    try {
        const { data } = await api.get(`/rfqs/${id}/clarifications`);
        clarifications.value = data || [];
    } catch {
        /* diamkan */
    }
};

const totalAmount = computed(() =>
    (rfq.value?.items || []).reduce(
        (sum, it) => sum + Number(it.quantity || 0) * Number(prices.value[it.id] || 0),
        0,
    ),
);

const isClosed = computed(() => {
    if (!rfq.value?.close_at) return false;
    return new Date(rfq.value.close_at).getTime() < Date.now();
});

const onDocument = (e) => {
    form.value.document = e.target.files?.[0] || null;
};

const selectionLabel = (m) =>
    ({ lowest_price: 'Harga Terendah', best_value: 'Nilai Terbaik', evaluation: 'Evaluasi' }[m] || m || '-');

const submitQuotation = async () => {
    const items = (rfq.value?.items || []).map((it) => ({
        rfq_item_id: it.id,
        name: it.name,
        quantity: Number(it.quantity),
        unit: it.unit,
        unit_price: Number(prices.value[it.id] || 0),
    }));

    if (!items.length) {
        alert('RFQ ini tidak memiliki item yang dapat ditawar.');
        return;
    }
    if (items.some((i) => !Number.isFinite(i.unit_price) || i.unit_price < 0)) {
        alert('Harga satuan setiap item wajib diisi dengan angka yang valid.');
        return;
    }

    saving.value = true;
    try {
        const fd = new FormData();
        fd.append('total_amount', String(totalAmount.value));
        if (form.value.valid_until) fd.append('valid_until', form.value.valid_until);
        fd.append('notes', form.value.notes || '');
        if (form.value.document) fd.append('document', form.value.document);
        items.forEach((it, idx) => {
            fd.append(`items[${idx}][rfq_item_id]`, String(it.rfq_item_id));
            fd.append(`items[${idx}][name]`, it.name);
            fd.append(`items[${idx}][quantity]`, String(it.quantity));
            fd.append(`items[${idx}][unit]`, it.unit || '');
            fd.append(`items[${idx}][unit_price]`, String(it.unit_price));
        });

        await api.post(`/rfqs/${id}/quotations`, fd);
        alert('Penawaran berhasil dikirim dan terkunci sampai batas waktu.');
        form.value = { valid_until: '', notes: '', document: null };
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal mengirim penawaran.');
    } finally {
        saving.value = false;
    }
};

const askQuestion = async () => {
    if (!question.value.trim()) return;
    asking.value = true;
    try {
        await api.post(`/rfqs/${id}/clarifications`, { question: question.value.trim() });
        question.value = '';
        await loadClarifications();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal mengirim pertanyaan.');
    } finally {
        asking.value = false;
    }
};

onMounted(() => {
    load();
    loadClarifications();
});
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <RouterLink to="/portal/opportunities" class="btn-secondary btn-sm">← Kembali</RouterLink>
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">{{ rfq?.title || 'Detail RFQ' }}</h1>
                    <p class="text-sm text-slate-500">
                        {{ rfq?.number || '-' }} • {{ rfq?.division?.name || '-' }}
                    </p>
                </div>
            </div>
            <StatusBadge v-if="rfq" :status="rfq.status" />
        </div>

        <!-- banner info status -->
        <div
            v-if="!invited"
            class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800"
        >
            ⚠️ <strong>Anda tidak diundang</strong> pada RFQ ini. Anda hanya dapat melihat informasi dan mengajukan klarifikasi.
        </div>
        <div
            v-else-if="isClosed"
            class="rounded-lg border border-slate-200 bg-slate-100 px-4 py-3 text-sm text-slate-700"
        >
            🕒 Batas waktu penawaran <strong>{{ tanggal(rfq.close_at) }}</strong> sudah lewat — penawaran telah ditutup.
        </div>
        <div
            v-else
            class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
        >
            ✅ <strong>Anda diundang</strong> pada RFQ ini.
            <span v-if="rfq?.close_at">
                Batas waktu penawaran: <strong>{{ tanggal(rfq.close_at) }}</strong>.
            </span>
        </div>

        <div v-if="loading" class="card p-5 text-sm text-slate-400">Memuat data RFQ…</div>

        <template v-else-if="rfq">
            <!-- Info RFQ -->
            <section class="card p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-800">Informasi RFQ</h2>
                <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="label">Nomor</p>
                        <p class="text-sm text-slate-800">{{ rfq.number }}</p>
                    </div>
                    <div>
                        <p class="label">Judul</p>
                        <p class="text-sm text-slate-800">{{ rfq.title }}</p>
                    </div>
                    <div>
                        <p class="label">Divisi</p>
                        <p class="text-sm text-slate-800">{{ rfq.division?.name || '-' }}</p>
                    </div>
                    <div>
                        <p class="label">Anggaran</p>
                        <p class="text-sm font-semibold text-slate-800">{{ rupiah(rfq.budget_amount) }}</p>
                    </div>
                    <div>
                        <p class="label">Lokasi</p>
                        <p class="text-sm text-slate-800">{{ rfq.location || '-' }}</p>
                    </div>
                    <div>
                        <p class="label">Metode Seleksi</p>
                        <p class="text-sm text-slate-800">{{ selectionLabel(rfq.selection_method) }}</p>
                    </div>
                    <div>
                        <p class="label">Tanggal Terbit</p>
                        <p class="text-sm text-slate-800">{{ tanggal(rfq.publish_at) }}</p>
                    </div>
                    <div>
                        <p class="label">Batas Tutup</p>
                        <p class="text-sm" :class="isClosed ? 'text-red-600' : 'text-slate-800'">
                            {{ tanggal(rfq.close_at) }}
                        </p>
                    </div>
                    <div>
                        <p class="label">Status</p>
                        <StatusBadge :status="rfq.status" />
                    </div>
                </div>
                <div v-if="rfq.description" class="mt-4 border-t border-slate-100 pt-4">
                    <p class="label">Keterangan</p>
                    <p class="whitespace-pre-line text-sm text-slate-600">{{ rfq.description }}</p>
                </div>
            </section>

            <!-- Daftar item -->
            <section class="card overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-3.5">
                    <h2 class="text-base font-semibold text-slate-800">Daftar Item Kebutuhan</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Spesifikasi</th>
                                <th class="text-right">Qty</th>
                                <th>Satuan</th>
                                <th class="text-right">Harga Target</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!rfq.items?.length">
                                <td colspan="5" class="py-6 text-center text-slate-400">Belum ada item.</td>
                            </tr>
                            <tr v-for="it in rfq.items" :key="it.id">
                                <td class="font-medium text-slate-800">{{ it.name }}</td>
                                <td class="text-xs text-slate-500">{{ it.specification || '-' }}</td>
                                <td class="text-right">{{ it.quantity }}</td>
                                <td>{{ it.unit }}</td>
                                <td class="text-right">{{ rupiah(it.target_price) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Penawaran saya -->
            <section v-if="myQuotation" class="card border-emerald-200 p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-800">Penawaran Saya</h2>
                    <div class="flex items-center gap-2">
                        <span
                            class="badge"
                            :class="myQuotation.is_locked ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700'"
                        >
                            {{ myQuotation.is_locked ? 'Terkunci 🔒' : 'Terbuka' }}
                        </span>
                        <StatusBadge :status="myQuotation.status" />
                    </div>
                </div>
                <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="label">Total Penawaran</p>
                        <p class="text-sm font-semibold text-slate-800">{{ rupiah(myQuotation.total_amount) }}</p>
                    </div>
                    <div>
                        <p class="label">Berlaku Sampai</p>
                        <p class="text-sm text-slate-800">{{ tanggal(myQuotation.valid_until) }}</p>
                    </div>
                    <div>
                        <p class="label">Dikirim Pada</p>
                        <p class="text-sm text-slate-800">{{ tanggal(myQuotation.submitted_at) }}</p>
                    </div>
                    <div>
                        <p class="label">Status Penawaran</p>
                        <p class="text-sm text-slate-800">{{ statusLabel(myQuotation.status) }}</p>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <p class="label">Catatan</p>
                        <p class="whitespace-pre-line text-sm text-slate-600">{{ myQuotation.notes || '-' }}</p>
                    </div>
                </div>
                <p
                    v-if="myQuotation.is_locked"
                    class="mt-4 rounded-md bg-slate-100 px-3 py-2 text-xs text-slate-600"
                >
                    🔒 Penawaran Anda <strong>terkunci</strong> dan tidak dapat diubah sampai batas waktu penawaran.
                    Nilai akan dibuka oleh sistem setelah RFQ ditutup.
                </p>
                <div v-if="myQuotation.items?.length" class="mt-4 overflow-x-auto">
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
                            <tr v-for="(qi, i) in myQuotation.items" :key="qi.id || i">
                                <td>{{ qi.name }}</td>
                                <td class="text-right">{{ qi.quantity }}</td>
                                <td>{{ qi.unit }}</td>
                                <td class="text-right">{{ rupiah(qi.unit_price) }}</td>
                                <td class="text-right">{{ rupiah(qi.total_price) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Form penawaran -->
            <section v-else-if="canSubmit" class="card p-5">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-slate-800">Formulir Penawaran</h2>
                    <p class="text-sm text-slate-500">Isi harga satuan untuk setiap item, lalu kirim penawaran Anda.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="text-right">Qty</th>
                                <th>Satuan</th>
                                <th class="text-right">Harga Satuan (Rp)</th>
                                <th class="text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="it in rfq.items" :key="it.id">
                                <td>
                                    <p class="font-medium text-slate-800">{{ it.name }}</p>
                                    <p class="text-xs text-slate-400">{{ it.specification || '' }}</p>
                                </td>
                                <td class="text-right">{{ it.quantity }}</td>
                                <td>{{ it.unit }}</td>
                                <td class="text-right">
                                    <input
                                        v-model.number="prices[it.id]"
                                        type="number"
                                        min="0"
                                        step="any"
                                        class="input text-right"
                                        placeholder="0"
                                    />
                                </td>
                                <td class="whitespace-nowrap text-right">
                                    {{ rupiah(Number(it.quantity) * Number(prices[it.id] || 0)) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="label">Total Penawaran (Rp)</label>
                        <input class="input" :value="rupiah(totalAmount)" readonly />
                    </div>
                    <div>
                        <label class="label">Penawaran Berlaku Sampai</label>
                        <input v-model="form.valid_until" type="date" class="input" />
                    </div>
                    <div>
                        <label class="label">Dokumen Pendukung (opsional)</label>
                        <input type="file" class="input" @change="onDocument" />
                    </div>
                </div>

                <div class="mt-4">
                    <label class="label">Catatan</label>
                    <textarea
                        v-model="form.notes"
                        rows="3"
                        class="input"
                        placeholder="Catatan tambahan untuk panitia…"
                    ></textarea>
                </div>

                <div class="mt-4 flex justify-end">
                    <button class="btn-primary" :disabled="saving" @click="submitQuotation">
                        {{ saving ? 'Mengirim…' : 'Kirim Penawaran' }}
                    </button>
                </div>
            </section>

            <!-- Klarifikasi / tanya jawab -->
            <section class="card p-5">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-slate-800">Tanya Jawab (Klarifikasi)</h2>
                    <p class="text-sm text-slate-500">Ajukan pertanyaan mengenai spesifikasi atau ketentuan RFQ ini.</p>
                </div>

                <div v-if="!clarifications.length" class="mb-4 text-sm text-slate-400">
                    Belum ada pertanyaan.
                </div>
                <div class="space-y-3">
                    <div v-for="c in clarifications" :key="c.id" class="rounded-lg border border-slate-200 p-4">
                        <div class="flex items-center justify-between gap-2 text-xs text-slate-400">
                            <span>{{ c.asker?.name || c.vendor?.company_name || 'Vendor' }}</span>
                            <span>{{ tanggal(c.created_at) }}</span>
                        </div>
                        <p class="mt-1.5 text-sm text-slate-800">{{ c.question }}</p>
                        <div v-if="c.answer" class="mt-2 rounded-md bg-emerald-50 p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">
                                Jawaban Panitia • {{ tanggal(c.answered_at) }}
                            </p>
                            <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ c.answer }}</p>
                        </div>
                        <p v-else class="mt-2 text-xs text-amber-600">Menunggu jawaban panitia…</p>
                    </div>
                </div>

                <form class="mt-4 flex flex-col gap-2 sm:flex-row" @submit.prevent="askQuestion">
                    <input
                        v-model="question"
                        class="input"
                        placeholder="Tulis pertanyaan Anda…"
                        maxlength="2000"
                    />
                    <button
                        class="btn-primary whitespace-nowrap"
                        :disabled="asking || !question.trim()"
                    >
                        {{ asking ? 'Mengirim…' : 'Kirim Pertanyaan' }}
                    </button>
                </form>
            </section>
        </template>
    </div>
</template>

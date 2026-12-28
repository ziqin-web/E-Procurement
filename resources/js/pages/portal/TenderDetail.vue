<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import api from '@/api';
import StatusBadge from '../../components/StatusBadge.vue';
import { rupiah, tanggal, statusLabel } from '../../utils';

const route = useRoute();
const id = route.params.id;

const tender = ref(null);
const registered = ref(false);
const mySubmission = ref(null);
const biddingClosed = ref(false);
const canRegister = ref(false);
const canSubmitBid = ref(false);
const loading = ref(true);

const registering = ref(false);
const submitting = ref(false);
const form = ref({ bid_amount: null, notes: '', technical_doc: null, commercial_doc: null });

const docTypes = { rks: 'RKS', hps: 'HPS', contract: 'Kontrak', other: 'Lainnya' };
const participantStatuses = {
    registered: 'Terdaftar',
    approved: 'Disetujui',
    disqualified: 'Diskualifikasi',
    withdrawn: 'Ditarik',
};

const fileUrl = (p) => {
    if (!p) return null;
    if (/^https?:\/\//.test(p) || p.startsWith('/')) return p;
    return '/storage/' + p;
};

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get(`/portal/tenders/${id}`);
        tender.value = data.tender;
        registered.value = !!data.registered;
        mySubmission.value = data.my_submission;
        biddingClosed.value = !!data.bidding_closed;
        canRegister.value = !!data.can_register;
        canSubmitBid.value = !!data.can_submit_bid;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat detail tender.');
    } finally {
        loading.value = false;
    }
};

const jadwal = computed(() => {
    const t = tender.value;
    if (!t) return [];
    return [
        { label: 'Terbit', value: t.publish_at },
        { label: 'Tutup Pendaftaran', value: t.registration_close_at },
        { label: 'Aanwijzing', value: t.aanwijzing_at },
        { label: 'Batas Penawaran', value: t.bid_close_at },
        { label: 'Buka Penawaran', value: t.bid_open_at },
    ];
});

const register = async () => {
    if (!confirm('Daftarkan perusahaan Anda sebagai peserta tender ini?')) return;
    registering.value = true;
    try {
        await api.post(`/tenders/${id}/register`);
        alert('Pendaftaran berhasil. Menunggu verifikasi panitia.');
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal mendaftar tender.');
    } finally {
        registering.value = false;
    }
};

const onFile = (key) => (e) => {
    form.value[key] = e.target.files?.[0] || null;
};

const submitBid = async () => {
    if (!form.value.bid_amount && form.value.bid_amount !== 0) {
        alert('Nilai penawaran wajib diisi.');
        return;
    }
    submitting.value = true;
    try {
        const fd = new FormData();
        fd.append('bid_amount', String(form.value.bid_amount));
        fd.append('notes', form.value.notes || '');
        if (form.value.technical_doc) fd.append('technical_doc', form.value.technical_doc);
        if (form.value.commercial_doc) fd.append('commercial_doc', form.value.commercial_doc);

        await api.post(`/tenders/${id}/bids`, fd);
        alert('Penawaran berhasil dikirim dan tersegel.');
        form.value = { bid_amount: null, notes: '', technical_doc: null, commercial_doc: null };
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal mengirim penawaran.');
    } finally {
        submitting.value = false;
    }
};

onMounted(load);
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <RouterLink to="/portal/opportunities" class="btn-secondary btn-sm">← Kembali</RouterLink>
                <div>
                    <h1 class="text-2xl font-bold text-slate-800">{{ tender?.title || 'Detail Tender' }}</h1>
                    <p class="text-sm text-slate-500">
                        {{ tender?.number || '-' }} • {{ tender?.division?.name || '-' }}
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span
                    v-if="tender"
                    class="badge"
                    :class="tender.tender_type === 'limited' ? 'bg-amber-100 text-amber-700' : 'bg-sky-100 text-sky-700'"
                >
                    {{ tender.tender_type === 'limited' ? 'Tender Terbatas' : 'Tender Open' }}
                </span>
                <StatusBadge v-if="tender" :status="tender.status" />
            </div>
        </div>

        <!-- banner info status -->
        <div
            v-if="registered"
            class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
        >
            ✅ Anda <strong>terdaftar</strong> sebagai peserta tender ini.
            <span v-if="biddingClosed"> Batas penawaran sudah lewat.</span>
        </div>
        <div
            v-else-if="canRegister"
            class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800"
        >
            ℹ️ Pendaftaran masih dibuka.
            <button class="btn-primary btn-sm ml-2" :disabled="registering" @click="register">
                {{ registering ? 'Mendaftar…' : 'Daftar sebagai Peserta' }}
            </button>
        </div>
        <div
            v-else
            class="rounded-lg border border-slate-200 bg-slate-100 px-4 py-3 text-sm text-slate-700"
        >
            Pendaftaran peserta tidak tersedia untuk Anda saat ini
            <span v-if="tender?.tender_type === 'limited'"> — tender terbatas hanya untuk vendor terundang.</span>.
        </div>

        <div v-if="loading" class="card p-5 text-sm text-slate-400">Memuat data tender…</div>

        <template v-else-if="tender">
            <!-- info & jadwal -->
            <section class="card p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-800">Informasi Tender</h2>
                <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="label">Nomor</p>
                        <p class="text-sm text-slate-800">{{ tender.number }}</p>
                    </div>
                    <div>
                        <p class="label">Judul</p>
                        <p class="text-sm text-slate-800">{{ tender.title }}</p>
                    </div>
                    <div>
                        <p class="label">Divisi</p>
                        <p class="text-sm text-slate-800">{{ tender.division?.name || '-' }}</p>
                    </div>
                    <div>
                        <p class="label">Anggaran</p>
                        <p class="text-sm font-semibold text-slate-800">{{ rupiah(tender.estimated_budget) }}</p>
                    </div>
                    <div>
                        <p class="label">Lokasi</p>
                        <p class="text-sm text-slate-800">{{ tender.location || '-' }}</p>
                    </div>
                    <div>
                        <p class="label">Status</p>
                        <StatusBadge :status="tender.status" />
                    </div>
                </div>
                <div v-if="tender.description" class="mt-4 border-t border-slate-100 pt-4">
                    <p class="label">Keterangan</p>
                    <p class="whitespace-pre-line text-sm text-slate-600">{{ tender.description }}</p>
                </div>
            </section>

            <!-- Jadwal -->
            <section class="card p-5">
                <h2 class="mb-4 text-base font-semibold text-slate-800">Jadwal Tender</h2>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div v-for="j in jadwal" :key="j.label" class="rounded-lg border border-slate-200 p-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ j.label }}</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ tanggal(j.value) }}</p>
                    </div>
                </div>
            </section>

            <!-- Item kebutuhan -->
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
                            <tr v-if="!tender.items?.length">
                                <td colspan="5" class="py-6 text-center text-slate-400">Belum ada item.</td>
                            </tr>
                            <tr v-for="it in tender.items" :key="it.id">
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

            <!-- Dokumen tender -->
            <section class="card overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-3.5">
                    <h2 class="text-base font-semibold text-slate-800">Dokumen Tender</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Dokumen</th>
                                <th>Jenis</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!tender.documents?.length">
                                <td colspan="3" class="py-6 text-center text-slate-400">Belum ada dokumen.</td>
                            </tr>
                            <tr v-for="doc in tender.documents" :key="doc.id">
                                <td class="font-medium text-slate-800">{{ doc.title }}</td>
                                <td>
                                    <span class="badge bg-slate-100 text-slate-600">
                                        {{ docTypes[doc.doc_type] || doc.doc_type }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <a
                                        v-if="fileUrl(doc.file_path)"
                                        :href="fileUrl(doc.file_path)"
                                        target="_blank"
                                        rel="noopener"
                                        class="btn-secondary btn-sm"
                                    >
                                        Unduh
                                    </a>
                                    <span v-else class="text-xs text-slate-400">-</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Peserta -->
            <section class="card overflow-hidden">
                <div class="border-b border-slate-200 px-5 py-3.5">
                    <h2 class="text-base font-semibold text-slate-800">Daftar Peserta</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr>
                                <th>Vendor</th>
                                <th>Terdaftar</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!tender.participants?.length">
                                <td colspan="3" class="py-6 text-center text-slate-400">Belum ada peserta.</td>
                            </tr>
                            <tr v-for="p in tender.participants" :key="p.id">
                                <td class="font-medium text-slate-800">
                                    {{ p.vendor?.company_name || `Vendor #${p.vendor_id}` }}
                                </td>
                                <td>{{ tanggal(p.registered_at) }}</td>
                                <td>
                                    <span
                                        class="badge"
                                        :class="
                                            p.status === 'disqualified'
                                                ? 'bg-red-100 text-red-700'
                                                : p.status === 'approved'
                                                  ? 'bg-emerald-100 text-emerald-700'
                                                  : 'bg-slate-100 text-slate-600'
                                        "
                                    >
                                        {{ participantStatuses[p.status] || p.status }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Status penawaran saya -->
            <section v-if="mySubmission" class="card border-emerald-200 p-5">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-800">Penawaran Saya</h2>
                    <div class="flex items-center gap-2">
                        <span
                            class="badge"
                            :class="mySubmission.is_locked ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700'"
                        >
                            {{ mySubmission.is_locked ? 'Terkunci 🔒' : 'Terbuka' }}
                        </span>
                        <StatusBadge :status="mySubmission.status" />
                    </div>
                </div>

                <div class="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <p class="label">Nilai Penawaran</p>
                        <p class="text-sm font-semibold text-slate-800">
                            {{ mySubmission.bid_amount != null ? rupiah(mySubmission.bid_amount) : 'Tersegel' }}
                        </p>
                    </div>
                    <div>
                        <p class="label">Dikirim Pada</p>
                        <p class="text-sm text-slate-800">{{ tanggal(mySubmission.submitted_at) }}</p>
                    </div>
                    <div>
                        <p class="label">Status</p>
                        <p class="text-sm text-slate-800">{{ statusLabel(mySubmission.status) }}</p>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <p class="label">Catatan</p>
                        <p class="whitespace-pre-line text-sm text-slate-600">{{ mySubmission.notes || '-' }}</p>
                    </div>
                </div>

                <p
                    v-if="mySubmission.is_locked"
                    class="mt-4 rounded-md bg-slate-100 px-3 py-2 text-xs text-slate-600"
                >
                    🔒 <strong>Terkunci sampai batas waktu.</strong> Penawaran Anda disegel dan tidak dapat diubah
                    sampai batas waktu penawaran; nilai akan dibuka pada pembukaan penawaran serentak
                    <span v-if="tender.bid_open_at"> ({{ tanggal(tender.bid_open_at) }})</span>.
                </p>
            </section>

            <!-- Form kirim penawaran -->
            <section v-else-if="canSubmitBid" class="card p-5">
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-slate-800">Kirim Penawaran Elektronik</h2>
                    <p class="text-sm text-slate-500">
                        Pastikan nilai penawaran dan dokumen sudah benar — penawaran tersegel setelah dikirim.
                    </p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Nilai Penawaran (Rp) *</label>
                        <input
                            v-model.number="form.bid_amount"
                            type="number"
                            min="0"
                            step="any"
                            class="input"
                            placeholder="0"
                        />
                    </div>
                    <div>
                        <label class="label">Catatan</label>
                        <input v-model="form.notes" class="input" placeholder="Catatan untuk panitia (opsional)" />
                    </div>
                    <div>
                        <label class="label">Dokumen Teknis</label>
                        <input type="file" class="input" @change="onFile('technical_doc')" />
                    </div>
                    <div>
                        <label class="label">Dokumen Komersial</label>
                        <input type="file" class="input" @change="onFile('commercial_doc')" />
                    </div>
                </div>

                <div class="mt-4 flex justify-end">
                    <button class="btn-primary" :disabled="submitting" @click="submitBid">
                        {{ submitting ? 'Mengirim…' : 'Kirim Penawaran 🔒' }}
                    </button>
                </div>
            </section>

            <section
                v-else-if="biddingClosed"
                class="card p-5 text-sm text-slate-500"
            >
                Batas waktu penawaran sudah lewat — pengiriman penawaran ditutup.
            </section>

            <section v-else class="card p-5 text-sm text-slate-500">
                Anda belum dapat mengirim penawaran. <span v-if="!registered">Daftar sebagai peserta terlebih dahulu.</span>
            </section>
        </template>
    </div>
</template>

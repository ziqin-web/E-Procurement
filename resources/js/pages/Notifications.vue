<script setup>
import { ref, onMounted } from 'vue';
import api from '@/api';
import { tanggal } from '../utils';

const rows = ref([]);
const loading = ref(false);
const unread = ref(0);
const tab = ref('all'); // all | unread

const load = async () => {
    loading.value = true;
    try {
        const { data } = await api.get('/notifications', {
            params: tab.value === 'unread' ? { unread: 1 } : {},
        });
        rows.value = data.data || data;
        unread.value = data.unread ?? 0;
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal memuat notifikasi');
    } finally {
        loading.value = false;
    }
};

const switchTab = (t) => {
    tab.value = t;
    load();
};

const titleOf = (n) =>
    n.data?.title || n.title || n.data?.subject || String(n.type || 'Notifikasi').split('\\').pop();

const messageOf = (n) =>
    n.data?.message || n.data?.description || n.data?.body || n.message || '';

const markRead = async (n) => {
    if (n.read_at) return;
    try {
        const { data } = await api.post(`/notifications/${n.id}/read`);
        unread.value = data.unread ?? Math.max(0, unread.value - 1);
        n.read_at = new Date().toISOString();
        if (tab.value === 'unread') await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menandai notifikasi dibaca');
    }
};

const markAllRead = async () => {
    try {
        const { data } = await api.post('/notifications/read-all');
        unread.value = data.unread ?? 0;
        await load();
    } catch (e) {
        alert(e.response?.data?.message || 'Gagal menandai semua notifikasi dibaca');
    }
};

const tabClass = (active) =>
    active
        ? 'border-b-2 border-blue-600 px-4 py-2 text-sm font-semibold text-blue-600'
        : 'border-b-2 border-transparent px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700';

onMounted(load);
</script>

<template>
    <div>
        <!-- Header -->
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-slate-800">Notifikasi</h2>
                <p class="text-sm text-slate-500">
                    {{ unread }} notifikasi belum dibaca.
                </p>
            </div>
            <button class="btn-secondary" :disabled="!unread" @click="markAllRead">
                Tandai Semua Dibaca
            </button>
        </div>

        <!-- Tab -->
        <div class="mb-4 flex border-b border-slate-200">
            <button :class="tabClass(tab === 'all')" @click="switchTab('all')">Semua</button>
            <button :class="tabClass(tab === 'unread')" @click="switchTab('unread')">
                Belum Dibaca ({{ unread }})
            </button>
        </div>

        <!-- Daftar -->
        <div class="card overflow-hidden">
            <div v-if="loading" class="p-10 text-center text-slate-400">Memuat notifikasi…</div>

            <ul v-else-if="rows.length" class="divide-y divide-slate-100">
                <li
                    v-for="n in rows"
                    :key="n.id"
                    class="flex items-start gap-3 px-5 py-4 transition-colors"
                    :class="n.read_at ? 'bg-white' : 'bg-blue-50/50'"
                >
                    <span
                        class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full"
                        :class="n.read_at ? 'bg-slate-300' : 'bg-blue-500'"
                    ></span>

                    <div class="min-w-0 grow">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-semibold" :class="n.read_at ? 'text-slate-700' : 'text-slate-900'">
                                {{ titleOf(n) }}
                            </p>
                            <span
                                v-if="!n.read_at"
                                class="badge bg-blue-100 text-blue-700"
                            >Baru</span>
                        </div>
                        <p v-if="messageOf(n)" class="mt-0.5 text-sm text-slate-500">
                            {{ messageOf(n) }}
                        </p>
                        <p class="mt-1 text-xs text-slate-400">{{ tanggal(n.created_at) }}</p>
                    </div>

                    <button
                        v-if="!n.read_at"
                        class="btn-secondary btn-sm shrink-0"
                        @click="markRead(n)"
                    >
                        Tandai Dibaca
                    </button>
                </li>
            </ul>

            <div v-else class="p-10 text-center text-slate-400">
                {{ tab === 'unread' ? 'Tidak ada notifikasi belum dibaca.' : 'Belum ada notifikasi.' }}
            </div>
        </div>
    </div>
</template>

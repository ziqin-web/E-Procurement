<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router';
import api from '../api';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const sidebarOpen = ref(false);
const notifOpen = ref(false);
const notifications = ref([]);
const unread = ref(0);

const menu = computed(() => [
    {
        group: 'Umum',
        items: [
            { to: '/dashboard', label: 'Dashboard', icon: '▦' },
            { to: '/notifications', label: 'Notifikasi', icon: '🔔', badge: unread.value },
        ],
    },
    {
        group: 'Perencanaan',
        items: [
            { to: '/planning', label: 'Procurement Planning', icon: '📅' },
            { to: '/requisitions', label: 'Purchase Requisition', icon: '📝' },
            { to: '/approvals', label: 'Approval', icon: '✅' },
        ],
    },
    {
        group: 'Pengadaan',
        items: [
            { to: '/rfqs', label: 'E-Sourcing / RFQ', icon: '📮' },
            { to: '/tenders', label: 'E-Tendering', icon: '🏛️' },
            { to: '/evaluations', label: 'Bid Evaluation', icon: '⚖️' },
        ],
    },
    {
        group: 'Kontrak & Pengiriman',
        items: [
            { to: '/purchase-orders', label: 'Purchase Order', icon: '🧾' },
            { to: '/contracts', label: 'Contract', icon: '📄' },
            { to: '/receipts', label: 'Penerimaan (BAST)', icon: '📦' },
            { to: '/invoices', label: 'Invoice', icon: '💰' },
        ],
    },
    {
        group: 'Vendor & Laporan',
        items: [
            { to: '/vendors', label: 'Vendor Management', icon: '🏢' },
            { to: '/performance', label: 'Vendor Performance', icon: '📈' },
            { to: '/reports', label: 'Reporting & Analytics', icon: '📊' },
        ],
    },
    {
        group: 'Administrasi',
        items: [
            { to: '/master', label: 'Master Data', icon: '🗂️' },
            { to: '/admin', label: 'System Administration', icon: '⚙️' },
        ],
    },
]);

const loadNotifications = async () => {
    try {
        const { data } = await api.get('/notifications');
        notifications.value = data.data || [];
        unread.value = data.unread || 0;
    } catch {
        /* diamkan */
    }
};

const markAll = async () => {
    try {
        await api.post('/notifications/read-all');
        notifications.value = notifications.value.map((n) => ({ ...n, read_at: new Date().toISOString() }));
        unread.value = 0;
    } catch {
        /* diamkan */
    }
};

const openNotif = async (n) => {
    notifOpen.value = false;
    if (!n.read_at) {
        try {
            await api.post(`/notifications/${n.id}/read`);
            unread.value = Math.max(0, unread.value - 1);
        } catch {
            /* diamkan */
        }
    }
    if (n.url) router.push(n.url);
};

const pageTitle = computed(() => route.meta.title || '');

onMounted(loadNotifications);
setInterval(loadNotifications, 60000);
</script>

<template>
    <div class="flex min-h-screen bg-slate-100">
        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-40 w-64 transform border-r border-slate-800 bg-slate-900 text-slate-300 transition-transform lg:static lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-16 items-center gap-2 border-b border-slate-800 px-5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-600 text-sm font-bold text-white">E</span>
                <div>
                    <p class="text-sm font-bold text-white">E-Procurement</p>
                    <p class="text-[10px] uppercase tracking-widest text-slate-500">Pengadaan Swasta</p>
                </div>
            </div>

            <nav class="h-[calc(100vh-4rem)] space-y-4 overflow-y-auto px-3 py-4 text-sm">
                <div v-for="section in menu" :key="section.group">
                    <p class="mb-1 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-500">
                        {{ section.group }}
                    </p>
                    <RouterLink
                        v-for="item in section.items"
                        :key="item.to"
                        :to="item.to"
                        class="mb-0.5 flex items-center gap-2.5 rounded-md px-3 py-2 transition hover:bg-slate-800 hover:text-white"
                        :class="route.path.startsWith(item.to) ? 'bg-blue-600 text-white shadow-sm' : ''"
                        @click="sidebarOpen = false"
                    >
                        <span class="w-4 text-center text-xs">{{ item.icon }}</span>
                        <span class="flex-1">{{ item.label }}</span>
                        <span
                            v-if="item.badge"
                            class="rounded-full bg-red-500 px-1.5 py-0.5 text-[10px] font-bold text-white"
                        >{{ item.badge }}</span>
                    </RouterLink>
                </div>

                <a
                    href="/panduan"
                    class="mt-2 flex items-center gap-2.5 rounded-md border border-slate-700 px-3 py-2 text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    @click="sidebarOpen = false"
                >
                    <span class="w-4 text-center text-xs">📘</span>
                    <span class="flex-1">Buku Panduan (PDF)</span>
                </a>
            </nav>
        </aside>

        <div v-if="sidebarOpen" class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden" @click="sidebarOpen = false"></div>

        <!-- Konten -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 lg:px-6">
                <div class="flex items-center gap-3">
                    <button class="rounded-md p-2 text-slate-500 hover:bg-slate-100 lg:hidden" @click="sidebarOpen = !sidebarOpen">
                        ☰
                    </button>
                    <div>
                        <h1 class="text-base font-semibold text-slate-800">{{ pageTitle }}</h1>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Lonceng notifikasi -->
                    <div class="relative">
                        <button
                            class="relative rounded-md p-2 text-slate-500 hover:bg-slate-100"
                            @click="notifOpen = !notifOpen"
                        >
                            🔔
                            <span
                                v-if="unread"
                                class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white"
                            >{{ unread > 9 ? '9+' : unread }}</span>
                        </button>

                        <div
                            v-if="notifOpen"
                            class="absolute right-0 mt-2 w-80 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl"
                        >
                            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-2.5">
                                <span class="text-sm font-semibold">Notifikasi</span>
                                <button class="text-xs text-blue-600 hover:underline" @click="markAll">Tandai semua</button>
                            </div>
                            <div class="max-h-80 overflow-y-auto">
                                <p v-if="!notifications.length" class="px-4 py-6 text-center text-sm text-slate-400">
                                    Belum ada notifikasi.
                                </p>
                                <button
                                    v-for="n in notifications"
                                    :key="n.id"
                                    class="block w-full border-b border-slate-50 px-4 py-3 text-left hover:bg-slate-50"
                                    :class="n.read_at ? 'opacity-60' : ''"
                                    @click="openNotif(n)"
                                >
                                    <p class="text-sm font-medium text-slate-800">{{ n.data?.title }}</p>
                                    <p class="mt-0.5 line-clamp-2 text-xs text-slate-500">{{ n.data?.message }}</p>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- User -->
                    <div class="flex items-center gap-2 border-l border-slate-200 pl-3">
                        <div class="hidden text-right sm:block">
                            <p class="text-sm font-semibold leading-4 text-slate-700">{{ auth.name }}</p>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">{{ auth.roles.join(', ') }}</p>
                        </div>
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-sm font-bold text-blue-700">
                            {{ auth.name.charAt(0) }}
                        </span>
                        <button class="btn-secondary btn-sm" @click="auth.logout()">Keluar</button>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 lg:p-6">
                <RouterView />
            </main>
        </div>
    </div>
</template>

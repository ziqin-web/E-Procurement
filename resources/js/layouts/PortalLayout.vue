<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink, RouterView, useRoute } from 'vue-router';
import api from '../api';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const route = useRoute();
const sidebarOpen = ref(false);
const unread = ref(0);

const menu = [
    { to: '/portal/opportunities', label: 'Peluang Pengadaan', icon: '🔍' },
    { to: '/portal/purchase-orders', label: 'Purchase Order', icon: '🧾' },
    { to: '/portal/contracts', label: 'Kontrak', icon: '📄' },
    { to: '/portal/invoices', label: 'Invoice', icon: '💰' },
    { to: '/portal/profile', label: 'Profil & Legalitas', icon: '🏢' },
];

const pageTitle = computed(() => route.meta.title || 'Vendor Portal');

const loadNotif = async () => {
    try {
        const { data } = await api.get('/notifications');
        unread.value = data.unread || 0;
    } catch {
        /* diamkan */
    }
};

onMounted(loadNotif);
setInterval(loadNotif, 60000);
</script>

<template>
    <div class="flex min-h-screen bg-slate-100">
        <aside
            class="fixed inset-y-0 left-0 z-40 w-64 transform border-r border-slate-800 bg-slate-900 text-slate-300 transition-transform lg:static lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-16 items-center gap-2 border-b border-slate-800 px-5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-sm font-bold text-white">V</span>
                <div>
                    <p class="text-sm font-bold text-white">Vendor Portal</p>
                    <p class="text-[10px] uppercase tracking-widest text-slate-500">E-Procurement</p>
                </div>
            </div>

            <nav class="space-y-1 px-3 py-4 text-sm">
                <RouterLink
                    v-for="item in menu"
                    :key="item.to"
                    :to="item.to"
                    class="mb-0.5 flex items-center gap-2.5 rounded-md px-3 py-2 transition hover:bg-slate-800 hover:text-white"
                    :class="route.path.startsWith(item.to) ? 'bg-emerald-600 text-white' : ''"
                    @click="sidebarOpen = false"
                >
                    <span class="w-4 text-center text-xs">{{ item.icon }}</span>
                    <span>{{ item.label }}</span>
                </RouterLink>

                <a
                    href="/panduan"
                    class="mt-2 flex items-center gap-2.5 rounded-md border border-slate-700 px-3 py-2 text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    @click="sidebarOpen = false"
                >
                    <span class="w-4 text-center text-xs">📘</span>
                    <span>Buku Panduan (PDF)</span>
                </a>
            </nav>
        </aside>

        <div v-if="sidebarOpen" class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden" @click="sidebarOpen = false"></div>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 lg:px-6">
                <div class="flex items-center gap-3">
                    <button class="rounded-md p-2 text-slate-500 hover:bg-slate-100 lg:hidden" @click="sidebarOpen = !sidebarOpen">☰</button>
                    <h1 class="text-base font-semibold text-slate-800">{{ pageTitle }}</h1>
                </div>
                <div class="flex items-center gap-3">
                    <RouterLink to="/portal/opportunities" class="relative rounded-md p-2 text-slate-500 hover:bg-slate-100">
                        🔔
                        <span
                            v-if="unread"
                            class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white"
                        >{{ unread > 9 ? '9+' : unread }}</span>
                    </RouterLink>
                    <div class="flex items-center gap-2 border-l border-slate-200 pl-3">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-700">
                            {{ auth.name.charAt(0) }}
                        </span>
                        <div class="hidden text-right sm:block">
                            <p class="text-sm font-semibold leading-4 text-slate-700">{{ auth.name }}</p>
                            <p class="text-[11px] text-slate-400">Vendor</p>
                        </div>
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

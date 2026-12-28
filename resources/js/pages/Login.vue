<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const router = useRouter();

const email = ref('admin@company.test');
const password = ref('');
const error = ref('');

const submit = async () => {
    error.value = '';
    try {
        await auth.login(email.value, password.value);
        router.push(auth.isVendor ? '/portal' : '/dashboard');
    } catch (e) {
        error.value = e.response?.data?.message || auth.error || 'Login gagal.';
    }
};
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-slate-900 p-4">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-600 text-2xl font-black text-white shadow-lg shadow-blue-600/30">
                    E
                </span>
                <h1 class="mt-4 text-2xl font-bold text-white">E-Procurement</h1>
                <p class="mt-1 text-sm text-slate-400">Sistem Pengadaan Elektronik — {{ new Date().getFullYear() }}</p>
            </div>

            <form class="card p-6" @submit.prevent="submit">
                <h2 class="mb-4 text-lg font-semibold text-slate-800">Masuk ke Akun Anda</h2>

                <div v-if="error" class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ error }}
                </div>

                <div class="mb-4">
                    <label class="label">Email</label>
                    <input v-model="email" type="email" class="input" placeholder="nama@perusahaan.co.id" required autofocus />
                </div>

                <div class="mb-5">
                    <label class="label">Password</label>
                    <input v-model="password" type="password" class="input" placeholder="••••••••" required />
                </div>

                <button type="submit" class="btn-primary w-full justify-center" :disabled="auth.loading">
                    {{ auth.loading ? 'Memproses…' : 'Masuk' }}
                </button>

                <p class="mt-4 text-center text-sm text-slate-500">
                    Belum punya akun vendor?
                    <RouterLink to="/register" class="font-semibold text-blue-600 hover:underline">Daftar Vendor</RouterLink>
                </p>
            </form>

            <div class="mt-4 rounded-lg border border-slate-700 bg-slate-800/60 p-4 text-xs text-slate-400">
                <p class="mb-1 font-semibold uppercase tracking-wider text-slate-500">Akun Demo</p>
                <p>admin@company.test — Administrator</p>
                <p>manager@company.test — Manajer Pengadaan</p>
                <p>officer@company.test — Procurement Officer</p>
                <p>finance@company.test — Keuangan</p>
                <p>vendor@company.test — Vendor Portal</p>
                <p class="mt-1 text-slate-500">Password semua akun: <code class="rounded bg-slate-700 px-1">password</code></p>
            </div>
        </div>
    </div>
</template>

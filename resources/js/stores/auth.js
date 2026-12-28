import { defineStore } from 'pinia';
import api from '../api';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        user: JSON.parse(localStorage.getItem('eproc_user') || 'null'),
        token: localStorage.getItem('eproc_token') || null,
        loading: false,
        error: null,
    }),

    getters: {
        isAuthenticated: (state) => !!state.token && !!state.user,
        roles: (state) => state.user?.roles || [],
        isVendor: (state) => (state.user?.roles || []).includes('vendor'),
        can: (state) => (permission) => (state.user?.permissions || []).includes(permission),
        name: (state) => state.user?.name || '',
    },

    actions: {
        async login(email, password) {
            this.loading = true;
            this.error = null;
            try {
                const { data } = await api.post('/login', { email, password });
                this.token = data.token;
                this.user = data.user;
                localStorage.setItem('eproc_token', data.token);
                localStorage.setItem('eproc_user', JSON.stringify(data.user));
                return data;
            } catch (e) {
                this.error = e.response?.data?.message || 'Login gagal. Periksa email & password.';
                throw e;
            } finally {
                this.loading = false;
            }
        },

        async fetchMe() {
            try {
                const { data } = await api.get('/me');
                this.user = data.user || data;
                localStorage.setItem('eproc_user', JSON.stringify(this.user));
            } catch {
                // token tidak valid, biarkan guard yang handle
            }
        },

        async logout() {
            try {
                await api.post('/logout');
            } catch {
                /* abaikan */
            }
            this.token = null;
            this.user = null;
            localStorage.removeItem('eproc_token');
            localStorage.removeItem('eproc_user');
            window.location.href = '/login';
        },
    },
});

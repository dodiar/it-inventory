import { defineStore } from 'pinia';
import api from '@/services/api';

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    initialized: false,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => Boolean(state.user),
    roleCode: (state) => state.user?.role?.code || null,
    isAdmin() {
      return this.roleCode === 'ADMIN';
    },
    canWrite() {
      return ['ADMIN', 'IT_STAFF'].includes(this.roleCode);
    },
    isViewer() {
      return this.roleCode === 'VIEWER';
    },
  },

  actions: {
    clearSession() {
      this.user = null;
      this.initialized = true;
    },

    async fetchMe() {
      this.loading = true;
      try {
        const { data } = await api.get('/api/v1/me');
        this.user = data.data;
      } catch {
        this.user = null;
      } finally {
        this.initialized = true;
        this.loading = false;
      }
    },

    async login({ email, password }) {
      await api.get('/sanctum/csrf-cookie');
      const { data } = await api.post('/api/v1/auth/login', { email, password });
      this.user = data.data.user;
      this.initialized = true;
      return this.user;
    },

    async logout() {
      try {
        await api.post('/api/v1/auth/logout');
      } finally {
        this.user = null;
        this.initialized = true;
      }
    },
  },
});

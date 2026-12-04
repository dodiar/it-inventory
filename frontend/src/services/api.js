import axios from 'axios';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000',
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
});

export function setupApiInterceptors(authStore, router) {
  api.interceptors.response.use(
    (response) => response,
    async (error) => {
      const status = error.response?.status;
      const url = error.config?.url || '';

      if (
        (status === 401 || status === 419) &&
        !url.includes('/api/v1/me') &&
        !url.includes('/api/v1/auth/login')
      ) {
        authStore.clearSession();
        if (router.currentRoute.value.name !== 'login') {
          await router.push({
            name: 'login',
            query: { redirect: router.currentRoute.value.fullPath },
          });
        }
      }

      return Promise.reject(error);
    }
  );
}

export default api;

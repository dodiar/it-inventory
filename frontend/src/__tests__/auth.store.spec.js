import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';
import api from '@/services/api';
import { useAuthStore } from '@/stores/auth';

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
    interceptors: { response: { use: vi.fn() } },
  },
}));

describe('auth Pinia store', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    localStorage.clear();
    vi.clearAllMocks();
  });

  it('fetches csrf-cookie before login and never stores token in localStorage', async () => {
    api.get.mockResolvedValueOnce({ status: 204 });
    api.post.mockResolvedValueOnce({
      data: {
        data: {
          token: null,
          user: { id: 1, name: 'Admin', email: 'admin@itinventory.local', role: { code: 'ADMIN' } },
        },
      },
    });

    const auth = useAuthStore();
    await auth.login({ email: 'admin@itinventory.local', password: 'secret' });

    expect(api.get).toHaveBeenCalledWith('/sanctum/csrf-cookie');
    expect(api.post).toHaveBeenCalledWith('/api/v1/auth/login', {
      email: 'admin@itinventory.local',
      password: 'secret',
    });
    expect(auth.isAuthenticated).toBe(true);
    expect(auth.isAdmin).toBe(true);
    expect(localStorage.length).toBe(0);
  });
});

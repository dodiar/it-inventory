import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn().mockResolvedValue({ data: { data: [{ id: 1, code: 'LAP', name: 'Laptop' }], meta: null } }),
    post: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
    interceptors: { response: { use: vi.fn() } },
  },
}));

import MasterCrudPage from '@/components/MasterCrudPage.vue';
import { useAuthStore } from '@/stores/auth';

describe('RBAC UI visibility (UI-AL-06)', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
  });

  it('hides create, edit, delete, and trash controls for VIEWER role', async () => {
    const auth = useAuthStore();
    auth.user = { id: 3, name: 'Viewer', role: { code: 'VIEWER' } };
    auth.initialized = true;

    const wrapper = mount(MasterCrudPage, {
      props: {
        title: 'Kategori Barang',
        singular: 'Kategori',
        endpoint: '/api/v1/categories',
        columns: [
          { key: 'code', label: 'Kode' },
          { key: 'name', label: 'Nama' },
        ],
        fields: [
          { key: 'code', label: 'Kode', required: true },
          { key: 'name', label: 'Nama', required: true },
        ],
      },
    });

    await flushPromises();

    const text = wrapper.text();
    expect(text).toContain('Laptop');
    expect(text).not.toContain('+ Tambah Kategori');
    expect(text).not.toContain('Trash');
    expect(text).not.toContain('Edit');
    expect(text).not.toContain('Hapus');
  });
});

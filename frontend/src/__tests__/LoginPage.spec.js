import { beforeEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { createPinia, setActivePinia } from 'pinia';

const loginMock = vi.fn();

vi.mock('vue-router', () => ({
  useRouter: () => ({ push: vi.fn() }),
  useRoute: () => ({ query: {} }),
}));

vi.mock('@/lib/alerts', () => ({
  showSuccess: vi.fn(),
  showError: vi.fn(),
}));

import LoginPage from '@/pages/LoginPage.vue';
import { resolveSafeRedirect } from '@/lib/navigation';
import { useAuthStore } from '@/stores/auth';

describe('LoginPage anti double-submit (UI-AL-08)', () => {
  beforeEach(() => {
    setActivePinia(createPinia());
    loginMock.mockReset();
  });

  it('disables submit button while request is pending to prevent double submission', async () => {
    let resolveLogin;
    loginMock.mockImplementation(
      () =>
        new Promise((resolve) => {
          resolveLogin = resolve;
        })
    );

    const auth = useAuthStore();
    auth.login = loginMock;

    const wrapper = mount(LoginPage);
    await wrapper.find('input[type="email"]').setValue('admin@itinventory.local');
    await wrapper.find('input[type="password"]').setValue('password123');

    await wrapper.find('form').trigger('submit.prevent');
    expect(wrapper.find('button[type="submit"]').attributes('disabled')).toBeDefined();

    await wrapper.find('form').trigger('submit.prevent');
    expect(loginMock).toHaveBeenCalledTimes(1);

    resolveLogin();
  });

  it('sanitizes external/protocol-relative redirect targets to prevent open redirect', () => {
    expect(resolveSafeRedirect('/assets/1')).toBe('/assets/1');
    expect(resolveSafeRedirect('//evil.example')).toBe('/');
    expect(resolveSafeRedirect('https://evil.example/phish')).toBe('/');
    expect(resolveSafeRedirect(undefined)).toBe('/');
  });
});

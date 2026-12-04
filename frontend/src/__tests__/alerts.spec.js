import { describe, expect, it, vi } from 'vitest';

const { fireMock } = vi.hoisted(() => ({
  fireMock: vi.fn(),
}));

vi.mock('sweetalert2', () => ({
  default: {
    mixin: () => ({ fire: fireMock }),
    fire: (...args) => fireMock(...args),
  },
}));

import { confirmAction, showError } from '@/lib/alerts';

describe('alerts utility (Adendum B)', () => {
  it('uses text property (not html) and returns false when cancelled', async () => {
    fireMock.mockResolvedValueOnce({ isConfirmed: false });

    const payload = '<img src=x onerror=alert(1)>';
    const result = await confirmAction({ title: 'Hapus?', text: payload });

    expect(result).toBe(false);
    expect(fireMock).toHaveBeenCalledWith(
      expect.objectContaining({
        text: payload,
      })
    );
    expect(fireMock.mock.calls[0][0].html).toBeUndefined();
  });

  it('passes dynamic error message via text property to prevent XSS', async () => {
    fireMock.mockResolvedValueOnce({ isConfirmed: true });

    const dangerous = '<script>alert(1)</script>';
    await showError(dangerous);

    expect(fireMock).toHaveBeenLastCalledWith(
      expect.objectContaining({
        icon: 'error',
        text: dangerous,
      })
    );
    expect(fireMock.mock.calls.at(-1)[0].html).toBeUndefined();
  });
});

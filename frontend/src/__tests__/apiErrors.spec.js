import { describe, expect, it, vi } from 'vitest';

vi.mock('@/lib/alerts', () => ({
  showError: vi.fn(),
}));

import { mapApiErrorMessage } from '@/services/apiErrors';

describe('apiErrors mapper (Adendum B)', () => {
  it('hides raw SQL / stack traces on 500 errors', () => {
    const msg = mapApiErrorMessage({
      response: {
        status: 500,
        data: { message: 'SQLSTATE[23000]: Integrity constraint violation...' },
      },
    });

    expect(msg).not.toContain('SQLSTATE');
    expect(msg).toBe('Terjadi gangguan pada server. Silakan coba lagi.');
  });

  it('extracts first validation field message on 422', () => {
    const msg = mapApiErrorMessage({
      response: {
        status: 422,
        data: {
          message: 'The given data was invalid.',
          errors: { sku: ['SKU sudah digunakan.'] },
        },
      },
    });

    expect(msg).toBe('SKU sudah digunakan.');
  });

  it('returns safe business conflict message on 409', () => {
    const msg = mapApiErrorMessage({
      response: {
        status: 409,
        data: { message: 'Stok tidak mencukupi.' },
      },
    });

    expect(msg).toBe('Stok tidak mencukupi.');
  });
});

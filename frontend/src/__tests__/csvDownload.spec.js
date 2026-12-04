import { beforeEach, describe, expect, it, vi } from 'vitest';

const { presentApiErrorMock } = vi.hoisted(() => ({
  presentApiErrorMock: vi.fn(),
}));

vi.mock('@/services/api', () => ({
  default: {
    get: vi.fn(),
  },
}));

vi.mock('@/services/apiErrors', () => ({
  presentApiError: presentApiErrorMock,
}));

import api from '@/services/api';
import { downloadCsvReport } from '@/services/csvDownload';

describe('csvDownload helper', () => {
  beforeEach(() => {
    vi.clearAllMocks();
  });

  it('parses JSON validation error from Blob response on 422', async () => {
    const jsonError = {
      message: 'Validation failed',
      errors: { date_to: ['Tanggal akhir harus setelah tanggal awal.'] },
    };

    const blob = {
      text: vi.fn().mockResolvedValue(JSON.stringify(jsonError)),
    };
    Object.setPrototypeOf(blob, Blob.prototype);

    const err = { response: { status: 422, data: blob } };
    api.get.mockRejectedValueOnce(err);

    await downloadCsvReport('/api/v1/reports/stock-ledger', {}, 'ledger.csv');

    expect(err.response.data).toEqual(jsonError);
    expect(presentApiErrorMock).toHaveBeenCalledWith(err);
  });
});

import { showError } from '@/lib/alerts';

export function extractFieldErrors(err) {
  return err?.response?.data?.errors || {};
}

export function mapApiErrorMessage(err) {
  const status = err?.response?.status;

  if (!status) {
    return 'Tidak dapat terhubung ke server. Periksa koneksi Anda.';
  }

  const staticMessages = {
    401: 'Sesi tidak valid. Silakan login ulang.',
    403: 'Anda tidak memiliki izin untuk tindakan ini.',
    404: 'Data tidak ditemukan atau sudah dipindahkan ke Trash.',
    419: 'Sesi keamanan berakhir. Silakan muat ulang dan login kembali.',
    429: 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.',
  };

  if (staticMessages[status]) {
    return staticMessages[status];
  }

  if (status === 409) {
    return err.response?.data?.message || 'Konflik data bisnis atau stok tidak mencukupi.';
  }

  if (status === 422) {
    const validation = err.response?.data?.errors;
    const first = validation && Object.values(validation).flat()[0];
    return first ? String(first) : err.response?.data?.message || 'Periksa kembali isian formulir.';
  }

  return 'Terjadi gangguan pada server. Silakan coba lagi.';
}

export async function presentApiError(err) {
  const message = mapApiErrorMessage(err);
  await showError(message);
  return message;
}

import Swal from 'sweetalert2';

const toast = Swal.mixin({
  toast: true,
  position: 'top-end',
  showConfirmButton: false,
  timer: 2600,
  timerProgressBar: true,
});

export function showSuccess(message) {
  return toast.fire({
    icon: 'success',
    title: String(message ?? 'Berhasil'),
  });
}

export async function confirmAction({
  title = 'Konfirmasi tindakan',
  text = 'Apakah Anda yakin ingin melanjutkan?',
  confirmText = 'Ya, lanjutkan',
  icon = 'warning',
} = {}) {
  const result = await Swal.fire({
    title: String(title),
    text: String(text),
    icon,
    showCancelButton: true,
    confirmButtonText: confirmText,
    cancelButtonText: 'Batal',
    reverseButtons: true,
    focusCancel: true,
  });

  return Boolean(result.isConfirmed);
}

export function showError(message, title = 'Proses gagal') {
  return Swal.fire({
    icon: 'error',
    title: String(title),
    text: String(message ?? 'Terjadi gangguan. Coba lagi.'),
  });
}

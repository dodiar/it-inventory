import Swal from 'sweetalert2';

const toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 2600,
    timerProgressBar: true,
});

function reopenModalFromDataset() {
    const modalId = document.body.dataset.openModal;
    if (!modalId || !window.bootstrap?.Modal) {
        return;
    }

    const modalEl = document.getElementById(modalId);
    if (modalEl) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function initFlashAlerts() {
    const { flashSuccess, flashError } = document.body.dataset;

    if (flashSuccess) {
        toast.fire({
            icon: 'success',
            titleText: String(flashSuccess),
        });
    }

    if (flashError) {
        Swal.fire({
            icon: 'error',
            titleText: 'Proses gagal',
            text: String(flashError),
        }).then(() => {
            reopenModalFromDataset();
        });

        return true;
    }

    return false;
}

function disableSubmitButtons(form) {
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
        btn.disabled = true;
    });
}

function initFormConfirmationAndSubmitGuard() {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === 'true') {
                disableSubmitButtons(form);
                return;
            }

            e.preventDefault();

            Swal.fire({
                titleText: String(form.dataset.confirmTitle || 'Konfirmasi tindakan'),
                text: String(form.dataset.confirm || 'Apakah Anda yakin ingin melanjutkan?'),
                icon: form.dataset.confirmIcon || 'warning',
                showCancelButton: true,
                confirmButtonText: String(form.dataset.confirmBtn || 'Ya, lanjutkan'),
                cancelButtonText: 'Batal',
                reverseButtons: true,
                focusCancel: true,
            }).then((result) => {
                if (result.isConfirmed) {
                    form.dataset.confirmed = 'true';
                    disableSubmitButtons(form);
                    form.submit();
                }
            });
        });
    });

    document.querySelectorAll('form:not([data-confirm])').forEach((form) => {
        if ((form.method || 'get').toLowerCase() === 'get') {
            return;
        }

        form.addEventListener('submit', () => {
            disableSubmitButtons(form);
        });
    });
}

function initAutoReopenModal() {
    reopenModalFromDataset();
}

function initThemeToggle() {
    const applyTheme = (theme) => {
        const normalized = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-bs-theme', normalized);
        localStorage.setItem('ui_theme', normalized);
    };

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-bs-theme') || 'light';
            applyTheme(current === 'dark' ? 'light' : 'dark');
        });
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const selector = btn.getAttribute('data-toggle-password');
            const input = selector ? document.querySelector(selector) : null;
            if (!input) {
                return;
            }
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const hasErrorModal = initFlashAlerts();
    initFormConfirmationAndSubmitGuard();
    if (!hasErrorModal) {
        initAutoReopenModal();
    }
    initThemeToggle();
    initPasswordToggles();
});

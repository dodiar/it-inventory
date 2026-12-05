<header class="navbar navbar-expand-md d-none d-lg-flex d-print-none">
    <div class="container-xl">
        <div class="navbar-nav flex-row order-md-last align-items-center gap-2">
            <button type="button" class="btn btn-icon btn-ghost-secondary" title="Ganti Tema Light/Dark" data-theme-toggle>
                <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="20" height="20" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 3c.132 0 .263 0 .393 0a7.5 7.5 0 0 0 7.92 12.446a9 9 0 1 1 -8.313 -12.454z" /></svg>
            </button>

            <div class="d-flex align-items-center gap-2 px-2">
                <div>
                    <div class="fw-semibold">{{ auth()->user()?->name }}</div>
                    <div class="small text-secondary">{{ auth()->user()?->email }}</div>
                </div>
                <span class="badge bg-azure-lt">{{ auth()->user()?->role?->code }}</span>
            </div>

            <form method="POST" action="{{ route('logout') }}" data-confirm-title="Keluar dari sistem?" data-confirm="Sesi Anda akan diakhiri." data-confirm-btn="Ya, Logout">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm">Logout</button>
            </form>
        </div>
    </div>
</header>

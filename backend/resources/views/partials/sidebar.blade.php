@php
    $roleCode = auth()->user()?->role?->code;
    $isAdmin = $roleCode === 'ADMIN';
@endphp
<aside class="navbar navbar-vertical navbar-expand-lg" data-bs-theme="dark">
    <div class="container-fluid">
        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#sidebar-menu"
            aria-controls="sidebar-menu"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <h1 class="navbar-brand navbar-brand-autodark">
            <a href="{{ route('dashboard') }}" class="text-decoration-none text-white d-flex align-items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 3l8 4.5v9l-8 4.5l-8 -4.5v-9l8 -4.5" /><path d="M12 12l8 -4.5" /><path d="M12 12v9" /><path d="M12 12l-8 -4.5" /></svg>
                <span>IT Inventory</span>
                <span class="badge bg-blue-lt">v1.3</span>
            </a>
        </h1>

        <div class="navbar-nav flex-row d-lg-none align-items-center gap-2">
            <button type="button" class="btn btn-icon btn-ghost-light btn-sm" title="Ganti Tema Light/Dark" data-theme-toggle>
                <svg xmlns="http://www.w3.org/2000/svg" class="icon" width="18" height="18" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 3c.132 0 .263 0 .393 0a7.5 7.5 0 0 0 7.92 12.446a9 9 0 1 1 -8.313 -12.454z" /></svg>
            </button>
            <span class="badge bg-azure-lt">{{ $roleCode }}</span>
            <form method="POST" action="{{ route('logout') }}" data-confirm-title="Keluar dari sistem?" data-confirm="Sesi Anda akan diakhiri." data-confirm-btn="Ya, Logout">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light">Logout</button>
            </form>
        </div>

        <div class="collapse navbar-collapse" id="sidebar-menu">
            <ul class="navbar-nav pt-lg-3">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                        <span class="nav-link-title">Dashboard</span>
                    </a>
                </li>

                <li class="nav-item mt-2">
                    <div class="px-3 text-uppercase text-secondary small fw-bold">Master Data</div>
                </li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('items.*') ? 'active' : '' }}" href="{{ route('items.index') }}"><span class="nav-link-title">Barang (Items)</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" href="{{ route('categories.index') }}"><span class="nav-link-title">Kategori</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('units.*') ? 'active' : '' }}" href="{{ route('units.index') }}"><span class="nav-link-title">Satuan</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('locations.*') ? 'active' : '' }}" href="{{ route('locations.index') }}"><span class="nav-link-title">Lokasi</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}" href="{{ route('departments.index') }}"><span class="nav-link-title">Departemen</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}" href="{{ route('employees.index') }}"><span class="nav-link-title">Pegawai</span></a></li>

                <li class="nav-item mt-2">
                    <div class="px-3 text-uppercase text-secondary small fw-bold">Stok Gudang</div>
                </li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('stock-balances.*') ? 'active' : '' }}" href="{{ route('stock-balances.index') }}"><span class="nav-link-title">Saldo Stok</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('stock-movements.*') ? 'active' : '' }}" href="{{ route('stock-movements.index') }}"><span class="nav-link-title">Mutasi Stok</span></a></li>

                <li class="nav-item mt-2">
                    <div class="px-3 text-uppercase text-secondary small fw-bold">Manajemen Aset</div>
                </li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('assets.*') ? 'active' : '' }}" href="{{ route('assets.index') }}"><span class="nav-link-title">Unit Aset</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('asset-assignments.*') ? 'active' : '' }}" href="{{ route('asset-assignments.index') }}"><span class="nav-link-title">Penugasan Aset</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('maintenance-tickets.*') ? 'active' : '' }}" href="{{ route('maintenance-tickets.index') }}"><span class="nav-link-title">Maintenance</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('asset-retirements.*') ? 'active' : '' }}" href="{{ route('asset-retirements.index') }}"><span class="nav-link-title">Retirement</span></a></li>

                <li class="nav-item mt-2">
                    <div class="px-3 text-uppercase text-secondary small fw-bold">Laporan</div>
                </li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('reports.stock') ? 'active' : '' }}" href="{{ route('reports.stock') }}"><span class="nav-link-title">Laporan Stok</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('reports.assets') ? 'active' : '' }}" href="{{ route('reports.assets') }}"><span class="nav-link-title">Laporan Aset</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('reports.stock-ledger') ? 'active' : '' }}" href="{{ route('reports.stock-ledger') }}"><span class="nav-link-title">Buku Besar Stok</span></a></li>

                @if ($isAdmin)
                    <li class="nav-item mt-2">
                        <div class="px-3 text-uppercase text-secondary small fw-bold">Administrasi</div>
                    </li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}" href="{{ route('audit-logs.index') }}"><span class="nav-link-title">Audit Logs</span></a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}"><span class="nav-link-title">Pengguna</span></a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}" href="{{ route('roles.index') }}"><span class="nav-link-title">Role</span></a></li>
                @endif
            </ul>
        </div>
    </div>
</aside>

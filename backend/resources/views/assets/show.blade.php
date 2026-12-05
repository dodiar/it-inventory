@extends('layouts.app')

@section('title', "Detail Aset {$asset->asset_tag} — IT Inventory")

@php
    $roleCode = auth()->user()?->role?->code;
    $canWrite = in_array($roleCode, ['ADMIN', 'IT_STAFF'], true);
    $isAdmin = $roleCode === 'ADMIN';
@endphp

@section('page-actions')
    <div class="btn-list">
        @if ($canWrite && $asset->status === 'AVAILABLE')
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-assign">Assign ke Pegawai</button>
        @endif
        @if ($canWrite && $asset->status === 'IN_USE' && $asset->activeAssignment)
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modal-return">Kembalikan (Return)</button>
        @endif
        @if ($canWrite && in_array($asset->status, ['AVAILABLE', 'IN_USE'], true))
            <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#modal-transfer">Mutasi Lokasi</button>
        @endif
        @if ($canWrite && $asset->status === 'AVAILABLE')
            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modal-maintenance">Buka Tiket Maintenance</button>
        @endif
        @if ($isAdmin && $asset->status === 'AVAILABLE')
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modal-retire">Retire Aset</button>
        @endif
    </div>
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Detail Unit Aset', 'title' => $asset->asset_tag])

<div class="page-body">
    <div class="container-xl">
        @include('partials.flash-and-errors')

        <div class="card mb-4">
            <div class="card-body">
                <div class="datagrid">
                    <div class="datagrid-item"><div class="datagrid-title">Asset Tag</div><div class="datagrid-content fw-bold">{{ $asset->asset_tag }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Serial Number</div><div class="datagrid-content">{{ $asset->serial_number ?? '-' }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Barang</div><div class="datagrid-content">{{ $asset->item?->name }} ({{ $asset->item?->sku }})</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Status</div><div class="datagrid-content">@include('partials.status-badge', ['value' => $asset->status])</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Kondisi</div><div class="datagrid-content">@include('partials.status-badge', ['value' => $asset->asset_condition])</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Lokasi Terkini</div><div class="datagrid-content">{{ $asset->currentLocation?->name ?? '-' }}</div></div>
                    <div class="datagrid-item"><div class="datagrid-title">Pemegang Aktif</div><div class="datagrid-content">{{ $asset->activeAssignment?->employee?->name ?? '-' }}</div></div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" data-bs-toggle="tabs">
                    <li class="nav-item"><a href="#tab-movements" class="nav-link active" data-bs-toggle="tab">Pergerakan Fisik ({{ $asset->movements->count() }})</a></li>
                    <li class="nav-item"><a href="#tab-assignments" class="nav-link" data-bs-toggle="tab">Penugasan ({{ $asset->assignments->count() }})</a></li>
                    <li class="nav-item"><a href="#tab-maintenance" class="nav-link" data-bs-toggle="tab">Maintenance ({{ $asset->maintenanceTickets->count() }})</a></li>
                    <li class="nav-item"><a href="#tab-retirement" class="nav-link" data-bs-toggle="tab">Retirement</a></li>
                </ul>
            </div>

            <div class="tab-content">
                <div class="tab-pane active show" id="tab-movements">
                    @if ($asset->movements->isEmpty())
                        @include('partials.empty-state', ['title' => 'Belum ada pergerakan'])
                    @else
                        <div class="table-responsive"><table class="table table-vcenter card-table">
                            <thead><tr><th>Tipe</th><th>Asal</th><th>Tujuan</th><th>Ref</th><th>Waktu</th></tr></thead>
                            <tbody>
                                @foreach ($asset->movements as $m)
                                    <tr><td>@include('partials.status-badge', ['value' => $m->movement_type])</td><td>{{ $m->fromLocation?->name ?? '-' }}</td><td>{{ $m->toLocation?->name ?? '-' }}</td><td>{{ $m->reference_no ?? '-' }}</td><td>{{ $m->moved_at?->format('Y-m-d H:i') }}</td></tr>
                                @endforeach
                            </tbody>
                        </table></div>
                    @endif
                </div>

                <div class="tab-pane" id="tab-assignments">
                    @if ($asset->assignments->isEmpty())
                        @include('partials.empty-state', ['title' => 'Belum ada riwayat penugasan'])
                    @else
                        <div class="table-responsive"><table class="table table-vcenter card-table">
                            <thead><tr><th>Pegawai</th><th>Diserahkan</th><th>Dikembalikan</th><th>Kondisi Keluar / Masuk</th></tr></thead>
                            <tbody>
                                @foreach ($asset->assignments as $a)
                                    <tr><td class="fw-semibold">{{ $a->employee?->name }}</td><td>{{ $a->issued_at?->format('Y-m-d H:i') }}</td><td>{{ $a->returned_at ? $a->returned_at->format('Y-m-d H:i') : 'Aktif' }}</td><td>{{ $a->issue_condition }} / {{ $a->return_condition ?? '-' }}</td></tr>
                                @endforeach
                            </tbody>
                        </table></div>
                    @endif
                </div>

                <div class="tab-pane" id="tab-maintenance">
                    @if ($asset->maintenanceTickets->isEmpty())
                        @include('partials.empty-state', ['title' => 'Belum ada tiket maintenance'])
                    @else
                        <div class="table-responsive"><table class="table table-vcenter card-table">
                            <thead><tr><th>No Tiket</th><th>Status</th><th>Keluhan</th><th>Biaya</th><th>Dilaporkan</th></tr></thead>
                            <tbody>
                                @foreach ($asset->maintenanceTickets as $t)
                                    <tr>
                                        <td class="fw-semibold">{{ $t->ticket_no }} @if($t->trashed())<span class="badge bg-red-lt">Trashed</span>@endif</td>
                                        <td>@include('partials.status-badge', ['value' => $t->status])</td>
                                        <td>{{ $t->issue_description }}</td>
                                        <td>{{ $t->cost }}</td>
                                        <td>{{ $t->reported_at?->format('Y-m-d H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table></div>
                    @endif
                </div>

                <div class="tab-pane card-body" id="tab-retirement">
                    @if (!$asset->retirement)
                        @include('partials.empty-state', ['title' => 'Aset belum di-retire'])
                    @else
                        <div class="datagrid">
                            <div class="datagrid-item"><div class="datagrid-title">Tipe</div><div class="datagrid-content">{{ $asset->retirement->retirement_type }}</div></div>
                            <div class="datagrid-item"><div class="datagrid-title">Alasan</div><div class="datagrid-content">{{ $asset->retirement->reason }}</div></div>
                            <div class="datagrid-item"><div class="datagrid-title">No Ref</div><div class="datagrid-content">{{ $asset->retirement->reference_no ?? '-' }}</div></div>
                            <div class="datagrid-item"><div class="datagrid-title">Tanggal Efektif</div><div class="datagrid-content">{{ $asset->retirement->effective_at?->format('Y-m-d H:i') }}</div></div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@if ($canWrite && $asset->status === 'AVAILABLE')
<div class="modal modal-blur fade" id="modal-assign" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('asset-assignments.store') }}" data-confirm-title="Serahkan Aset?" data-confirm="Serahkan {{ $asset->asset_tag }} kepada pegawai?" data-confirm-btn="Ya, Assign">
            @csrf <input type="hidden" name="_modal" value="modal-assign"> <input type="hidden" name="asset_id" value="{{ $asset->id }}"> <input type="hidden" name="redirect_to_asset" value="1">
            <div class="modal-header"><h5 class="modal-title">Assign Aset ke Pegawai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Pegawai *</label><select name="employee_id" class="form-select" required><option value="">-- Pilih Pegawai --</option>@foreach ($employees as $e)<option value="{{ $e->id }}" {{ old('_modal') === 'modal-assign' && (string) old('employee_id') === (string) $e->id ? 'selected' : '' }}>{{ $e->employee_code }} - {{ $e->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Kondisi</label><select name="issue_condition" class="form-select">@foreach (['GOOD', 'FAIR', 'DAMAGED'] as $c)<option value="{{ $c }}" {{ (old('_modal') === 'modal-assign' ? old('issue_condition', $asset->asset_condition) : $asset->asset_condition) === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">No Berita Acara</label><input type="text" name="handover_ref" value="{{ old('_modal') === 'modal-assign' ? old('handover_ref') : '' }}" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Assign</button></div>
        </form>
    </div></div>
</div>

<div class="modal modal-blur fade" id="modal-maintenance" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('maintenance-tickets.store') }}" data-confirm-title="Buka Tiket Maintenance?" data-confirm="Status {{ $asset->asset_tag }} akan menjadi MAINTENANCE." data-confirm-btn="Ya, Buka Tiket">
            @csrf <input type="hidden" name="_modal" value="modal-maintenance"> <input type="hidden" name="asset_id" value="{{ $asset->id }}"> <input type="hidden" name="redirect_to_asset" value="1">
            <div class="modal-header"><h5 class="modal-title">Buka Tiket Maintenance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><div class="mb-3"><label class="form-label">Deskripsi Keluhan *</label><textarea name="issue_description" class="form-control" rows="3" required>{{ old('_modal') === 'modal-maintenance' ? old('issue_description') : '' }}</textarea></div></div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-warning">Buka Tiket</button></div>
        </form>
    </div></div>
</div>
@endif

@if ($canWrite && $asset->status === 'IN_USE' && $asset->activeAssignment)
<div class="modal modal-blur fade" id="modal-return" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('asset-assignments.return', $asset->activeAssignment) }}" data-confirm-title="Kembalikan Aset?" data-confirm="Catat pengembalian {{ $asset->asset_tag }}?" data-confirm-btn="Ya, Return">
            @csrf <input type="hidden" name="_modal" value="modal-return"> <input type="hidden" name="redirect_to_asset" value="1">
            <div class="modal-header"><h5 class="modal-title">Kembalikan Aset (Return)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Lokasi Pengembalian *</label><select name="to_location_id" class="form-select" required><option value="">-- Pilih Lokasi --</option>@foreach ($locations as $l)<option value="{{ $l->id }}" {{ old('_modal') === 'modal-return' && (string) old('to_location_id') === (string) $l->id ? 'selected' : '' }}>{{ $l->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Kondisi Kembali *</label><select name="return_condition" class="form-select" required>@foreach (['GOOD', 'FAIR', 'DAMAGED'] as $c)<option value="{{ $c }}" {{ (old('_modal') === 'modal-return' ? old('return_condition', 'GOOD') : 'GOOD') === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach</select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-success">Proses Return</button></div>
        </form>
    </div></div>
</div>
@endif

@if ($canWrite && in_array($asset->status, ['AVAILABLE', 'IN_USE'], true))
<div class="modal modal-blur fade" id="modal-transfer" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('asset-transfers.store') }}" data-confirm-title="Mutasi Lokasi Aset?" data-confirm="Pindahkan lokasi fisik {{ $asset->asset_tag }}?" data-confirm-btn="Ya, Mutasi">
            @csrf <input type="hidden" name="_modal" value="modal-transfer"> <input type="hidden" name="asset_id" value="{{ $asset->id }}">
            <div class="modal-header"><h5 class="modal-title">Mutasi Lokasi Aset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Lokasi Tujuan *</label><select name="to_location_id" class="form-select" required><option value="">-- Pilih Lokasi --</option>@foreach ($locations as $l)<option value="{{ $l->id }}" {{ old('_modal') === 'modal-transfer' && (string) old('to_location_id') === (string) $l->id ? 'selected' : '' }}>{{ $l->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">No Referensi</label><input type="text" name="reference_no" value="{{ old('_modal') === 'modal-transfer' ? old('reference_no') : '' }}" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-info">Simpan Mutasi</button></div>
        </form>
    </div></div>
</div>
@endif

@if ($isAdmin && $asset->status === 'AVAILABLE')
<div class="modal modal-blur fade" id="modal-retire" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('asset-retirements.store') }}" data-confirm-title="Konfirmasi Retirement Permanen" data-confirm="Aset {{ $asset->asset_tag }} akan berstatus RETIRED secara permanen." data-confirm-btn="Ya, Retire Permanen">
            @csrf <input type="hidden" name="_modal" value="modal-retire"> <input type="hidden" name="asset_id" value="{{ $asset->id }}"> <input type="hidden" name="approved_by_user_id" value="{{ auth()->id() }}"> <input type="hidden" name="redirect_to_asset" value="1">
            <div class="modal-header"><h5 class="modal-title">Retire Aset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger">Keputusan retirement bersifat final dan tidak dapat diaktifkan kembali.</div>
                <div class="mb-3"><label class="form-label">Tipe Retirement *</label><select name="retirement_type" class="form-select" required>@foreach (['DISPOSED', 'SCRAPPED', 'DONATED', 'LOST'] as $rt)<option value="{{ $rt }}" {{ (old('_modal') === 'modal-retire' ? old('retirement_type', 'DISPOSED') : 'DISPOSED') === $rt ? 'selected' : '' }}>{{ $rt }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Alasan *</label><textarea name="reason" class="form-control" rows="2" required>{{ old('_modal') === 'modal-retire' ? old('reason') : '' }}</textarea></div>
                <div class="mb-3"><label class="form-label">No Dokumen</label><input type="text" name="reference_no" value="{{ old('_modal') === 'modal-retire' ? old('reference_no') : '' }}" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger">Retire Permanen</button></div>
        </form>
    </div></div>
</div>
@endif
@endsection

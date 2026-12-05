@extends('layouts.app')

@section('title', 'Tiket Maintenance — IT Inventory')

@php
    $roleCode = auth()->user()?->role?->code;
    $canWrite = in_array($roleCode, ['ADMIN', 'IT_STAFF'], true);
    $isAdmin = $roleCode === 'ADMIN';
@endphp

@section('page-actions')
    @if ($canWrite && !$isTrash)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-create">+ Buka Tiket</button>
    @endif
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Manajemen Aset', 'title' => 'Tiket Maintenance'])

<div class="page-body">
    <div class="container-xl">
        @include('partials.flash-and-errors')

        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                @if ($isAdmin)
                    <div class="btn-group">
                        <a href="{{ route('maintenance-tickets.index') }}" class="btn btn-sm {{ !$isTrash ? 'btn-primary' : 'btn-outline-secondary' }}">Data Aktif</a>
                        <a href="{{ route('maintenance-tickets.index', ['trash' => 1]) }}" class="btn btn-sm {{ $isTrash ? 'btn-primary' : 'btn-outline-secondary' }}">Trash</a>
                    </div>
                @endif
                <form method="GET" action="{{ route('maintenance-tickets.index') }}" class="d-flex flex-wrap gap-2 ms-auto">
                    @if ($isTrash)<input type="hidden" name="trash" value="1">@endif
                    @if (!$isTrash)
                        <select name="status" class="form-select form-select-sm" style="width: 160px">
                            <option value="">Semua Status</option>
                            @foreach (['OPEN', 'IN_PROGRESS', 'RESOLVED', 'CANCELLED'] as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                    @endif
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 210px" placeholder="Cari no tiket / keluhan...">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => $isTrash ? 'Trash kosong' : 'Belum ada tiket maintenance'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>No Tiket</th><th>Asset Tag</th><th>Status</th><th>Keluhan</th><th>Biaya</th><th class="w-1">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row->ticket_no }}</td>
                                    <td>{{ $row->asset?->asset_tag }}</td>
                                    <td>@include('partials.status-badge', ['value' => $row->status])</td>
                                    <td class="text-truncate" style="max-width: 240px">{{ $row->issue_description }}</td>
                                    <td>{{ $row->cost }}</td>
                                    <td>
                                        <div class="btn-list">
                                            @if (!$isTrash)
                                                @if ($canWrite && in_array($row->status, ['OPEN', 'IN_PROGRESS'], true))
                                                    <a href="{{ route('maintenance-tickets.index', array_merge(request()->query(), ['edit' => $row->id])) }}" class="btn btn-sm btn-outline-primary">Proses</a>
                                                @endif
                                                @if ($isAdmin && $row->status === 'OPEN' && $row->started_at === null)
                                                    <form method="POST" action="{{ route('maintenance-tickets.destroy', $row) }}" data-confirm-title="Hapus Tiket ke Trash?" data-confirm="Tiket {{ $row->ticket_no }} akan dipindahkan ke Trash." data-confirm-btn="Ya, hapus">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                    </form>
                                                @endif
                                            @elseif ($isAdmin)
                                                <form method="POST" action="{{ route('maintenance-tickets.restore', $row->id) }}" data-confirm-title="Pulihkan Tiket?" data-confirm="Tiket {{ $row->ticket_no }} akan dipulihkan." data-confirm-btn="Ya, pulihkan" data-confirm-icon="question">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-success">Pulihkan</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $rows->links('partials.pagination') }}
            @endif
        </div>
    </div>
</div>

@if ($canWrite && !$isTrash)
<div class="modal modal-blur fade" id="modal-create" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('maintenance-tickets.store') }}" data-confirm-title="Buka Tiket Maintenance?" data-confirm="Status aset terpilih akan berubah menjadi MAINTENANCE." data-confirm-btn="Ya, Buka Tiket">
            @csrf <input type="hidden" name="_modal" value="modal-create">
            <div class="modal-header"><h5 class="modal-title">Buka Tiket Maintenance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Unit Aset (AVAILABLE) *</label><select name="asset_id" class="form-select" required><option value="">-- Pilih Aset --</option>@foreach ($availableAssets as $a)<option value="{{ $a->id }}" {{ old('_modal') === 'modal-create' && (string) old('asset_id') === (string) $a->id ? 'selected' : '' }}>{{ $a->asset_tag }} - {{ $a->item?->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Deskripsi Keluhan *</label><textarea name="issue_description" class="form-control" rows="3" required>{{ old('_modal') === 'modal-create' ? old('issue_description') : '' }}</textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-warning">Buka Tiket</button></div>
        </form>
    </div></div>
</div>
@endif

@if (isset($editing))
<div class="modal modal-blur fade" id="modal-edit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('maintenance-tickets.update', $editing) }}">
            @csrf @method('PATCH') <input type="hidden" name="_modal" value="modal-edit">
            <div class="modal-header"><h5 class="modal-title">Proses Tiket {{ $editing->ticket_no }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Status Baru *</label>
                    <select name="status" class="form-select" required>
                        @if ($editing->status === 'OPEN')<option value="IN_PROGRESS" {{ (old('_modal') === 'modal-edit' ? old('status', 'RESOLVED') : 'RESOLVED') === 'IN_PROGRESS' ? 'selected' : '' }}>IN_PROGRESS</option>@endif
                        <option value="RESOLVED" {{ (old('_modal') === 'modal-edit' ? old('status', 'RESOLVED') : 'RESOLVED') === 'RESOLVED' ? 'selected' : '' }}>RESOLVED</option>
                        <option value="CANCELLED" {{ (old('_modal') === 'modal-edit' ? old('status', 'RESOLVED') : 'RESOLVED') === 'CANCELLED' ? 'selected' : '' }}>CANCELLED</option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">Biaya Perbaikan</label><input type="number" min="0" step="0.01" name="cost" value="{{ old('_modal') === 'modal-edit' ? old('cost', $editing->cost) : $editing->cost }}" class="form-control"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Kondisi Aset Akhir</label><select name="asset_condition" class="form-select">@foreach (['GOOD', 'FAIR', 'DAMAGED'] as $c)<option value="{{ $c }}" {{ (old('_modal') === 'modal-edit' ? old('asset_condition', 'GOOD') : 'GOOD') === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach</select></div>
                </div>
                <div class="mb-3"><label class="form-label">Catatan Teknisi</label><textarea name="resolution_note" class="form-control" rows="2">{{ old('_modal') === 'modal-edit' ? old('resolution_note', $editing->resolution_note) : $editing->resolution_note }}</textarea></div>
            </div>
            <div class="modal-footer"><a href="{{ route('maintenance-tickets.index') }}" class="btn me-auto">Batal</a><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div></div>
</div>
@endif
@endsection

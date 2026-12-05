@extends('layouts.app')

@section('title', 'Unit Aset Fisik — IT Inventory')

@php
    $roleCode = auth()->user()?->role?->code;
    $canWrite = in_array($roleCode, ['ADMIN', 'IT_STAFF'], true);
    $isAdmin = $roleCode === 'ADMIN';
@endphp

@section('page-actions')
    @if ($canWrite && !$isTrash)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-create">+ Registrasi Aset</button>
    @endif
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Manajemen Aset', 'title' => 'Unit Aset Fisik (SERIALIZED)'])

<div class="page-body">
    <div class="container-xl">
        @include('partials.flash-and-errors')

        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                @if ($isAdmin)
                    <div class="btn-group">
                        <a href="{{ route('assets.index') }}" class="btn btn-sm {{ !$isTrash ? 'btn-primary' : 'btn-outline-secondary' }}">Data Aktif</a>
                        <a href="{{ route('assets.index', ['trash' => 1]) }}" class="btn btn-sm {{ $isTrash ? 'btn-primary' : 'btn-outline-secondary' }}">Trash</a>
                    </div>
                @endif
                <form method="GET" action="{{ route('assets.index') }}" class="d-flex flex-wrap gap-2 ms-auto">
                    @if ($isTrash)<input type="hidden" name="trash" value="1">@endif
                    @if (!$isTrash)
                        <select name="status" class="form-select form-select-sm" style="width: 150px">
                            <option value="">Semua Status</option>
                            @foreach (['AVAILABLE', 'IN_USE', 'MAINTENANCE', 'RETIRED', 'LOST'] as $st)
                                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                            @endforeach
                        </select>
                        <select name="asset_condition" class="form-select form-select-sm" style="width: 140px">
                            <option value="">Semua Kondisi</option>
                            @foreach (['GOOD', 'FAIR', 'DAMAGED'] as $cond)
                                <option value="{{ $cond }}" {{ request('asset_condition') === $cond ? 'selected' : '' }}>{{ $cond }}</option>
                            @endforeach
                        </select>
                        <select name="current_location_id" class="form-select form-select-sm" style="width: 170px">
                            <option value="">Semua Lokasi</option>
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}" {{ (string) request('current_location_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 210px" placeholder="Cari asset tag / serial...">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => $isTrash ? 'Trash kosong' : 'Belum ada unit aset'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr><th>Asset Tag</th><th>Serial Number</th><th>Barang</th><th>Lokasi</th><th>Status</th><th>Kondisi</th><th class="w-1">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>
                                        @if (!$isTrash)
                                            <a href="{{ route('assets.show', $row) }}" class="fw-semibold">{{ $row->asset_tag }}</a>
                                        @else
                                            <span class="fw-semibold">{{ $row->asset_tag }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $row->serial_number ?? '-' }}</td>
                                    <td>{{ $row->item?->name ?? '-' }}</td>
                                    <td>{{ $row->currentLocation?->name ?? '-' }}</td>
                                    <td>@include('partials.status-badge', ['value' => $row->status])</td>
                                    <td>@include('partials.status-badge', ['value' => $row->asset_condition])</td>
                                    <td>
                                        <div class="btn-list">
                                            @if (!$isTrash)
                                                <a href="{{ route('assets.show', $row) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                                                @if ($canWrite && $row->status !== 'RETIRED')
                                                    <a href="{{ route('assets.index', array_merge(request()->query(), ['edit' => $row->id])) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                                @endif
                                                @if ($isAdmin)
                                                    <form method="POST" action="{{ route('assets.destroy', $row) }}" data-confirm-title="Pindahkan Aset ke Trash?" data-confirm="Hanya aset tanpa riwayat operasional yang dapat dihapus. Tag: {{ $row->asset_tag }}" data-confirm-btn="Ya, pindahkan">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                    </form>
                                                @endif
                                            @elseif ($isAdmin)
                                                <form method="POST" action="{{ route('assets.restore', $row->id) }}" data-confirm-title="Pulihkan Aset?" data-confirm="Aset {{ $row->asset_tag }} akan diaktifkan kembali." data-confirm-btn="Ya, pulihkan" data-confirm-icon="question">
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
        <form method="POST" action="{{ route('assets.store') }}">
            @csrf <input type="hidden" name="_modal" value="modal-create">
            <div class="modal-header"><h5 class="modal-title">Registrasi Aset Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Item (SERIALIZED) *</label><select name="item_id" class="form-select" required><option value="">-- Pilih Item --</option>@foreach ($serializedItems as $it)<option value="{{ $it->id }}" {{ old('_modal') === 'modal-create' && (string) old('item_id') === (string) $it->id ? 'selected' : '' }}>{{ $it->sku }} - {{ $it->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Lokasi Awal</label><select name="current_location_id" class="form-select"><option value="">-- Pilih Lokasi --</option>@foreach ($locations as $loc)<option value="{{ $loc->id }}" {{ old('_modal') === 'modal-create' && (string) old('current_location_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Asset Tag *</label><input type="text" name="asset_tag" value="{{ old('_modal') === 'modal-create' ? old('asset_tag') : '' }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Serial Number</label><input type="text" name="serial_number" value="{{ old('_modal') === 'modal-create' ? old('serial_number') : '' }}" class="form-control"></div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">Kondisi</label><select name="asset_condition" class="form-select">@foreach (['GOOD', 'FAIR', 'DAMAGED'] as $cond)<option value="{{ $cond }}" {{ (old('_modal') === 'modal-create' ? old('asset_condition', 'GOOD') : 'GOOD') === $cond ? 'selected' : '' }}>{{ $cond }}</option>@endforeach</select></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Harga Perolehan</label><input type="number" step="0.01" min="0" name="acquisition_cost" value="{{ old('_modal') === 'modal-create' ? old('acquisition_cost') : '' }}" class="form-control"></div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">Tgl Perolehan</label><input type="date" name="acquisition_date" value="{{ old('_modal') === 'modal-create' ? old('acquisition_date') : '' }}" class="form-control"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Batas Garansi</label><input type="date" name="warranty_until" value="{{ old('_modal') === 'modal-create' ? old('warranty_until') : '' }}" class="form-control"></div>
                </div>
                <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="2">{{ old('_modal') === 'modal-create' ? old('notes') : '' }}</textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div></div>
</div>
@endif

@if (isset($editing))
<div class="modal modal-blur fade" id="modal-edit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('assets.update', $editing) }}">
            @csrf @method('PATCH') <input type="hidden" name="_modal" value="modal-edit">
            <div class="modal-header"><h5 class="modal-title">Edit Metadata Aset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Asset Tag *</label><input type="text" name="asset_tag" value="{{ old('asset_tag', $editing->asset_tag) }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Serial Number</label><input type="text" name="serial_number" value="{{ old('serial_number', $editing->serial_number) }}" class="form-control"></div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">Kondisi</label><select name="asset_condition" class="form-select">@foreach (['GOOD', 'FAIR', 'DAMAGED'] as $cond)<option value="{{ $cond }}" {{ old('asset_condition', $editing->asset_condition) === $cond ? 'selected' : '' }}>{{ $cond }}</option>@endforeach</select></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Harga Perolehan</label><input type="number" step="0.01" min="0" name="acquisition_cost" value="{{ old('acquisition_cost', $editing->acquisition_cost) }}" class="form-control"></div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">Tgl Perolehan</label><input type="date" name="acquisition_date" value="{{ old('acquisition_date', $editing->acquisition_date?->toDateString()) }}" class="form-control"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Batas Garansi</label><input type="date" name="warranty_until" value="{{ old('warranty_until', $editing->warranty_until?->toDateString()) }}" class="form-control"></div>
                </div>
                <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="2">{{ old('notes', $editing->notes) }}</textarea></div>
            </div>
            <div class="modal-footer"><a href="{{ route('assets.index') }}" class="btn me-auto">Batal</a><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div></div>
</div>
@endif
@endsection

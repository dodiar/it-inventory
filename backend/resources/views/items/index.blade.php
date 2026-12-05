@extends('layouts.app')

@section('title', 'Katalog Barang (Items) — IT Inventory')

@php
    $roleCode = auth()->user()?->role?->code;
    $canWrite = in_array($roleCode, ['ADMIN', 'IT_STAFF'], true);
    $isAdmin = $roleCode === 'ADMIN';
@endphp

@section('page-actions')
    @if ($canWrite && !$isTrash)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-create">+ Tambah Barang</button>
    @endif
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Master Data', 'title' => 'Katalog Barang (Items)'])

<div class="page-body">
    <div class="container-xl">
        @include('partials.flash-and-errors')

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                @if ($isAdmin)
                    <div class="btn-group">
                        <a href="{{ route('items.index') }}" class="btn btn-sm {{ !$isTrash ? 'btn-primary' : 'btn-outline-secondary' }}">Data Aktif</a>
                        <a href="{{ route('items.index', ['trash' => 1]) }}" class="btn btn-sm {{ $isTrash ? 'btn-primary' : 'btn-outline-secondary' }}">Trash</a>
                    </div>
                @endif
                <form method="GET" action="{{ route('items.index') }}" class="d-flex flex-wrap gap-2 ms-auto">
                    @if ($isTrash)<input type="hidden" name="trash" value="1">@endif
                    <select name="tracking_mode" class="form-select form-select-sm" style="width: 150px">
                        <option value="">Semua Mode</option>
                        <option value="SERIALIZED" {{ request('tracking_mode') === 'SERIALIZED' ? 'selected' : '' }}>SERIALIZED</option>
                        <option value="QUANTITY" {{ request('tracking_mode') === 'QUANTITY' ? 'selected' : '' }}>QUANTITY</option>
                    </select>
                    <select name="category_id" class="form-select form-select-sm" style="width: 160px">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (string) request('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 210px" placeholder="Cari SKU / nama...">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => $isTrash ? 'Trash kosong' : 'Belum ada barang'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr><th>SKU</th><th>Nama Barang</th><th>Mode</th><th>Kategori</th><th>Satuan</th><th>Status</th><th class="w-1">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row->sku }}</td>
                                    <td>{{ $row->name }}</td>
                                    <td>@include('partials.status-badge', ['value' => $row->tracking_mode])</td>
                                    <td>{{ $row->category?->name ?? '-' }}</td>
                                    <td>{{ $row->unit?->code ?? '-' }}</td>
                                    <td><span class="badge {{ $row->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td>
                                        <div class="btn-list">
                                            @if (!$isTrash)
                                                @if ($canWrite)
                                                    <a href="{{ route('items.index', array_merge(request()->query(), ['edit' => $row->id])) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                                @endif
                                                @if ($isAdmin)
                                                    <form method="POST" action="{{ route('items.destroy', $row) }}" data-confirm-title="Pindahkan Barang ke Trash?" data-confirm="Data {{ $row->name }} dapat dipulihkan oleh Admin." data-confirm-btn="Ya, pindahkan">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                    </form>
                                                @endif
                                            @elseif ($isAdmin)
                                                <form method="POST" action="{{ route('items.restore', $row->id) }}" data-confirm-title="Pulihkan Barang?" data-confirm="Data {{ $row->name }} akan diaktifkan kembali." data-confirm-btn="Ya, pulihkan" data-confirm-icon="question">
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
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('items.store') }}">
                @csrf
                <input type="hidden" name="_modal" value="modal-create">
                <div class="modal-header"><h5 class="modal-title">Tambah Barang</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">SKU <span class="text-danger">*</span></label><input type="text" name="sku" value="{{ old('_modal') === 'modal-create' ? old('sku') : '' }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Nama Barang <span class="text-danger">*</span></label><input type="text" name="name" value="{{ old('_modal') === 'modal-create' ? old('name') : '' }}" class="form-control" required></div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kategori <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                @foreach ($activeCategories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('_modal') === 'modal-create' && (string) old('category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Satuan <span class="text-danger">*</span></label>
                            <select name="unit_id" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}" {{ old('_modal') === 'modal-create' && (string) old('unit_id') === (string) $unit->id ? 'selected' : '' }}>{{ $unit->code }} - {{ $unit->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Mode Pelacakan <span class="text-danger">*</span></label>
                            <select name="tracking_mode" class="form-select" required>
                                <option value="SERIALIZED" {{ old('_modal') === 'modal-create' && old('tracking_mode') === 'SERIALIZED' ? 'selected' : '' }}>SERIALIZED (Unit Fisik)</option>
                                <option value="QUANTITY" {{ old('_modal') === 'modal-create' && old('tracking_mode') === 'QUANTITY' ? 'selected' : '' }}>QUANTITY (Stok Gudang)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3"><label class="form-label">Min Stok (QUANTITY)</label><input type="number" step="1" min="0" name="min_stock" value="{{ old('_modal') === 'modal-create' ? old('min_stock', 0) : 0 }}" class="form-control"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Merek</label><input type="text" name="brand" value="{{ old('_modal') === 'modal-create' ? old('brand') : '' }}" class="form-control"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Model</label><input type="text" name="model" value="{{ old('_modal') === 'modal-create' ? old('model') : '' }}" class="form-control"></div>
                    </div>
                    <div class="mb-3"><label class="form-label">Deskripsi</label><textarea name="description" class="form-control" rows="2">{{ old('_modal') === 'modal-create' ? old('description') : '' }}</textarea></div>
                    <div class="mb-2"><input type="hidden" name="is_active" value="0"><label class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" {{ old('_modal') === 'modal-create' ? (old('is_active') ? 'checked' : '') : 'checked' }}><span class="form-check-label">Aktif</span></label></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
            </form>
        </div>
    </div>
</div>
@endif

@if (isset($editing))
<div class="modal modal-blur fade" id="modal-edit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('items.update', $editing) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="_modal" value="modal-edit">
                <div class="modal-header"><h5 class="modal-title">Edit Barang</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">SKU <span class="text-danger">*</span></label><input type="text" name="sku" value="{{ old('sku', $editing->sku) }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Nama Barang <span class="text-danger">*</span></label><input type="text" name="name" value="{{ old('name', $editing->name) }}" class="form-control" required></div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Kategori <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                @foreach ($activeCategories as $cat)
                                    <option value="{{ $cat->id }}" {{ (string) old('category_id', $editing->category_id) === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Satuan <span class="text-danger">*</span></label>
                            <select name="unit_id" class="form-select" required>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit->id }}" {{ (string) old('unit_id', $editing->unit_id) === (string) $unit->id ? 'selected' : '' }}>{{ $unit->code }} - {{ $unit->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Mode Pelacakan <span class="text-danger">*</span></label>
                            <select name="tracking_mode" class="form-select" required>
                                <option value="SERIALIZED" {{ old('tracking_mode', $editing->tracking_mode) === 'SERIALIZED' ? 'selected' : '' }}>SERIALIZED</option>
                                <option value="QUANTITY" {{ old('tracking_mode', $editing->tracking_mode) === 'QUANTITY' ? 'selected' : '' }}>QUANTITY</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3"><label class="form-label">Min Stok</label><input type="number" step="1" min="0" name="min_stock" value="{{ old('min_stock', $editing->min_stock) }}" class="form-control"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Merek</label><input type="text" name="brand" value="{{ old('brand', $editing->brand) }}" class="form-control"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Model</label><input type="text" name="model" value="{{ old('model', $editing->model) }}" class="form-control"></div>
                    </div>
                    <div class="mb-3"><label class="form-label">Deskripsi</label><textarea name="description" class="form-control" rows="2">{{ old('description', $editing->description) }}</textarea></div>
                    <div class="mb-2"><input type="hidden" name="is_active" value="0"><label class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" {{ old('is_active', $editing->is_active) ? 'checked' : '' }}><span class="form-check-label">Aktif</span></label></div>
                </div>
                <div class="modal-footer"><a href="{{ route('items.index') }}" class="btn me-auto">Batal</a><button type="submit" class="btn btn-primary">Simpan</button></div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

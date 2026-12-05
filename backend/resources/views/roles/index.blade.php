@extends('layouts.app')

@section('title', 'Manajemen Role — IT Inventory')

@section('page-actions')
    @if (!$isTrash)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-create">+ Tambah Role</button>
    @endif
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Administrasi', 'title' => 'Manajemen Role'])

<div class="page-body">
    <div class="container-xl">
        @include('partials.flash-and-errors')

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="btn-group">
                    <a href="{{ route('roles.index') }}" class="btn btn-sm {{ !$isTrash ? 'btn-primary' : 'btn-outline-secondary' }}">Data Aktif</a>
                    <a href="{{ route('roles.index', ['trash' => 1]) }}" class="btn btn-sm {{ $isTrash ? 'btn-primary' : 'btn-outline-secondary' }}">Trash</a>
                </div>
                <form method="GET" action="{{ route('roles.index') }}" class="d-flex gap-2 ms-auto">
                    @if ($isTrash)<input type="hidden" name="trash" value="1">@endif
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 240px" placeholder="Cari kode / nama...">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => $isTrash ? 'Trash kosong' : 'Belum ada role'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr><th>Kode Role</th><th>Nama Role</th><th>Deskripsi</th><th class="w-1">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row->code }}</td>
                                    <td>{{ $row->name }}</td>
                                    <td>{{ $row->description ?? '-' }}</td>
                                    <td>
                                        <div class="btn-list">
                                            @if (!$isTrash)
                                                <a href="{{ route('roles.index', array_merge(request()->query(), ['edit' => $row->id])) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                                <form method="POST" action="{{ route('roles.destroy', $row) }}" data-confirm-title="Pindahkan Role ke Trash?" data-confirm="Role {{ $row->name }} akan dipindahkan ke Trash." data-confirm-btn="Ya, pindahkan">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('roles.restore', $row->id) }}" data-confirm-title="Pulihkan Role?" data-confirm="Role {{ $row->name }} akan diaktifkan kembali." data-confirm-btn="Ya, pulihkan" data-confirm-icon="question">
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

@if (!$isTrash)
<div class="modal modal-blur fade" id="modal-create" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('roles.store') }}">
                @csrf
                <input type="hidden" name="_modal" value="modal-create">
                <div class="modal-header"><h5 class="modal-title">Tambah Role</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Kode <span class="text-danger">*</span></label><input type="text" name="code" value="{{ old('_modal') === 'modal-create' ? old('code') : '' }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Nama <span class="text-danger">*</span></label><input type="text" name="name" value="{{ old('_modal') === 'modal-create' ? old('name') : '' }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Deskripsi</label><textarea name="description" class="form-control" rows="2">{{ old('_modal') === 'modal-create' ? old('description') : '' }}</textarea></div>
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
            <form method="POST" action="{{ route('roles.update', $editing) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="_modal" value="modal-edit">
                <div class="modal-header"><h5 class="modal-title">Edit Role</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Kode <span class="text-danger">*</span></label><input type="text" name="code" value="{{ old('code', $editing->code) }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Nama <span class="text-danger">*</span></label><input type="text" name="name" value="{{ old('name', $editing->name) }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Deskripsi</label><textarea name="description" class="form-control" rows="2">{{ old('description', $editing->description) }}</textarea></div>
                </div>
                <div class="modal-footer"><a href="{{ route('roles.index') }}" class="btn me-auto">Batal</a><button type="submit" class="btn btn-primary">Simpan</button></div>
            </form>
        </div>
    </div>
</div>
<script>document.addEventListener('DOMContentLoaded', function () { if (window.bootstrap?.Modal) new window.bootstrap.Modal(document.getElementById('modal-edit')).show(); });</script>
@endif
@endsection

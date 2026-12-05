@extends('layouts.app')

@section('title', 'Data Pegawai — IT Inventory')

@php
    $roleCode = auth()->user()?->role?->code;
    $canWrite = in_array($roleCode, ['ADMIN', 'IT_STAFF'], true);
    $isAdmin = $roleCode === 'ADMIN';
@endphp

@section('page-actions')
    @if ($canWrite && !$isTrash)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-create">+ Tambah Pegawai</button>
    @endif
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Master Data', 'title' => 'Data Pegawai'])

<div class="page-body">
    <div class="container-xl">
        @include('partials.flash-and-errors')

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                @if ($isAdmin)
                    <div class="btn-group">
                        <a href="{{ route('employees.index') }}" class="btn btn-sm {{ !$isTrash ? 'btn-primary' : 'btn-outline-secondary' }}">Data Aktif</a>
                        <a href="{{ route('employees.index', ['trash' => 1]) }}" class="btn btn-sm {{ $isTrash ? 'btn-primary' : 'btn-outline-secondary' }}">Trash</a>
                    </div>
                @endif
                <form method="GET" action="{{ route('employees.index') }}" class="d-flex gap-2 ms-auto">
                    @if ($isTrash)<input type="hidden" name="trash" value="1">@endif
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 240px" placeholder="Cari NIP / nama...">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => $isTrash ? 'Trash kosong' : 'Belum ada data pegawai'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr><th>NIP / Kode</th><th>Nama Pegawai</th><th>Departemen</th><th>Lokasi Kerja</th><th>Status</th><th class="w-1">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row->employee_code }}</td>
                                    <td>{{ $row->name }}</td>
                                    <td>{{ $row->department?->name ?? '-' }}</td>
                                    <td>{{ $row->homeLocation?->name ?? '-' }}</td>
                                    <td><span class="badge {{ $row->is_active ? 'bg-green-lt' : 'bg-secondary-lt' }}">{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td>
                                        <div class="btn-list">
                                            @if (!$isTrash)
                                                @if ($canWrite)
                                                    <a href="{{ route('employees.index', array_merge(request()->query(), ['edit' => $row->id])) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                                @endif
                                                @if ($isAdmin)
                                                    <form method="POST" action="{{ route('employees.destroy', $row) }}" data-confirm-title="Pindahkan Pegawai ke Trash?" data-confirm="Data {{ $row->name }} dapat dipulihkan oleh Admin." data-confirm-btn="Ya, pindahkan">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                    </form>
                                                @endif
                                            @elseif ($isAdmin)
                                                <form method="POST" action="{{ route('employees.restore', $row->id) }}" data-confirm-title="Pulihkan Pegawai?" data-confirm="Data {{ $row->name }} akan diaktifkan kembali." data-confirm-btn="Ya, pulihkan" data-confirm-icon="question">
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
            <form method="POST" action="{{ route('employees.store') }}">
                @csrf
                <input type="hidden" name="_modal" value="modal-create">
                <div class="modal-header"><h5 class="modal-title">Tambah Pegawai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Kode Pegawai <span class="text-danger">*</span></label><input type="text" name="employee_code" value="{{ old('_modal') === 'modal-create' ? old('employee_code') : '' }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Nama Pegawai <span class="text-danger">*</span></label><input type="text" name="name" value="{{ old('_modal') === 'modal-create' ? old('name') : '' }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Email Kontak</label><input type="email" name="email" value="{{ old('_modal') === 'modal-create' ? old('email') : '' }}" class="form-control"></div>
                    <div class="mb-3">
                        <label class="form-label">Departemen <span class="text-danger">*</span></label>
                        <select name="department_id" class="form-select" required>
                            <option value="">-- Pilih Departemen --</option>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('_modal') === 'modal-create' && (string) old('department_id') === (string) $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lokasi Kerja (Opsional)</label>
                        <select name="home_location_id" class="form-select">
                            <option value="">-- Tidak ada --</option>
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('_modal') === 'modal-create' && (string) old('home_location_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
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
            <form method="POST" action="{{ route('employees.update', $editing) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="_modal" value="modal-edit">
                <div class="modal-header"><h5 class="modal-title">Edit Pegawai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Kode Pegawai <span class="text-danger">*</span></label><input type="text" name="employee_code" value="{{ old('employee_code', $editing->employee_code) }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Nama Pegawai <span class="text-danger">*</span></label><input type="text" name="name" value="{{ old('name', $editing->name) }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Email Kontak</label><input type="email" name="email" value="{{ old('email', $editing->email) }}" class="form-control"></div>
                    <div class="mb-3">
                        <label class="form-label">Departemen <span class="text-danger">*</span></label>
                        <select name="department_id" class="form-select" required>
                            @foreach ($departments as $dept)
                                <option value="{{ $dept->id }}" {{ (string) old('department_id', $editing->department_id) === (string) $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lokasi Kerja (Opsional)</label>
                        <select name="home_location_id" class="form-select">
                            <option value="">-- Tidak ada --</option>
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}" {{ (string) old('home_location_id', $editing->home_location_id) === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2"><input type="hidden" name="is_active" value="0"><label class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" {{ old('is_active', $editing->is_active) ? 'checked' : '' }}><span class="form-check-label">Aktif</span></label></div>
                </div>
                <div class="modal-footer"><a href="{{ route('employees.index') }}" class="btn me-auto">Batal</a><button type="submit" class="btn btn-primary">Simpan</button></div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

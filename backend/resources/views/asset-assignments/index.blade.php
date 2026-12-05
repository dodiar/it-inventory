@extends('layouts.app')

@section('title', 'Penugasan Aset — IT Inventory')

@php
    $canWrite = in_array(auth()->user()?->role?->code, ['ADMIN', 'IT_STAFF'], true);
@endphp

@section('page-actions')
    @if ($canWrite)
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-assign">+ Assign Aset</button>
    @endif
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Manajemen Aset', 'title' => 'Penugasan Aset (Assignments)'])

<div class="page-body">
    <div class="container-xl">
        @include('partials.flash-and-errors')

        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('asset-assignments.index') }}" class="d-flex gap-2">
                    <select name="active_only" class="form-select form-select-sm" style="width: 200px" onchange="this.form.submit()">
                        <option value="">Semua Penugasan</option>
                        <option value="1" {{ request('active_only') === '1' ? 'selected' : '' }}>Aktif Dipinjam</option>
                        <option value="0" {{ request('active_only') === '0' ? 'selected' : '' }}>Sudah Dikembalikan</option>
                    </select>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => 'Belum ada data penugasan'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>Asset Tag</th><th>Barang</th><th>Pegawai</th><th>Tanggal Pinjam</th><th>Status</th><th class="w-1">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td><a href="{{ route('assets.show', $row->asset_id) }}" class="fw-semibold">{{ $row->asset?->asset_tag }}</a></td>
                                    <td>{{ $row->asset?->item?->name }}</td>
                                    <td>{{ $row->employee?->name }}</td>
                                    <td>{{ $row->issued_at?->format('Y-m-d H:i') }}</td>
                                    <td><span class="badge {{ $row->returned_at ? 'bg-secondary-lt' : 'bg-blue-lt' }}">{{ $row->returned_at ? 'Dikembalikan' : 'Aktif' }}</span></td>
                                    <td>
                                        @if ($canWrite && !$row->returned_at)
                                            <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#modal-return-{{ $row->id }}">Return</button>
                                        @endif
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

@if ($canWrite)
@foreach ($rows as $row)
    @if (!$row->returned_at)
        <div class="modal modal-blur fade" id="modal-return-{{ $row->id }}" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <form method="POST" action="{{ route('asset-assignments.return', $row) }}" data-confirm-title="Konfirmasi Pengembalian" data-confirm="Aset {{ $row->asset?->asset_tag }} dikembalikan dari {{ $row->employee?->name }}?" data-confirm-btn="Ya, Return">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Return {{ $row->asset?->asset_tag }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label">Lokasi Pengembalian *</label><select name="to_location_id" class="form-select" required><option value="">-- Pilih Lokasi --</option>@foreach ($locations as $loc)<option value="{{ $loc->id }}">{{ $loc->name }}</option>@endforeach</select></div>
                        <div class="mb-3"><label class="form-label">Kondisi Kembali *</label><select name="return_condition" class="form-select" required><option value="GOOD">GOOD</option><option value="FAIR">FAIR</option><option value="DAMAGED">DAMAGED</option></select></div>
                        <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-success">Proses Return</button></div>
                </form>
            </div></div>
        </div>
    @endif
@endforeach

<div class="modal modal-blur fade" id="modal-assign" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('asset-assignments.store') }}" data-confirm-title="Konfirmasi Penyerahan Aset" data-confirm="Serahkan aset terpilih kepada pegawai?" data-confirm-btn="Ya, Assign">
            @csrf <input type="hidden" name="_modal" value="modal-assign">
            <div class="modal-header"><h5 class="modal-title">Assign Aset ke Pegawai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Unit Aset (AVAILABLE) *</label><select name="asset_id" class="form-select" required><option value="">-- Pilih Aset --</option>@foreach ($availableAssets as $a)<option value="{{ $a->id }}">{{ $a->asset_tag }} - {{ $a->item?->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Pegawai Penerima *</label><select name="employee_id" class="form-select" required><option value="">-- Pilih Pegawai --</option>@foreach ($employees as $e)<option value="{{ $e->id }}">{{ $e->employee_code }} - {{ $e->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Kondisi Penyerahan</label><select name="issue_condition" class="form-select"><option value="GOOD">GOOD</option><option value="FAIR">FAIR</option><option value="DAMAGED">DAMAGED</option></select></div>
                <div class="mb-3"><label class="form-label">No Berita Acara</label><input type="text" name="handover_ref" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan Assignment</button></div>
        </form>
    </div></div>
</div>
@endif
@endsection

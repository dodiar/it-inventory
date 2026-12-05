@extends('layouts.app')

@section('title', 'Penghentian Aset (Retirements) — IT Inventory')

@php
    $isAdmin = auth()->user()?->role?->code === 'ADMIN';
@endphp

@section('page-actions')
    @if ($isAdmin)
        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modal-create">+ Catat Retirement</button>
    @endif
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Manajemen Aset', 'title' => 'Penghentian Aset (Retirements)'])

<div class="page-body">
    <div class="container-xl">
        @include('partials.flash-and-errors')

        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('asset-retirements.index') }}" class="d-flex gap-2">
                    <select name="retirement_type" class="form-select form-select-sm" style="width: 190px" onchange="this.form.submit()">
                        <option value="">Semua Tipe Retirement</option>
                        @foreach (['DISPOSED', 'SCRAPPED', 'DONATED', 'LOST'] as $rt)
                            <option value="{{ $rt }}" {{ request('retirement_type') === $rt ? 'selected' : '' }}>{{ $rt }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => 'Belum ada aset yang di-retire'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>Asset Tag</th><th>Tipe</th><th>Alasan</th><th>No Referensi</th><th>Disetujui Oleh</th><th>Tanggal Efektif</th></tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td><a href="{{ route('assets.show', $row->asset_id) }}" class="fw-semibold">{{ $row->asset?->asset_tag }}</a></td>
                                    <td><span class="badge bg-secondary-lt">{{ $row->retirement_type }}</span></td>
                                    <td>{{ $row->reason }}</td>
                                    <td>{{ $row->reference_no ?? '-' }}</td>
                                    <td>{{ $row->approvedBy?->name ?? '-' }}</td>
                                    <td>{{ $row->effective_at?->format('Y-m-d H:i') }}</td>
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

@if ($isAdmin)
<div class="modal modal-blur fade" id="modal-create" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('asset-retirements.store') }}" data-confirm-title="Konfirmasi Retirement Permanen" data-confirm="Aset yang sudah RETIRED tidak dapat diaktifkan atau di-assign kembali. Lanjutkan?" data-confirm-btn="Ya, Retire Permanen">
            @csrf <input type="hidden" name="_modal" value="modal-create"> <input type="hidden" name="approved_by_user_id" value="{{ auth()->id() }}">
            <div class="modal-header"><h5 class="modal-title">Catat Retirement Aset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-danger">Keputusan retirement bersifat final dan permanen.</div>
                <div class="mb-3"><label class="form-label">Unit Aset (AVAILABLE) *</label><select name="asset_id" class="form-select" required><option value="">-- Pilih Aset --</option>@foreach ($availableAssets as $a)<option value="{{ $a->id }}" {{ old('_modal') === 'modal-create' && (string) old('asset_id') === (string) $a->id ? 'selected' : '' }}>{{ $a->asset_tag }} - {{ $a->item?->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Tipe Retirement *</label><select name="retirement_type" class="form-select" required>@foreach (['DISPOSED', 'SCRAPPED', 'DONATED', 'LOST'] as $rt)<option value="{{ $rt }}" {{ (old('_modal') === 'modal-create' ? old('retirement_type', 'DISPOSED') : 'DISPOSED') === $rt ? 'selected' : '' }}>{{ $rt }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Alasan *</label><textarea name="reason" class="form-control" rows="2" required>{{ old('_modal') === 'modal-create' ? old('reason') : '' }}</textarea></div>
                <div class="mb-3"><label class="form-label">No Dokumen Persetujuan</label><input type="text" name="reference_no" value="{{ old('_modal') === 'modal-create' ? old('reference_no') : '' }}" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger">Simpan Retirement</button></div>
        </form>
    </div></div>
</div>
@endif
@endsection

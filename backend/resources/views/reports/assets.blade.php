@extends('layouts.app')

@section('title', 'Laporan Daftar Aset — IT Inventory')

@section('page-actions')
    <a href="{{ route('reports.assets', array_merge(request()->query(), ['format' => 'csv'])) }}" class="btn btn-outline-success">Export CSV</a>
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Laporan', 'title' => 'Laporan Daftar Aset'])

<div class="page-body">
    <div class="container-xl">
        <div class="row row-cards mb-3">
            @foreach (['AVAILABLE', 'IN_USE', 'MAINTENANCE', 'RETIRED', 'LOST'] as $st)
                <div class="col">
                    <div class="card card-sm"><div class="card-body d-flex justify-content-between align-items-center">
                        @include('partials.status-badge', ['value' => $st])
                        <strong class="fs-3">{{ $summary[$st] ?? 0 }}</strong>
                    </div></div>
                </div>
            @endforeach
        </div>

        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('reports.assets') }}" class="d-flex flex-wrap gap-2 w-100">
                    <select name="status" class="form-select form-select-sm" style="width: 150px">
                        <option value="">Semua Status</option>
                        @foreach (['AVAILABLE', 'IN_USE', 'MAINTENANCE', 'RETIRED', 'LOST'] as $st)<option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>@endforeach
                    </select>
                    <select name="asset_condition" class="form-select form-select-sm" style="width: 150px">
                        <option value="">Semua Kondisi</option>
                        @foreach (['GOOD', 'FAIR', 'DAMAGED'] as $cond)<option value="{{ $cond }}" {{ request('asset_condition') === $cond ? 'selected' : '' }}>{{ $cond }}</option>@endforeach
                    </select>
                    <select name="location_id" class="form-select form-select-sm" style="width: 170px">
                        <option value="">Semua Lokasi</option>
                        @foreach ($locations as $l)<option value="{{ $l->id }}" {{ (string) request('location_id') === (string) $l->id ? 'selected' : '' }}>{{ $l->name }}</option>@endforeach
                    </select>
                    <select name="category_id" class="form-select form-select-sm" style="width: 170px">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" {{ (string) request('category_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                    </select>
                    <select name="employee_id" class="form-select form-select-sm" style="width: 190px">
                        <option value="">Semua Pemegang</option>
                        @foreach ($employees as $e)<option value="{{ $e->id }}" {{ (string) request('employee_id') === (string) $e->id ? 'selected' : '' }}>{{ $e->name }}</option>@endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => 'Tidak ada data aset'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>Asset Tag</th><th>Barang</th><th>Lokasi</th><th>Status</th><th>Kondisi</th><th>Pemegang Aktif</th></tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td><a href="{{ route('assets.show', $row) }}" class="fw-semibold">{{ $row->asset_tag }}</a></td>
                                    <td>{{ $row->item?->name }}</td>
                                    <td>{{ $row->currentLocation?->name ?? '-' }}</td>
                                    <td>@include('partials.status-badge', ['value' => $row->status])</td>
                                    <td>@include('partials.status-badge', ['value' => $row->asset_condition])</td>
                                    <td>{{ $row->activeAssignment?->employee?->name ?? '-' }}</td>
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
@endsection

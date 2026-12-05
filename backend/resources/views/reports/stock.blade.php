@extends('layouts.app')

@section('title', 'Laporan Stok Gudang — IT Inventory')

@section('page-actions')
    <a href="{{ route('reports.stock', array_merge(request()->query(), ['format' => 'csv'])) }}" class="btn btn-outline-success">Export CSV</a>
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Laporan', 'title' => 'Laporan Stok Gudang'])

<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('reports.stock') }}" class="d-flex flex-wrap gap-2 align-items-center w-100">
                    <select name="location_id" class="form-select form-select-sm" style="width: 190px">
                        <option value="">Semua Lokasi</option>
                        @foreach ($locations as $l)<option value="{{ $l->id }}" {{ (string) request('location_id') === (string) $l->id ? 'selected' : '' }}>{{ $l->name }}</option>@endforeach
                    </select>
                    <select name="category_id" class="form-select form-select-sm" style="width: 180px">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}" {{ (string) request('category_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach
                    </select>
                    <label class="form-check m-0 ms-2">
                        <input type="checkbox" name="below_min" value="1" class="form-check-input" {{ request()->boolean('below_min') ? 'checked' : '' }}>
                        <span class="form-check-label">Di bawah stok minimum</span>
                    </label>
                    <div class="d-flex gap-2 ms-auto">
                        <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 200px" placeholder="Cari SKU / nama...">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                    </div>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => 'Tidak ada data stok'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>SKU</th><th>Barang</th><th>Kategori</th><th>Lokasi</th><th class="text-end">Saldo</th><th class="text-end">Minimum</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                @php $belowMin = bccomp((string) $row->quantity, (string) $row->min_quantity, 3) <= 0; @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $row->item?->sku }}</td>
                                    <td>{{ $row->item?->name }}</td>
                                    <td>{{ $row->item?->category?->name ?? '-' }}</td>
                                    <td>{{ $row->location?->name }}</td>
                                    <td class="text-end fw-bold">{{ $row->quantity }}</td>
                                    <td class="text-end">{{ $row->min_quantity }}</td>
                                    <td><span class="badge {{ $belowMin ? 'bg-red-lt' : 'bg-green-lt' }}">{{ $belowMin ? 'Di Bawah Min' : 'Aman' }}</span></td>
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

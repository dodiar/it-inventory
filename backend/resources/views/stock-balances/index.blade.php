@extends('layouts.app')

@section('title', 'Saldo Stok — IT Inventory')

@section('page-actions')
    @if (in_array(auth()->user()?->role?->code, ['ADMIN', 'IT_STAFF'], true))
        <a href="{{ route('stock-movements.index') }}" class="btn btn-primary">Catat Transaksi Stok</a>
    @endif
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Stok Gudang', 'title' => 'Saldo Stok (QUANTITY)'])

<div class="page-body">
    <div class="container-xl">
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                <form method="GET" action="{{ route('stock-balances.index') }}" class="d-flex flex-wrap gap-2 align-items-center w-100">
                    <select name="location_id" class="form-select form-select-sm" style="width: 200px">
                        <option value="">Semua Lokasi</option>
                        @foreach ($stockLocations as $loc)
                            <option value="{{ $loc->id }}" {{ (string) request('location_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                    <label class="form-check m-0 ms-2">
                        <input type="checkbox" name="below_min" value="1" class="form-check-input" {{ request()->boolean('below_min') ? 'checked' : '' }}>
                        <span class="form-check-label">Di bawah stok minimum</span>
                    </label>
                    <div class="d-flex gap-2 ms-auto">
                        <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 220px" placeholder="Cari SKU / nama barang...">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                    </div>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => 'Belum ada saldo stok'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr><th>SKU</th><th>Nama Barang</th><th>Lokasi</th><th class="text-end">Saldo</th><th class="text-end">Minimum</th><th>Satuan</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                @php $belowMin = bccomp((string) $row->quantity, (string) $row->min_quantity, 3) <= 0; @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $row->item?->sku }}</td>
                                    <td>{{ $row->item?->name }}</td>
                                    <td>{{ $row->location?->name }}</td>
                                    <td class="text-end fw-bold">{{ $row->quantity }}</td>
                                    <td class="text-end">{{ $row->min_quantity }}</td>
                                    <td>{{ $row->item?->unit?->code ?? '-' }}</td>
                                    <td>
                                        <span class="badge {{ $belowMin ? 'bg-red-lt' : 'bg-green-lt' }}">{{ $belowMin ? 'Di Bawah Min' : 'Aman' }}</span>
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
@endsection

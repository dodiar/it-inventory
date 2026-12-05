@extends('layouts.app')

@section('title', 'Buku Besar Stok & Rekonsiliasi — IT Inventory')

@section('page-actions')
    <a href="{{ route('reports.stock-ledger', array_merge(request()->query(), ['format' => 'csv'])) }}" class="btn btn-outline-success">Export CSV</a>
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Laporan', 'title' => 'Buku Besar Stok & Rekonsiliasi'])

<div class="page-body">
    <div class="container-xl">
        @include('partials.flash-and-errors')

        @if ($reconciliation)
            <div class="alert {{ $reconciliation['is_balanced'] ? 'alert-success' : 'alert-danger' }} mb-3">
                <strong>Rekonsiliasi Saldo ({{ $reconciliation['scope'] }}):</strong>
                Net Ledger = <code>{{ $reconciliation['ledger_net_quantity'] }}</code> |
                Saldo Saat Ini = <code>{{ $reconciliation['current_balance_quantity'] }}</code> |
                Selisih = <code>{{ $reconciliation['discrepancy'] }}</code>
                ({{ $reconciliation['is_balanced'] ? 'SEIMBANG' : 'TIDAK SEIMBANG' }})
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('reports.stock-ledger') }}" class="d-flex flex-wrap gap-2 w-100">
                    <select name="item_id" class="form-select form-select-sm" style="width: 220px">
                        <option value="">Semua Barang</option>
                        @foreach ($items as $it)<option value="{{ $it->id }}" {{ (string) request('item_id') === (string) $it->id ? 'selected' : '' }}>{{ $it->sku }} - {{ $it->name }}</option>@endforeach
                    </select>
                    <select name="location_id" class="form-select form-select-sm" style="width: 190px">
                        <option value="">Semua Lokasi</option>
                        @foreach ($locations as $l)<option value="{{ $l->id }}" {{ (string) request('location_id') === (string) $l->id ? 'selected' : '' }}>{{ $l->name }}</option>@endforeach
                    </select>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm" style="width: 150px">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm" style="width: 150px">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => 'Belum ada mutasi stok'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>Waktu</th><th>No Transaksi</th><th>Tipe</th><th>Barang</th><th>Dari</th><th>Ke</th><th class="text-end">Jumlah</th></tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="small">{{ $row->occurred_at?->format('Y-m-d H:i') }}</td>
                                    <td class="fw-semibold">{{ $row->movement_no }}</td>
                                    <td>@include('partials.status-badge', ['value' => $row->movement_type])</td>
                                    <td>{{ $row->item?->name }}</td>
                                    <td>{{ $row->sourceLocation?->name ?? '-' }}</td>
                                    <td>{{ $row->destinationLocation?->name ?? '-' }}</td>
                                    <td class="text-end fw-bold">{{ $row->quantity }}</td>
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

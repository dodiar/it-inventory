@extends('layouts.app')

@section('title', 'Dashboard — IT Inventory')

@section('page-actions')
    @if (in_array(auth()->user()?->role?->code, ['ADMIN', 'IT_STAFF'], true))
        <div class="btn-list">
            <a href="{{ route('stock-movements.index') }}" class="btn btn-primary">Catat Transaksi Stok</a>
            <a href="{{ route('assets.index') }}" class="btn btn-outline-primary">Registrasi Aset</a>
            <a href="{{ route('asset-assignments.index') }}" class="btn btn-outline-secondary">Assign Aset</a>
        </div>
    @endif
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Ringkasan Operasional', 'title' => 'Dashboard'])

<div class="page-body">
    <div class="container-xl">
        <div class="row row-deck row-cards mb-4">
            @foreach ([
                'AVAILABLE' => 'Aset Tersedia',
                'IN_USE' => 'Sedang Dipakai',
                'MAINTENANCE' => 'Maintenance',
                'RETIRED' => 'Retired',
                'LOST' => 'Hilang',
            ] as $key => $label)
                <div class="col-sm-6 col-lg">
                    <div class="card">
                        <div class="card-body">
                            <div class="subheader">{{ $label }}</div>
                            <div class="h1 mb-1">{{ $statusCounts[$key] ?? 0 }}</div>
                            @include('partials.status-badge', ['value' => $key])
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row row-cards">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Peringatan Stok di Bawah Minimum</h3>
                        <div class="card-actions">
                            <a href="{{ route('reports.stock') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                        </div>
                    </div>
                    @if ($lowStock->isEmpty())
                        @include('partials.empty-state', ['title' => 'Semua stok aman', 'subtitle' => 'Tidak ada item di bawah batas minimum.'])
                    @else
                        <div class="table-responsive">
                            <table class="table table-vcenter card-table">
                                <thead>
                                    <tr>
                                        <th>SKU / Barang</th>
                                        <th>Lokasi</th>
                                        <th class="text-end">Saldo</th>
                                        <th class="text-end">Min</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($lowStock as $row)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $row->item?->name }}</div>
                                                <div class="small text-secondary">{{ $row->item?->sku }}</div>
                                            </td>
                                            <td>{{ $row->location?->name }}</td>
                                            <td class="text-end text-danger fw-bold">{{ $row->quantity }}</td>
                                            <td class="text-end">{{ $row->min_quantity }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Tiket Maintenance Terbuka</h3>
                        <div class="card-actions">
                            <a href="{{ route('maintenance-tickets.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                        </div>
                    </div>
                    @if ($openTickets->isEmpty())
                        @include('partials.empty-state', ['title' => 'Tidak ada tiket OPEN'])
                    @else
                        <div class="table-responsive">
                            <table class="table table-vcenter card-table">
                                <thead>
                                    <tr>
                                        <th>No Tiket</th>
                                        <th>Aset</th>
                                        <th>Keluhan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($openTickets as $ticket)
                                        <tr>
                                            <td class="fw-semibold">{{ $ticket->ticket_no }}</td>
                                            <td>{{ $ticket->asset?->asset_tag }}</td>
                                            <td class="text-truncate" style="max-width: 220px">{{ $ticket->issue_description }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

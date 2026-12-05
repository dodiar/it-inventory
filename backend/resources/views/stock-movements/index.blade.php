@extends('layouts.app')

@section('title', 'Mutasi & Transaksi Stok — IT Inventory')

@php
    $canWrite = in_array(auth()->user()?->role?->code, ['ADMIN', 'IT_STAFF'], true);
@endphp

@section('page-actions')
    @if ($canWrite)
        <div class="btn-list">
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modal-receipt">+ Barang Masuk</button>
            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#modal-issue">- Barang Keluar</button>
            <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#modal-transfer">Transfer</button>
            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modal-adjustment">Penyesuaian</button>
        </div>
    @endif
@endsection

@section('content')
@include('partials.page-header', ['pretitle' => 'Stok Gudang', 'title' => 'Mutasi & Transaksi Stok'])

<div class="page-body">
    <div class="container-xl">
        @include('partials.flash-and-errors')

        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('stock-movements.index') }}" class="d-flex flex-wrap gap-2 w-100">
                    <select name="movement_type" class="form-select form-select-sm" style="width: 170px">
                        <option value="">Semua Tipe</option>
                        @foreach (['RECEIVE', 'ISSUE', 'TRANSFER', 'ADJUST_IN', 'ADJUST_OUT'] as $type)
                            <option value="{{ $type }}" {{ request('movement_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                    <select name="item_id" class="form-select form-select-sm" style="width: 220px">
                        <option value="">Semua Barang</option>
                        @foreach ($quantityItems as $it)
                            <option value="{{ $it->id }}" {{ (string) request('item_id') === (string) $it->id ? 'selected' : '' }}>{{ $it->sku }} - {{ $it->name }}</option>
                        @endforeach
                    </select>
                    <select name="location_id" class="form-select form-select-sm" style="width: 180px">
                        <option value="">Semua Lokasi</option>
                        @foreach ($stockLocations as $loc)
                            <option value="{{ $loc->id }}" {{ (string) request('location_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm" style="width: 150px">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm" style="width: 150px">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => 'Belum ada transaksi stok'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead>
                            <tr><th>No Transaksi</th><th>Tipe</th><th>Barang</th><th>Asal</th><th>Tujuan</th><th class="text-end">Jumlah</th><th>Waktu</th><th class="w-1">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row->movement_no }}</td>
                                    <td>@include('partials.status-badge', ['value' => $row->movement_type])</td>
                                    <td>{{ $row->item?->name }}</td>
                                    <td>{{ $row->sourceLocation?->name ?? '-' }}</td>
                                    <td>{{ $row->destinationLocation?->name ?? '-' }}</td>
                                    <td class="text-end fw-bold">{{ $row->quantity }}</td>
                                    <td class="small text-secondary">{{ $row->occurred_at?->format('Y-m-d H:i') }}</td>
                                    <td>
                                        @if ($row->reversal_exists)
                                            <span class="badge bg-secondary-lt">Reversed</span>
                                        @elseif ($canWrite && !$row->reversal_of_movement_id)
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modal-reverse-{{ $row->id }}">Reverse</button>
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
    @if (!$row->reversal_exists && !$row->reversal_of_movement_id)
        @php $revModal = 'modal-reverse-' . $row->id; @endphp
        <div class="modal modal-blur fade" id="{{ $revModal }}" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('stock-movements.reverse', $row) }}" data-confirm-title="Konfirmasi Reversal" data-confirm="Jurnal pembalik akan dibuat untuk {{ $row->movement_no }}." data-confirm-btn="Ya, Reverse">
                        @csrf
                        <input type="hidden" name="_modal" value="{{ $revModal }}">
                        <div class="modal-header"><h5 class="modal-title">Reverse {{ $row->movement_no }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <div class="modal-body">
                            <p class="text-secondary">Transaksi <strong>{{ $row->movement_no }}</strong> ({{ $row->movement_type }}, jumlah {{ $row->quantity }}) akan dibuatkan jurnal pembalik.</p>
                            <div class="mb-3"><label class="form-label">Alasan Pembatalan <span class="text-danger">*</span></label><textarea name="reason" class="form-control" rows="2" required>{{ old('_modal') === $revModal ? old('reason') : '' }}</textarea></div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-danger">Proses Reversal</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endforeach

<!-- Receipt Modal -->
<div class="modal modal-blur fade" id="modal-receipt" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('stock-receipts.store') }}" data-confirm-title="Konfirmasi Barang Masuk" data-confirm="Catat penerimaan stok ke gudang tujuan?" data-confirm-btn="Ya, Simpan">
            @csrf <input type="hidden" name="_modal" value="modal-receipt">
            <div class="modal-header"><h5 class="modal-title">Catat Barang Masuk (Receipt)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Barang (QUANTITY) *</label><select name="item_id" class="form-select" required><option value="">-- Pilih --</option>@foreach ($quantityItems as $it)<option value="{{ $it->id }}" {{ old('_modal') === 'modal-receipt' && (string) old('item_id') === (string) $it->id ? 'selected' : '' }}>{{ $it->sku }} - {{ $it->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Lokasi Tujuan *</label><select name="to_location_id" class="form-select" required><option value="">-- Pilih Gudang --</option>@foreach ($stockLocations as $loc)<option value="{{ $loc->id }}" {{ old('_modal') === 'modal-receipt' && (string) old('to_location_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Jumlah *</label><input type="number" step="0.001" min="0.001" name="quantity" value="{{ old('_modal') === 'modal-receipt' ? old('quantity', 1) : 1 }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">No Referensi</label><input type="text" name="reference_no" value="{{ old('_modal') === 'modal-receipt' ? old('reference_no') : '' }}" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="2">{{ old('_modal') === 'modal-receipt' ? old('notes') : '' }}</textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-success">Simpan Receipt</button></div>
        </form>
    </div></div>
</div>

<!-- Issue Modal -->
<div class="modal modal-blur fade" id="modal-issue" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('stock-issues.store') }}" data-confirm-title="Konfirmasi Barang Keluar" data-confirm="Kurangi saldo stok dari gudang sumber?" data-confirm-btn="Ya, Keluarkan">
            @csrf <input type="hidden" name="_modal" value="modal-issue">
            <div class="modal-header"><h5 class="modal-title">Catat Barang Keluar (Issue)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Barang (QUANTITY) *</label><select name="item_id" class="form-select" required><option value="">-- Pilih --</option>@foreach ($quantityItems as $it)<option value="{{ $it->id }}" {{ old('_modal') === 'modal-issue' && (string) old('item_id') === (string) $it->id ? 'selected' : '' }}>{{ $it->sku }} - {{ $it->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Lokasi Sumber *</label><select name="from_location_id" class="form-select" required><option value="">-- Pilih Gudang --</option>@foreach ($stockLocations as $loc)<option value="{{ $loc->id }}" {{ old('_modal') === 'modal-issue' && (string) old('from_location_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Pegawai Penerima (Opsional)</label><select name="employee_id" class="form-select"><option value="">-- Umum / Tanpa Pegawai --</option>@foreach ($employees as $emp)<option value="{{ $emp->id }}" {{ old('_modal') === 'modal-issue' && (string) old('employee_id') === (string) $emp->id ? 'selected' : '' }}>{{ $emp->employee_code }} - {{ $emp->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Jumlah *</label><input type="number" step="0.001" min="0.001" name="quantity" value="{{ old('_modal') === 'modal-issue' ? old('quantity', 1) : 1 }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">No Referensi</label><input type="text" name="reference_no" value="{{ old('_modal') === 'modal-issue' ? old('reference_no') : '' }}" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="2">{{ old('_modal') === 'modal-issue' ? old('notes') : '' }}</textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-warning">Simpan Issue</button></div>
        </form>
    </div></div>
</div>

<!-- Transfer Modal -->
<div class="modal modal-blur fade" id="modal-transfer" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('stock-transfers.store') }}" data-confirm-title="Konfirmasi Transfer Stok" data-confirm="Pindahkan stok antar gudang secara atomik?" data-confirm-btn="Ya, Transfer">
            @csrf <input type="hidden" name="_modal" value="modal-transfer">
            <div class="modal-header"><h5 class="modal-title">Transfer Stok Antar Gudang</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Barang (QUANTITY) *</label><select name="item_id" class="form-select" required><option value="">-- Pilih --</option>@foreach ($quantityItems as $it)<option value="{{ $it->id }}" {{ old('_modal') === 'modal-transfer' && (string) old('item_id') === (string) $it->id ? 'selected' : '' }}>{{ $it->sku }} - {{ $it->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Dari Gudang *</label><select name="from_location_id" class="form-select" required><option value="">-- Pilih Asal --</option>@foreach ($stockLocations as $loc)<option value="{{ $loc->id }}" {{ old('_modal') === 'modal-transfer' && (string) old('from_location_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Ke Gudang *</label><select name="to_location_id" class="form-select" required><option value="">-- Pilih Tujuan --</option>@foreach ($stockLocations as $loc)<option value="{{ $loc->id }}" {{ old('_modal') === 'modal-transfer' && (string) old('to_location_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Jumlah *</label><input type="number" step="0.001" min="0.001" name="quantity" value="{{ old('_modal') === 'modal-transfer' ? old('quantity', 1) : 1 }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">No Referensi</label><input type="text" name="reference_no" value="{{ old('_modal') === 'modal-transfer' ? old('reference_no') : '' }}" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" class="form-control" rows="2">{{ old('_modal') === 'modal-transfer' ? old('notes') : '' }}</textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-info">Simpan Transfer</button></div>
        </form>
    </div></div>
</div>

<!-- Adjustment Modal -->
<div class="modal modal-blur fade" id="modal-adjustment" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form method="POST" action="{{ route('stock-adjustments.store') }}" data-confirm-title="Konfirmasi Penyesuaian Stok" data-confirm="Catat penyesuaian stok opname?" data-confirm-btn="Ya, Simpan">
            @csrf <input type="hidden" name="_modal" value="modal-adjustment">
            <div class="modal-header"><h5 class="modal-title">Penyesuaian Stok (Adjustment)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Barang (QUANTITY) *</label><select name="item_id" class="form-select" required><option value="">-- Pilih --</option>@foreach ($quantityItems as $it)<option value="{{ $it->id }}" {{ old('_modal') === 'modal-adjustment' && (string) old('item_id') === (string) $it->id ? 'selected' : '' }}>{{ $it->sku }} - {{ $it->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Lokasi Gudang *</label><select name="location_id" class="form-select" required><option value="">-- Pilih Gudang --</option>@foreach ($stockLocations as $loc)<option value="{{ $loc->id }}" {{ old('_modal') === 'modal-adjustment' && (string) old('location_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label">Arah Penyesuaian *</label><select name="direction" class="form-select" required><option value="IN" {{ old('_modal') === 'modal-adjustment' && old('direction') === 'IN' ? 'selected' : '' }}>IN (Tambah Stok)</option><option value="OUT" {{ old('_modal') === 'modal-adjustment' && old('direction') === 'OUT' ? 'selected' : '' }}>OUT (Kurangi Stok)</option></select></div>
                <div class="mb-3"><label class="form-label">Jumlah *</label><input type="number" step="0.001" min="0.001" name="quantity" value="{{ old('_modal') === 'modal-adjustment' ? old('quantity', 1) : 1 }}" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Catatan / Alasan *</label><textarea name="notes" class="form-control" rows="2" required>{{ old('_modal') === 'modal-adjustment' ? old('notes') : '' }}</textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan Adjustment</button></div>
        </form>
    </div></div>
</div>
@endif
@endsection

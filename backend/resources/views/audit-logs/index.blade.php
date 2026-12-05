@extends('layouts.app')

@section('title', 'Audit Logs — IT Inventory')

@section('content')
@include('partials.page-header', ['pretitle' => 'Administrasi', 'title' => 'Audit Logs (Append-Only)'])

<div class="page-body">
    <div class="container-xl">
        @include('partials.flash-and-errors')

        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('audit-logs.index') }}" class="d-flex flex-wrap gap-2 w-100">
                    <input type="text" name="entity_type" value="{{ request('entity_type') }}" class="form-control form-control-sm" style="width: 160px" placeholder="Entitas (mis. items)">
                    <input type="text" name="action" value="{{ request('action') }}" class="form-control form-control-sm" style="width: 160px" placeholder="Aksi (mis. CREATE)">
                    <select name="actor_user_id" class="form-select form-select-sm" style="width: 180px">
                        <option value="">Semua Aktor</option>
                        @foreach ($users as $u)<option value="{{ $u->id }}" {{ (string) request('actor_user_id') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>@endforeach
                    </select>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm" style="width: 150px">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm" style="width: 150px">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                </form>
            </div>

            @if ($rows->isEmpty())
                @include('partials.empty-state', ['title' => 'Belum ada log audit'])
            @else
                <div class="table-responsive">
                    <table class="table table-vcenter card-table">
                        <thead><tr><th>Waktu</th><th>Aktor</th><th>Aksi</th><th>Entitas</th><th>ID</th><th class="w-1">Detail</th></tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td class="small">{{ $row->created_at?->format('Y-m-d H:i:s') }}</td>
                                    <td>{{ $row->actor?->name ?? 'System' }}</td>
                                    <td><span class="badge bg-azure-lt">{{ $row->action }}</span></td>
                                    <td>{{ $row->entity_type }}</td>
                                    <td>{{ $row->entity_id }}</td>
                                    <td><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-audit-{{ $row->id }}">Lihat Perubahan</button></td>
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

@foreach ($rows as $row)
<div class="modal modal-blur fade" id="modal-audit-{{ $row->id }}" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Detail Audit #{{ $row->id }} ({{ $row->action }})</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <h6>Before Data</h6>
                    <pre class="bg-dark text-white p-3 rounded small" style="max-height: 360px; overflow: auto"><code>{{ json_encode($row->before_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</code></pre>
                </div>
                <div class="col-md-6 mb-3">
                    <h6>After Data</h6>
                    <pre class="bg-dark text-white p-3 rounded small" style="max-height: 360px; overflow: auto"><code>{{ json_encode($row->after_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</code></pre>
                </div>
            </div>
        </div>
    </div></div>
</div>
@endforeach
@endsection

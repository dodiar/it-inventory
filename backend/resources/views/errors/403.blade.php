@extends('layouts.guest')

@section('title', '403 — Akses Ditolak')

@section('content')
<div class="page page-center">
    <div class="container-tight py-4">
        <div class="empty">
            <div class="empty-header">403</div>
            <p class="empty-title">Akses Ditolak</p>
            <p class="empty-subtitle text-secondary">
                Anda tidak memiliki izin untuk mengakses halaman atau tindakan ini.
            </p>
            <div class="empty-action">
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary">
                    Kembali
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

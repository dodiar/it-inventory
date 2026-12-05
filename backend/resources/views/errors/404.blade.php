@extends('layouts.guest')

@section('title', '404 — Halaman Tidak Ditemukan')

@section('content')
<div class="page page-center">
    <div class="container-tight py-4">
        <div class="empty">
            <div class="empty-header">404</div>
            <p class="empty-title">Data atau Halaman Tidak Ditemukan</p>
            <p class="empty-subtitle text-secondary">
                Halaman yang Anda cari tidak tersedia atau data telah dipindahkan ke Trash.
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

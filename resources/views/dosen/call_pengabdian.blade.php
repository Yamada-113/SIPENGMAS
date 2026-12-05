@extends('layouts.app')

@section('title', 'Call Pengabdian')

@section('content')
    <div class="container">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
            <div>
                <h1 class="h4 fw-bold mb-1">Daftar Call Pengabdian</h1>
                <p class="text-muted mb-0">Pengumuman call pengabdian yang sedang dibuka.</p>
            </div>
            <a href="{{ route('dosen.pengabdian') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Dasbor
            </a>
        </div>

        @include('shared.partials.announcements', [
            'kategori' => 'Pengabdian',
            'isActive' => true,
        ])
    </div>
@endsection

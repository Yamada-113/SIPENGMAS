@extends('layouts.app')

@section('title', 'Call Penelitian')

@section('content')
    <div class="container">
        <div class="mb-3">
            <div>
                <h1 class="h4 fw-bold mb-1">Daftar Call Penelitian</h1>
                <p class="text-muted mb-0">Pengumuman call penelitian yang sedang dibuka.</p>
            </div>
        </div>

        @include('shared.partials.announcements', [
            'kategori' => 'Penelitian',
            'isActive' => true,
        ])
    </div>
@endsection

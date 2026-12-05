@extends('layouts.app')

@section('title', 'Call Pengabdian')

@section('content')
    <div class="container">
        <div class="mb-3">
            <div>
                <h1 class="h4 fw-bold mb-1">Daftar Call Pengabdian</h1>
                <p class="text-muted mb-0">Pengumuman call pengabdian yang sedang dibuka.</p>
            </div>
        </div>

        @include('shared.partials.announcements', [
            'kategori' => 'Pengabdian',
            'isActive' => true,
        ])
    </div>
@endsection

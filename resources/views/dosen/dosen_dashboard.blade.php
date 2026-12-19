@extends('layouts.app')

@section('title', 'Dasbor Dosen')

@section('content')
    {{-- ALERT SUKSES --}}
    @if (session('success'))
        <div id="floating-alert-container" style="position: fixed; top: 20px; right: 20px; z-index: 1050;"></div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const container = document.getElementById('floating-alert-container');
                if (container) {
                    const alertDiv = document.createElement('div');
                    alertDiv.className = `alert alert-success shadow-lg alert-dismissible fade show`;
                    alertDiv.role = 'alert';
                    alertDiv.innerHTML = `
                    <div class="d-flex align-items-center">
                        <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                        <div>{{ session('success') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    `;
                    container.appendChild(alertDiv);
                    setTimeout(() => {
                        alertDiv.classList.remove('show');
                        setTimeout(() => alertDiv.remove(), 300);
                    }, 3000);
                }
            });
        </script>
    @endif
    <div class="container">
        <ul class="nav nav-pills nav-fill module-switcher mb-3" id="dashboardModuleTabs" role="tablist"
            aria-label="Pilih modul">
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $activeModule === 'penelitian' ? 'active' : '' }}" id="penelitian-tab"
                    href="{{ route('dosen.penelitian') }}"
                    data-bs-toggle="tab" data-bs-target="#penelitian-pane" role="tab"
                    aria-controls="penelitian-pane"
                    aria-selected="{{ $activeModule === 'penelitian' ? 'true' : 'false' }}">
                    Penelitian
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link {{ $activeModule === 'pengabdian' ? 'active' : '' }}" id="pengabdian-tab"
                    href="{{ route('dosen.pengabdian') }}"
                    data-bs-toggle="tab" data-bs-target="#pengabdian-pane" role="tab"
                    aria-controls="pengabdian-pane"
                    aria-selected="{{ $activeModule === 'pengabdian' ? 'true' : 'false' }}">
                    Pengabdian
                </a>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade {{ $activeModule === 'penelitian' ? 'show active' : '' }}" id="penelitian-pane"
                role="tabpanel" aria-labelledby="penelitian-tab" tabindex="0">
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card text-white shadow-sm" style="background-color: #8BC3B4;">
                            <div class="card-body p-4">
                                <h5 class="card-title">Dasbor Dosen</h5>
                                <p class="card-text mb-0">Anda dapat mengajukan usulan terkait dengan layanan berikut:</p>
                            </div>
                            <div class="p-4 pt-0">
                                <div class="row justify-content-center g-3">
                                    <div class="col-lg-3 col-md-4 col-sm-6">
                                        <a href="{{ route('dosen.pengajuan.skema', ['kategori' => 'Penelitian']) }}"
                                            class="text-decoration-none action-card-link h-100">
                                        <div class="card shadow-sm h-100 action-card research-action-card">
                                            <div class="card-body text-center p-4">
                                                <i class="bi bi-clipboard-check-fill fs-2 action-icon"
                                                    style="color: #378a75;"></i>
                                                <h6 class="card-title mt-2 mb-0 action-title"
                                                    style="color: #378a75;">Usulan Penelitian Baru</h6>
                                            </div>
                                        </div>
                                        </a>
                                    </div>
                                    <div class="col-lg-3 col-md-4 col-sm-6">
                                        <div class="card shadow-sm h-100 action-card research-action-card">
                                            <div class="card-body text-center p-4">
                                                <i class="bi bi-people-fill fs-2 action-icon"
                                                    style="color: #378a75;"></i>
                                                <h6 class="card-title mt-2 mb-0 action-title"
                                                    style="color: #378a75;">Anggota Penelitian Request</h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-white border-bottom-0 pt-3 pb-2">
                                <h6 class="fw-bold mb-0 text-secondary text-uppercase">
                                    <i class="bi bi-clock-history me-2"></i>Status Usulan Terakhir
                                </h6>
                            </div>
                            @if (isset($lastProposalPenelitian) && $lastProposalPenelitian)
                                <div class="card-body p-0">
                                    <div class="list-group list-group-flush">
                                        <div class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                            <div>
                                                <h5 class="mb-2 fw-bold text-dark">
                                                    <span class="badge bg-primary me-2">Penelitian</span>
                                                    {{ $lastProposalPenelitian->identitas->judul ?? 'Tanpa Judul' }}
                                                </h5>
                                                <div class="d-flex align-items-center flex-wrap gap-2">
                                                    <span class="text-secondary" style="font-size: 1rem;">
                                                        Tanggal Ajuan: <span class="fw-bold text-dark">{{ $lastProposalPenelitian->created_at->format('d-m-Y') }}</span>
                                                    </span>
                                                    <span class="text-secondary mx-1 d-none d-md-inline">•</span>
                                                    <span class="text-secondary" style="font-size: 1rem;">
                                                        Skema: <span class="fw-bold text-dark">{{ $lastProposalPenelitian->skemaRef->nama ?? '-' }}</span>
                                                    </span>
                                                    <span class="text-secondary mx-1 d-none d-md-inline">•</span>
                                                    <span class="text-secondary" style="font-size: 1rem;">
                                                        Status:
                                                        <span class="badge bg-{{ $lastProposalPenelitian->status_color }} bg-opacity-10 text-{{ $lastProposalPenelitian->status_color }} fs-6 px-3 py-1 ms-1">
                                                            {{ $lastProposalPenelitian->status_label }}
                                                        </span>
                                                    </span>
                                                </div>
                                            </div>
                                            <a href="{{ route('dosen.detail_proposal', $lastProposalPenelitian->id) }}"
                                                class="btn btn-outline-primary fw-bold px-4 py-2 ms-3">Lihat Detail</a>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="card-body text-center py-5">
                                    <img src="{{ asset('images/empty.png') }}" alt="Belum ada proposal penelitian"
                                        style="width: 110px; opacity: 0.7;" class="d-block mx-auto mb-2">
                                    <p class="text-muted fw-semibold mb-0">Belum ada proposal penelitian.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                @include('shared.partials.announcements', [
                    'kategori' => 'Penelitian',
                    'isActive' => $activeModule === 'penelitian',
                    'moreUrl' => route('dosen.call_penelitian'),
                ])

                <div class="row mb-4 g-3">
                    <div class="col-12">
                        <h6 class="text-uppercase fw-bold text-secondary mb-3">Profil Anda</h6>
                        <div class="row g-3">
                            <div class="col-12 col-lg-2">
                                <div class="card shadow-sm h-100 border-0">
                                    <div class="card-body p-3 d-flex flex-column justify-content-center align-items-center text-center">
                                        <div class="mb-2 bg-light rounded-circle d-flex align-items-center justify-content-center"
                                            style="width: 60px; height: 60px;">
                                            <i class="bi bi-person-fill text-secondary fs-2"></i>
                                        </div>
                                        <small class="text-uppercase text-secondary fw-bold mb-1">Identitas</small>
                                        <h6 class="fw-bold mb-1 text-dark text-truncate w-100">
                                            {{ auth()->user()->name }}
                                        </h6>
                                        <span class="badge bg-light text-dark border px-2 py-1 mt-1">
                                            NIP: {{ auth()->user()->nidn ?? '-' }}
                                        </span>
                                        <a href="{{ route('profile.edit') }}"
                                            class="btn btn-outline-primary rounded-pill px-3 py-1 btn-sm fw-bold mt-2">
                                            <i class="bi bi-pencil-square me-1"></i> Edit
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-lg-5">
                                <div class="d-flex flex-column gap-2 h-100">
                                    @foreach ([['Semua Usulan', 'bi-people-fill'], ['Penelitian Didanai', 'bi-journal-check']] as [$label, $icon])
                                        @if ($loop->first)
                                            <a href="{{ route('dosen.statistik.list', 'semua_usulan') }}" class="text-decoration-none dashboard-stat-card-link">
                                        @endif
                                        <div class="card shadow-sm border-0 stat-card dashboard-stat-card">
                                            <div class="card-body p-2 d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h5 class="fw-bold mb-0 text-dark">
                                                        {{ $loop->first ? ($stats['anggota'] ?? 0) : ($stats['penelitian_didanai'] ?? 0) }}
                                                    </h5>
                                                    <small class="text-muted">{{ $label }}</small>
                                                </div>
                                                <i class="bi {{ $icon }} fs-4" style="color: #8BC3B4;"></i>
                                            </div>
                                        </div>
                                        @if ($loop->first)
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-12 col-lg-5">
                                <div class="d-flex flex-column gap-2 h-100">
                                    @foreach ([['Total Artikel', 'bi-file-earmark-text-fill'], ['Total Sertifikat', 'bi-award-fill'], ['Total HKI', 'bi-patch-check-fill']] as [$label, $icon])
                                        <div class="card shadow-sm border-0 stat-card dashboard-stat-card">
                                            <div class="card-body p-2 d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="fw-bold mb-0 text-dark">
                                                        {{ $stats[strtolower(str_replace(' ', '_', str_replace('Total ', '', $label)))] ?? 0 }}
                                                    </h6>
                                                    <small class="text-muted">{{ $label }}</small>
                                                </div>
                                                <i class="bi {{ $icon }} fs-5" style="color: #8BC3B4;"></i>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-12">
                        <h6 class="text-uppercase fw-bold text-secondary mb-3">Panduan</h6>
                        <div class="card shadow-sm border-0">
                            <div class="card-body d-flex justify-content-between align-items-center gap-3">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-file-earmark-pdf-fill me-3 fs-5" style="color: #8BC3B4;"></i>
                                    <span class="fw-medium">Panduan Penelitian</span>
                                </div>
                                <button type="button" class="btn btn-sm btn-download research-download" disabled>
                                    Download
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade {{ $activeModule === 'pengabdian' ? 'show active' : '' }}" id="pengabdian-pane"
                role="tabpanel" aria-labelledby="pengabdian-tab" tabindex="0">
        {{-- 1. Banner Header --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="card text-white shadow-sm" style="background-color: #8BC3B4;">
                    <div class="card-body p-4">
                        <h5 class="card-title">Dasbor Dosen</h5>
                        <p class="card-text mb-0">Anda dapat mengajukan usulan terkait dengan layanan berikut:</p>
                    </div>
                    <div class="p-4 pt-0">
                        <div class="row justify-content-center g-3">
                            {{-- KARTU 1: USULAN BARU --}}
                            <div class="col-lg-3 col-md-4 col-sm-6">
                                <a href="{{ route('dosen.pengajuan.skema', ['kategori' => 'Pengabdian']) }}"
                                    class="text-decoration-none action-card-link">
                                    <div class="card shadow-sm action-card h-100"
                                        style="border-radius: 0.5rem; border: none;">
                                        <div class="card-body text-center p-4">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32"
                                                fill="#378a75" class="bi bi-clipboard-check-fill action-icon mx-auto mb-2"
                                                viewBox="0 0 16 16">
                                                <path
                                                    d="M6.5 0A1.5 1.5 0 0 0 5 1.5v1A1.5 1.5 0 0 0 6.5 4h3A1.5 1.5 0 0 0 11 2.5v-1A1.5 1.5 0 0 0 9.5 0zm3 1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5z" />
                                                <path
                                                    d="M4 1.5H3a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V3.5a2 2 0 0 0-2-2h-1v1A2.5 2.5 0 0 1 9.5 5h-3A2.5 2.5 0 0 1 4 2.5zm6.854 7.354-3 3a.5.5 0 0 1-.708 0l-1.5-1.5a.5.5 0 0 1 .708-.708L7.5 10.793l2.646-2.647a.5.5 0 0 1 .708.708" />
                                            </svg>
                                            <h6 class="card-title mb-0 mt-2 action-title" style="color: #378a75;">Usulan
                                                Pengabdian Baru</h6>
                                        </div>
                                    </div>
                                </a>
                            </div>

                            {{-- KARTU 2: ANGGOTA REQUEST (POSISI COUNT DIPERBAIKI SEPERTI WADEK) --}}
                            <div class="col-lg-3 col-md-4 col-sm-6">
                                <a href="{{ route('dosen.anggota_request') }}"
                                    class="text-decoration-none action-card-link">
                                    <div class="card shadow-sm action-card h-100"
                                        style="border-radius: 0.5rem; border: none;">

                                        {{-- Position Relative ada di card-body --}}
                                        <div class="card-body text-center p-4 position-relative">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32"
                                                fill="#378a75" class="bi bi-people-fill action-icon mx-auto mb-2"
                                                viewBox="0 0 16 16">
                                                <path
                                                    d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6m-5.784 6A2.238 2.238 0 0 1 5 13c0-1.355.68-2.75 1.936-3.72A6.325 6.325 0 0 0 5 9c-4 0-5 3-5 4s1 1 1 1zM4.5 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5" />
                                            </svg>
                                            <h6 class="card-title mb-0 mt-2 action-title" style="color: #378a75;">Anggota
                                                Pengabdian Request</h6>

                                            {{-- Badge Hitung Request --}}
                                            @php
                                                $reqCount = \Illuminate\Support\Facades\DB::table(
                                                    'proposal_core_anggota_dosen',
                                                )
                                                    ->where('nidn', Auth::user()->nidn)
                                                    ->where('is_approved_dosen', 0)
                                                    ->count();
                                            @endphp

                                            {{-- POSISI BADGE: Top Right Corner (Floating like Wadek) --}}
                                            <span
                                                class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light {{ $reqCount == 0 ? 'd-none' : '' }}">
                                                {{ $reqCount }}
                                            </span>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Status Usulan Terakhir --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white border-bottom-0 pt-3 pb-2">
                        <h6 class="fw-bold mb-0 text-secondary text-uppercase" style="letter-spacing: 0.5px;">
                            <i class="bi bi-clock-history me-2"></i>Status Usulan Terakhir
                        </h6>
                    </div>

                    <div class="card-body p-0">
                        @if (isset($lastProposalPengabdian) && $lastProposalPengabdian)
                            <div class="list-group list-group-flush">
                                <div class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                    <div>
                                        {{-- Judul (Via Relasi Identitas) --}}
                                        <h5 class="mb-2 fw-bold text-dark">
                                            <span class="badge bg-success me-2">Pengabdian</span>
                                            {{ $lastProposalPengabdian->identitas->judul ?? 'Tanpa Judul' }}
                                        </h5>

                                        <div class="d-flex align-items-center flex-wrap gap-2">

                                            {{-- 1. Tanggal (Format Langsung di Blade) --}}
                                            <span class="text-secondary" style="font-size: 1rem;">
                                                Tanggal Ajuan: <span
                                                    class="fw-bold text-dark">{{ $lastProposalPengabdian->created_at->format('d-m-Y') }}</span>
                                            </span>

                                            <span class="text-secondary mx-1 d-none d-md-inline">•</span>

                                            {{-- 2. Skema (GUNAKAN ACCESSOR MODEL) --}}
                                            <span class="text-secondary" style="font-size: 1rem;">
                                                Skema: <span
                                                    class="fw-bold text-dark">{{ $lastProposalPengabdian->skemaRef->nama ?? '-' }}</span>
                                            </span>

                                            <span class="text-secondary mx-1 d-none d-md-inline">•</span>

                                            {{-- 3. Status (GUNAKAN ACCESSOR MODEL) --}}
                                            <span class="text-secondary" style="font-size: 1rem;">
                                                Status:
                                                <span
                                                    class="badge bg-{{ $lastProposalPengabdian->status_color }} bg-opacity-10 text-{{ $lastProposalPengabdian->status_color }} fs-6 px-3 py-1 ms-1">
                                                    {{ $lastProposalPengabdian->status_label }}
                                                </span>
                                            </span>
                                        </div>
                                    </div>
                                    <a href="{{ route('dosen.detail_proposal', $lastProposalPengabdian->id) }}"
                                        class="btn btn-outline-primary fw-bold px-4 py-2 ms-3">Lihat Detail</a>
                                </div>
                            </div>
                        @else
                            <div class="card-body d-flex flex-column align-items-center justify-content-center p-5">
                                <img src="{{ asset('images/empty.png') }}" alt="Kosong"
                                    style="width: 270px; opacity: 0.7;" class="mb-3">
                                <h6 class="text-muted fw-bold">Belum ada proposal.</h6>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @include('shared.partials.announcements', [
            'kategori' => 'Pengabdian',
            'isActive' => $activeModule === 'pengabdian',
            'moreUrl' => route('dosen.call_pengabdian'),
        ])

        {{-- 3. Profil & Statistik --}}
        <div class="row mb-4">
            <div class="col-12">
                <h6 class="text-uppercase fw-bold text-secondary mb-3" style="letter-spacing: 1px; font-size: 1rem;">Profil
                    Anda</h6>
                <div class="row g-3">
                    {{-- Identitas --}}
                            <div class="col-12 col-lg-2">
                        <div class="card shadow-sm h-100 border-0">
                            <div
                                class="card-body p-3 d-flex flex-column justify-content-center align-items-center text-center">
                                <div class="mb-2 bg-light rounded-circle d-flex align-items-center justify-content-center shadow-sm"
                                    style="width: 60px; height: 60px;">
                                    <i class="bi bi-person-fill text-secondary" style="font-size: 2rem;"></i>
                                </div>
                                <small class="text-uppercase text-secondary fw-bold mb-1"
                                    style="font-size: 0.8rem; letter-spacing: 1px;">Identitas</small>
                                <h6 class="fw-bold mb-1 text-dark text-truncate w-100" title="{{ auth()->user()->name }}">
                                    {{ auth()->user()->name }}</h6>
                                <span class="badge bg-light text-dark border px-2 py-1 mt-1 mb-2"
                                    style="font-size: 0.75rem;">
                                    NIP: {{ auth()->user()->nidn ?? '-' }}
                                </span>
                                <a href="{{ route('profile.edit') }}"
                                    class="btn btn-outline-primary rounded-pill px-3 py-1 btn-sm fw-bold"
                                    style="font-size: 0.75rem;">
                                    <i class="bi bi-pencil-square me-1"></i> Edit
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Partial Kartu Statistik --}}
                    @include('dosen.partials.dashboard_stats_cards')
                </div>
            </div>
        </div>

        {{-- 4. Panduan --}}
        <div class="row mb-4" style="margin-top: 10px;">
            <div class="col-12">
                <h6 class="text-uppercase fw-bold text-secondary mb-3" style="letter-spacing: 1px; font-size: 1rem;">Panduan
                </h6>
                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            @forelse ($kumpulanPanduan as $panduan)
                                <div class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                    <div class="d-flex align-items-center">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                            fill="#8BC3B4" class="bi bi-file-earmark-pdf-fill me-3" viewBox="0 0 16 16">
                                            <path
                                                d="M5.523 12.424c.14-.082.293-.162.459-.252.166-.09.337-.187.518-.293a.5.5 0 0 1 .536.002c.17.104.34.2.51.304.17.102.34.208.514.318.173.11.352.228.536.354a.5.5 0 0 0 .58.001c.19-.13.388-.268.59-.413.201-.145.408-.3.626-.463.218-.162.44-.33.669-.507a.5.5 0 0 1 .58.002c.22.168.44.33.668.507.218.163.425.318.626.463.202.145.4.283.59.413a.5.5 0 0 0 .58-.001c.184-.126.363-.244.536-.354.174-.11.344-.216.514-.318.17-.104.34-.2.51-.304a.5.5 0 0 1 .536-.002c.18.106.352.203.518.293.166.09.318.17.459.252a1.71 1.71 0 0 1 .51.414c.142.3.121.638-.03.886-.153.248-.465.447-.82.557a.97.97 0 0 1-.144.022.97.97 0 0 1-.144-.022c-.355-.11-.667-.309-.82-.557-.15-.248-.172-.586-.03-.886a1.71 1.71 0 0 1 .51-.414zM11.11 7.91l-.11.18a.5.5 0 0 1-.847.11L9 7.414v2.07a.5.5 0 0 1-1 0V7.414l-1.153.662a.5.5 0 0 1-.847-.11l-.11-.18a.5.5 0 1 1 .847-.49l1.11-1.922a.5.5 0 0 1 .848 0l1.11 1.922a.5.5 0 1 1 .847.49z" />
                                            <path
                                                d="M4 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2zm0 1h8a1 1 0 0 1 1 1v10.5a.5.5 0 0 1-.5.5h-9a.5.5 0 0 1-.5-.5V2a1 1 0 0 1 1-1" />
                                        </svg>
                                        <span style="font-weight: 500;">{{ $panduan->title }}</span>
                                    </div>
                                    <a href="{{ \Storage::url('panduan/' . $panduan->file) }}" target="_blank"
                                        class="btn btn-sm btn-download">Download</a>
                                </div>
                            @empty
                                <div class="card-body d-flex flex-column align-items-center justify-content-center p-5">
                                    <img src="{{ asset('images/empty.png') }}" alt="Belum ada panduan"
                                        style="width: 275px; opacity: 0.7;" class="mb-3">
                                    <h6 class="text-muted fw-semibold">Belum ada panduan tersedia</h6>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if (auth()->user()?->role === 'Dosen Penanggung Jawab')
        {{-- 5. Daftar Seluruh Proposal (Penanggung Jawab - A-06) --}}
        <div class="row mb-4" id="pj-proposals-section" style="margin-top: 10px;">
            <div class="col-12">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                    <div>
                        <h6 class="text-uppercase fw-bold text-secondary mb-0"
                            style="letter-spacing: 1px; font-size: 1rem;">
                            Daftar Seluruh Proposal (Penanggung Jawab)
                        </h6>
                        <small class="text-muted">
                            Pemeriksaan kelengkapan administrasi tanpa membuka isi file substansi.
                        </small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="{{ route('pemantauan_laporan_kegiatan.index') }}"
                            class="btn btn-sm btn-outline-primary text-nowrap">
                            <i class="bi bi-journal-check me-1"></i>Pemantauan Laporan
                        </a>
                        <label for="pj-per-page" class="small text-muted mb-0">Tampilkan:</label>
                        <select id="pj-per-page" class="form-select form-select-sm" style="width: auto;">
                            <option value="10">10</option>
                            <option value="20" selected>20</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                </div>

                <div id="pj-proposals-alert" class="alert d-none small py-2 px-3" role="alert"></div>

                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead style="background-color: #6f42c1; color: #fff;">
                                    <tr>
                                        <th class="py-3 px-3">Judul</th>
                                        <th class="py-3 px-3">Pengusul</th>
                                        <th class="py-3 px-3">Anggota</th>
                                        <th class="py-3 px-3">Jenis Kegiatan</th>
                                        <th class="py-3 px-3">Skala</th>
                                        <th class="py-3 px-3">Skema</th>
                                        <th class="py-3 px-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="pj-proposals-tbody">
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            Memuat data proposal...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 py-2 px-3 small text-muted">
                        <div id="pj-pagination-info">Menampilkan 0 data</div>
                        <div class="d-flex gap-2">
                            <button type="button" id="pj-prev-page" class="btn btn-sm btn-outline-secondary" disabled>
                                Sebelumnya
                            </button>
                            <button type="button" id="pj-next-page" class="btn btn-sm btn-outline-secondary" disabled>
                                Berikutnya
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

            </div>
        </div>
        {{-- Modal Lengkapi Profile (Dari Partial) --}}
        @include('dosen.partials.modal_lengkapi_profile')
    </div>
@endsection

@push('styles')
    @include('shared.styles_dashboard')
    <style>
        .module-switcher {
            flex-wrap: nowrap;
            gap: 0.25rem;
            padding: 0.25rem;
            background: #fff;
            border-radius: 0.375rem;
        }

        .module-switcher .nav-item {
            flex: 1 1 0;
            min-width: 0;
        }

        .module-switcher .nav-link {
            width: 100%;
            min-height: 2.75rem;
            color: #378a75 !important;
            font-weight: 600;
        }

        .module-switcher .nav-link.active {
            background-color: #378a75;
            color: #fff !important;
        }

        .module-switcher .nav-link:focus-visible {
            outline: 2px solid #185c4a;
            outline-offset: 2px;
        }

        .dashboard-stat-card-link {
            display: block;
            flex: 0 0 auto;
        }

        .dashboard-stat-card {
            height: 78px;
        }

        .research-action-card {
            border: 0;
            cursor: pointer;
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }

        .research-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(139, 195, 180, 0.5) !important;
            background-color: #f0f8ff;
        }

        .research-action-card:hover .action-icon {
            color: #378a75 !important;
            transform: scale(1.08);
        }

        .research-action-card:hover .action-title {
            color: #378a75 !important;
        }

        .research-action-card .action-icon,
        .research-action-card .action-title {
            transition: all 0.2s ease-in-out;
        }

        .research-download:disabled {
            opacity: 1;
        }
    </style>
@endpush

@if (auth()->user()?->role === 'Dosen Penanggung Jawab')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const endpointUrl = @json(route('api.penanggung_jawab.proposals.index'));
    const tbody = document.getElementById('pj-proposals-tbody');
    const alertBox = document.getElementById('pj-proposals-alert');
    const infoEl = document.getElementById('pj-pagination-info');
    const prevBtn = document.getElementById('pj-prev-page');
    const nextBtn = document.getElementById('pj-next-page');
    const perPageSelect = document.getElementById('pj-per-page');

    let currentPage = 1;
    let lastPage = 1;

    const escapeHtml = (value) => {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    const showAlert = (message, type = 'info') => {
        alertBox.textContent = message;
        alertBox.className = `alert alert-${type} small py-2 px-3`;
        alertBox.classList.remove('d-none');
    };

    const hideAlert = () => {
        alertBox.classList.add('d-none');
        alertBox.textContent = '';
    };

    const renderAnggota = (anggotaList) => {
        if (!Array.isArray(anggotaList) || anggotaList.length === 0) {
            return '<span class="text-muted">-</span>';
        }
        const items = anggotaList.map((item) => {
            const nama = escapeHtml(item?.nama ?? '-');
            const peran = item?.peran ? ` (${escapeHtml(item.peran)})` : '';
            const jenis = item?.jenis ? ` [${escapeHtml(item.jenis)}]` : '';
            return `<li>${nama}${peran}${jenis}</li>`;
        }).join('');
        return `<ul class="mb-0 ps-3">${items}</ul>`;
    };

    const renderRows = (rows) => {
        if (!Array.isArray(rows) || rows.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        Belum ada proposal yang ditampilkan.
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = rows.map((item) => {
            const judul = escapeHtml(item?.judul ?? '-');
            const pengusul = escapeHtml(item?.pengusul ?? '-');
            const jenisKegiatan = escapeHtml(item?.jenis_kegiatan ?? '-');
            const skala = escapeHtml(item?.skala ?? '-');
            const skema = escapeHtml(item?.skema?.label ?? item?.skema?.id ?? item?.skema ?? '-');
            const status = escapeHtml(item?.status?.label ?? item?.status?.kode ?? item?.status ?? '-');
            return `
                <tr>
                    <td class="fw-semibold text-dark">${judul}</td>
                    <td class="text-nowrap">${pengusul}</td>
                    <td>${renderAnggota(item?.anggota)}</td>
                    <td class="text-nowrap">${jenisKegiatan}</td>
                    <td class="text-nowrap">${skala}</td>
                    <td class="text-nowrap">${skema}</td>
                    <td class="text-nowrap">
                        <span class="badge rounded-pill text-bg-light border text-dark">${status}</span>
                    </td>
                </tr>
            `;
        }).join('');
    };

    const loadProposals = async (page = 1) => {
        hideAlert();
        const perPage = perPageSelect.value;
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center text-muted py-4">
                    Memuat data proposal...
                </td>
            </tr>
        `;

        try {
            const url = new URL(endpointUrl, window.location.origin);
            url.searchParams.set('page', page);
            url.searchParams.set('per_page', perPage);

            const response = await fetch(url.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (response.status === 403) {
                showAlert('Anda tidak memiliki izin untuk melihat daftar proposal ini.', 'warning');
                renderRows([]);
                infoEl.textContent = 'Menampilkan 0 data';
                prevBtn.disabled = true;
                nextBtn.disabled = true;
                return;
            }

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const payload = await response.json();
            const rows = Array.isArray(payload?.data) ? payload.data : [];

            currentPage = payload?.current_page ?? 1;
            lastPage = payload?.last_page ?? 1;
            const total = payload?.total ?? rows.length;

            renderRows(rows);
            infoEl.textContent = `Halaman ${currentPage} dari ${lastPage} (Total: ${total} proposal)`;
            prevBtn.disabled = currentPage <= 1;
            nextBtn.disabled = currentPage >= lastPage;
        } catch (error) {
            console.error('Gagal memuat daftar seluruh proposal:', error);
            showAlert('Gagal memuat data proposal. Silakan coba lagi.', 'danger');
            renderRows([]);
            infoEl.textContent = 'Menampilkan 0 data';
            prevBtn.disabled = true;
            nextBtn.disabled = true;
        }
    };

    prevBtn.addEventListener('click', () => {
        if (currentPage > 1) loadProposals(currentPage - 1);
    });

    nextBtn.addEventListener('click', () => {
        if (currentPage < lastPage) loadProposals(currentPage + 1);
    });

    perPageSelect.addEventListener('change', () => {
        loadProposals(1);
    });

    loadProposals(1);
});
</script>
@endpush
@endif

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const moduleTabs = document.querySelectorAll('#dashboardModuleTabs [data-bs-toggle="tab"]');

            moduleTabs.forEach(function(tab) {
                tab.addEventListener('shown.bs.tab', function(event) {
                    window.history.replaceState({}, '', event.target.href);
                });
            });
        });
    </script>
@endpush

@extends('layouts.lms')

@php
    $activeUser = $user ?? auth()->user();
    $activeRole = $activeUser->role ?? '';
    $roleTitleMap = [
        'manager_marketing' => 'Dashboard Manager Marketing',
        'marketing_so' => 'Dashboard Marketing SO',
        'marketing_sc' => 'Dashboard Marketing SC',
        'marketing_sosmed' => 'Dashboard Marketing Sosmed',
    ];
    $pageTitle = $roleTitleMap[$activeRole] ?? ('Dashboard ' . ucwords(str_replace('_', ' ', $activeRole ?: 'Marketing')));

    $cppItems = collect($cppItemsList ?? []);
    if ($cppItems->isEmpty()) {
        foreach (collect($cppBooksList ?? []) as $b) {
            $cppItems->push((object) [
                'item_type' => 'Buku',
                'title' => $b->title ?? ($b->name ?? ($b->book_title ?? '-')),
                'meta' => trim(($b->language_program ?? ($b->program ?? ($b->language ?? '-'))) . (!empty($b->level) ? ' - ' . $b->level : '')),
            ]);
        }
        foreach (collect($lessonPlansList ?? []) as $lp) {
            $cppItems->push((object) [
                'item_type' => 'Lesson Plan',
                'title' => $lp->title ?? ($lp->name ?? ($lp->topic ?? '-')),
                'meta' => trim(($lp->program ?? ($lp->language_program ?? ($lp->level ?? ($lp->description ?? '-'))))),
            ]);
        }
    }
@endphp

@section('title', $pageTitle)

@section('content')
<style>
    .mkt-dash-wrap {
        background-color: #F8FAFC;
        min-height: calc(100vh - 64px);
    }
    .mkt-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 1rem;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .mkt-stat-box {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 1rem;
        padding: 16px 18px;
        height: 100%;
    }
    .mkt-stat-icon {
        width: 36px;
        height: 36px;
        border-radius: 0.7rem;
        background: #EFF6FF;
        color: #2563EB;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .mkt-half-scroll {
        max-height: 240px;
        overflow-y: auto;
    }
    .mkt-half-table th,
    .mkt-half-table td {
        padding: 6px 8px;
        font-size: 0.8rem;
    }
</style>

<div class="mkt-dash-wrap py-4 px-3 px-md-4">
    <div class="container-fluid px-0">
        <div class="d-flex flex-wrap justify-content-between align-items-start mb-4 gap-3">
            <div>
                <h4 class="fw-bold text-dark mb-1">{{ $pageTitle }}</h4>
                <div class="text-secondary small">
                    Selamat datang, <span class="fw-semibold text-dark">{{ $activeUser->name ?? 'User' }}</span>
                </div>
            </div>

            @if ($activeRole === 'manager_marketing')
                <a href="{{ route('marketing.peserta-baru.create') }}" class="btn btn-primary btn-sm px-3 py-2 rounded-3">
                    <i class="bi bi-person-plus me-1"></i> Daftar Peserta Baru
                </a>
            @endif
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-md-6 col-xl">
                <div class="mkt-stat-box">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Leads Baru Semua Platform</span>
                        <span class="mkt-stat-icon"><i class="bi bi-people"></i></span>
                    </div>
                    <div class="fs-4 fw-bold text-dark">{{ $totalLeads }}</div>
                </div>
            </div>

            <div class="col-md-6 col-xl">
                <div class="mkt-stat-box">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Closing &amp; Closing Rate</span>
                        <span class="mkt-stat-icon"><i class="bi bi-graph-up-arrow"></i></span>
                    </div>
                    <div class="fs-4 fw-bold text-dark">
                        {{ $totalClosing }}
                        <span class="fs-6 fw-semibold text-success ms-1">({{ $closingRate }}%)</span>
                    </div>
                </div>
            </div>

            <div class="col-md-6 col-xl">
                <div class="mkt-stat-box">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Survey After Sales</span>
                        <span class="mkt-stat-icon"><i class="bi bi-star"></i></span>
                    </div>
                    <div class="fs-4 fw-bold text-dark">{{ $totalAfterSales }}</div>
                </div>
            </div>

            <div class="col-md-6 col-xl">
                <div class="mkt-stat-box">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Database Pendatang</span>
                        <span class="mkt-stat-icon"><i class="bi bi-person-check"></i></span>
                    </div>
                    <div class="fs-4 fw-bold text-dark">{{ $totalVisitors }}</div>
                </div>
            </div>

            <div class="col-md-6 col-xl">
                <div class="mkt-stat-box">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-medium">Corporate &amp; Trial Class</span>
                        <span class="mkt-stat-icon"><i class="bi bi-building"></i></span>
                    </div>
                    <div class="fs-4 fw-bold text-dark">{{ $totalCorpTrial }}</div>
                </div>
            </div>
        </div>

        {{-- 2 Tabel Berdampingan (Setengah-Setengah): Kiri Peserta Baru, Kanan CPP (Buku & Lesson Plan) --}}
        <div class="row g-3">
            {{-- Kiri: Data Peserta Baru Masuk --}}
            <div class="col-lg-6">
                <div class="mkt-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                        <div>
                            <h6 class="fw-bold mb-0">Data Peserta Baru Masuk</h6>
                            <div class="text-muted small">Peserta baru dari form pendaftaran.</div>
                        </div>
                        <span class="badge bg-light text-dark border px-2 py-1 rounded-pill">
                            {{ $totalPesertaBaru }}
                        </span>
                    </div>

                    <div class="table-responsive mkt-half-scroll">
                        <table class="table table-sm table-bordered align-middle mb-0 mkt-half-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama</th>
                                    <th>Tanggal</th>
                                    <th>Program</th>
                                    <th>Cabang</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pesertaBaruList as $p)
                                    <tr>
                                        <td class="fw-semibold">{{ $p->full_name }}</td>
                                        <td>{{ optional($p->registration_date ?? $p->event_date ?? $p->created_at)->format('d M Y') }}</td>
                                        <td>{{ $p->program_1 ?: ($p->language_program ?: '-') }}</td>
                                        <td>{{ $p->registered_branch_1 ?: ($p->branch ?: '-') }}</td>
                                        <td class="text-center text-nowrap">
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#detailPesertaModal{{ $p->id }}">
                                                Detail
                                            </button>
                                            @if ($activeRole === 'manager_marketing')
                                                <a href="{{ route('marketing.peserta-baru.edit', $p->id) }}" class="btn btn-outline-primary btn-sm py-0 px-2">
                                                    Edit
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-3">
                                            Belum ada data peserta baru.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Kanan: 1 Tabel Gabungan CPP (Buku & Lesson Plan) --}}
            <div class="col-lg-6">
                <div class="mkt-card p-3 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                        <div>
                            <h6 class="fw-bold mb-0">CPP � Buku &amp; Lesson Plan</h6>
                            <div class="text-muted small">Data buku dan lesson plan dari dashboard CPP.</div>
                        </div>
                        <span class="badge bg-light text-dark border px-2 py-1 rounded-pill">
                            {{ $cppItems->count() }}
                        </span>
                    </div>

                    <div class="table-responsive mkt-half-scroll">
                        <table class="table table-sm table-bordered align-middle mb-0 mkt-half-table">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 110px;">Jenis</th>
                                    <th>Judul</th>
                                    <th>Program / Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($cppItems as $item)
                                    <tr>
                                        <td>
                                            <span class="badge bg-light text-dark border">{{ $item->item_type }}</span>
                                        </td>
                                        <td class="fw-semibold">{{ $item->title ?: '-' }}</td>
                                        <td>{{ $item->meta ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">
                                            Data Buku &amp; Lesson Plan CPP belum tersedia.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Detail Hasil Isian Form Peserta Baru --}}
@foreach ($pesertaBaruList as $p)
    <div class="modal fade" id="detailPesertaModal{{ $p->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-bottom px-4 py-3">
                    <div>
                        <h6 class="modal-title fw-bold mb-0">Detail Peserta: {{ $p->full_name }}</h6>
                        <div class="text-muted small">Hasil lengkap isian form Student Academic System</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-3 small">
                    <div class="row g-2">
                        <div class="col-md-6"><strong>First Name:</strong> {{ $p->first_name ?: '-' }}</div>
                        <div class="col-md-6"><strong>Last Name:</strong> {{ $p->last_name ?: '-' }}</div>
                        <div class="col-md-4"><strong>Gender:</strong> {{ $p->gender ?: '-' }}</div>
                        <div class="col-md-4"><strong>Age:</strong> {{ $p->age ?: '-' }}</div>
                        <div class="col-md-4"><strong>Religion:</strong> {{ $p->religion ?: '-' }}</div>
                        <div class="col-md-4"><strong>Mobile:</strong> {{ $p->phone ?: '-' }}</div>
                        <div class="col-md-4"><strong>WhatsApp:</strong> {{ $p->whatsapp_number ?: '-' }}</div>
                        <div class="col-md-4"><strong>Email:</strong> {{ $p->email ?: '-' }}</div>
                        <div class="col-md-4"><strong>Place of Birth:</strong> {{ $p->place_of_birth ?: '-' }}</div>
                        <div class="col-md-4"><strong>Date of Birth:</strong> {{ optional($p->birth_date)->format('d M Y') ?: '-' }}</div>
                        <div class="col-md-4"><strong>National ID:</strong> {{ $p->national_id ?: '-' }}</div>
                        <div class="col-12"><strong>Address:</strong> {{ $p->address ?: '-' }}</div>
                        <div class="col-md-6"><strong>City:</strong> {{ $p->city ?: '-' }}</div>
                        <div class="col-md-6"><strong>Post Code:</strong> {{ $p->post_code ?: '-' }}</div>
                        <div class="col-md-6"><strong>Parent's Name:</strong> {{ $p->parent_name ?: '-' }}</div>
                        <div class="col-md-6"><strong>Parent's Number:</strong> {{ $p->parent_number ?: '-' }}</div>
                        <div class="col-12"><strong>Activate Parent Account:</strong> {{ $p->activate_parent_account ? 'Ya' : 'Tidak' }}</div>
                        <div class="col-12"><hr class="my-2"></div>
                        <div class="col-md-4"><strong>Registration Date:</strong> {{ optional($p->registration_date)->format('d M Y') ?: '-' }}</div>
                        <div class="col-md-4"><strong>Start Date:</strong> {{ optional($p->start_date)->format('d M Y') ?: '-' }}</div>
                        <div class="col-md-4"><strong>Registered Branch 1:</strong> {{ $p->registered_branch_1 ?: ($p->branch ?: '-') }}</div>
                        <div class="col-md-4"><strong>Language 1:</strong> {{ $p->language_1 ?: '-' }}</div>
                        <div class="col-md-4"><strong>Program 1:</strong> {{ $p->program_1 ?: '-' }}</div>
                        <div class="col-md-4"><strong>Level:</strong> {{ $p->level ?: '-' }}</div>
                        <div class="col-md-4"><strong>Speed 1:</strong> {{ $p->speed_1 ?: '-' }}</div>
                        <div class="col-md-4"><strong>Package Type 1:</strong> {{ $p->package_type_1 ?: '-' }}</div>
                        <div class="col-md-4"><strong>Mode / Tier:</strong> {{ $p->learning_mode ?: '-' }} / {{ $p->class_tier ?: '-' }}</div>
                        <div class="col-md-6"><strong>Schedule:</strong> {{ $p->schedule ?: '-' }}</div>
                        <div class="col-md-6"><strong>School / Univ / Company:</strong> {{ $p->institution_name ?: '-' }}</div>
                        <div class="col-md-6"><strong>Any Basics?:</strong> {{ $p->any_basics ?: '-' }}</div>
                        <div class="col-md-6"><strong>Known From:</strong> {{ $p->known_from ?: '-' }}</div>
                        <div class="col-md-6"><strong>Source Information:</strong> {{ $p->source_information ?: '-' }}</div>
                        <div class="col-md-6"><strong>Purpose of Study:</strong> {{ $p->purpose_of_study ?: '-' }}</div>
                        <div class="col-12"><strong>Why Choose Kukche Languages?:</strong> {{ $p->why_choose_kukche ?: '-' }}</div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-2">
                    @if ($activeRole === 'manager_marketing')
                        <a href="{{ route('marketing.peserta-baru.edit', $p->id) }}" class="btn btn-primary btn-sm">Edit Data</a>
                    @endif
                    <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endforeach
{{-- Komponen aksi Send Profil (AA / WRM / CPP) untuk tabel/form Peserta Baru di Dashboard --}}
@if (!empty($newStudents) && count($newStudents) > 0)
    <div class="card border-0 shadow-sm rounded-4 mt-3" id="peserta-baru-send">
        <div class="card-body p-3">
            <h6 class="fw-bold mb-2">Peserta Baru — Kirim Profil (AA · WRM · CPP)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Peserta</th>
                            <th>Cabang / Program</th>
                            <th>Send Profil</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($newStudents as $student)
                            <tr>
                                <td class="fw-semibold">{{ $student->full_name }}</td>
                                <td>{{ $student->branch ?: '-' }} · {{ $student->language_program ?: '-' }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        @foreach (['aa', 'wrm', 'cpp'] as $dst)
                                            <form action="{{ route('marketing.database.send', ['leads', $student->id]) }}" method="POST" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="target_role" value="{{ $dst }}">
                                                <button type="submit" class="btn btn-outline-dark btn-sm py-0 px-2 text-uppercase">{{ $dst }}</button>
                                            </form>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
@endsection
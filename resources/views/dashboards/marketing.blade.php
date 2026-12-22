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

    $pesertaList = collect($pesertaBaruList ?? []);
    $leadsCount = (int) ($totalLeads ?? 0);
    $closingCount = (int) ($totalClosing ?? 0);
    $closingPct = $closingRate ?? 0;
    $afterSalesCount = (int) ($totalAfterSales ?? 0);
    $visitorsCount = (int) ($totalVisitors ?? 0);
    $corpTrialCount = (int) ($totalCorpTrial ?? 0);
@endphp

@section('title', $pageTitle)

@section('content')
<link rel="stylesheet" href="{{ asset('css/marketing-theme.css') }}">
<style>
    .mkt-shell {
        background: #F4F7FA;
        min-height: calc(100vh - 64px);
    }
    .mkt-surface {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(14, 52, 90, 0.04);
    }
    .mkt-heading {
        color: #0E345A;
        font-weight: 700;
        letter-spacing: -0.02em;
    }
    .mkt-btn-navy {
        background: #0E345A;
        border: 1px solid #0E345A;
        color: #FFFFFF;
        font-weight: 600;
        border-radius: 10px;
        transition: all 0.15s ease;
    }
    .mkt-btn-navy:hover {
        background: #092540;
        border-color: #092540;
        color: #FFFFFF;
    }
    .mkt-kpi-card {
        padding: 16px 18px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: border-color 0.15s ease, transform 0.15s ease;
    }
    .mkt-kpi-card:hover {
        border-color: #CBD5E1;
        transform: translateY(-1px);
    }
    .mkt-kpi-label {
        font-size: 0.78rem;
        font-weight: 600;
        color: #64748B;
        line-height: 1.3;
    }
    .mkt-kpi-icon {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: rgba(14, 52, 90, 0.07);
        color: #0E345A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        flex-shrink: 0;
    }
    .mkt-kpi-num {
        font-size: 1.65rem;
        font-weight: 700;
        color: #0F172A;
        font-variant-numeric: tabular-nums;
        line-height: 1.15;
        margin-top: 8px;
    }
    .mkt-kpi-hint {
        font-size: 0.72rem;
        color: #94A3B8;
        margin-top: 4px;
    }
    .mkt-filter-bar {
        padding: 12px 16px;
    }
    .mkt-table-wrap {
        max-height: 340px;
        overflow: auto;
    }
    .mkt-table {
        margin-bottom: 0;
        font-size: 0.82rem;
        border-color: #F1F5F9;
    }
    .mkt-table thead th {
        position: sticky;
        top: 0;
        z-index: 1;
        background: #F8FAFC;
        color: #475569;
        font-weight: 600;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        border-top: 0;
        border-bottom: 1px solid #E2E8F0;
        padding: 10px 12px;
        white-space: nowrap;
    }
    .mkt-table tbody td {
        padding: 10px 12px;
        border-color: #F1F5F9;
        vertical-align: middle;
    }
    .mkt-table tbody tr:hover {
        background: #F8FAFC;
    }
    .mkt-badge-ok {
        background: #ECFDF5;
        color: #15803D;
        border: 1px solid #BBF7D0;
        font-weight: 600;
        font-size: 0.69rem;
    }
    .mkt-badge-warn {
        background: #FFFBEB;
        color: #B45309;
        border: 1px solid #FDE68A;
        font-weight: 600;
        font-size: 0.69rem;
    }
    .mkt-badge-navy {
        background: rgba(14, 52, 90, 0.08);
        color: #0E345A;
        border: 1px solid rgba(14, 52, 90, 0.14);
        font-weight: 600;
        font-size: 0.69rem;
    }
    .mkt-empty {
        padding: 36px 16px;
        text-align: center;
        color: #64748B;
    }
    .mkt-empty-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #F1F5F9;
        color: #64748B;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        margin-bottom: 10px;
    }
    a.mkt-kpi-card-link { display: block; text-decoration: none; color: inherit; height: 100%; }
    a.mkt-kpi-card-link:hover .mkt-kpi-card { border-color: #0E345A; box-shadow: 0 4px 14px rgba(14, 52, 90, 0.08); }
</style>

<div class="mkt-shell py-4 px-3 px-md-4">
    <div class="container-fluid px-0" style="max-width: 1440px;">

        {{-- Header --}}
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
            <div>
                <h1 class="h4 mkt-heading mb-1">{{ $pageTitle }}</h1>
                <p class="text-muted small mb-0">
                    Selamat datang, <span class="fw-semibold text-dark">{{ $activeUser->name ?? 'User' }}</span> · Ringkasan performa marketing &amp; peserta baru.
                </p>
            </div>
            @if ($activeRole === 'manager_marketing')
                <a href="{{ route('marketing.peserta-baru.create') }}" class="btn mkt-btn-navy btn-sm px-3 py-2 align-self-start align-self-sm-auto">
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

        {{-- 5 Kartu KPI --}}
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-4 col-xl">
                <a href="{{ route('marketing.database.index', ['category' => 'leads']) }}" class="mkt-kpi-card-link">
                    <div class="mkt-surface mkt-kpi-card">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <span class="mkt-kpi-label">Leads Baru Semua Platform</span>
                            <span class="mkt-kpi-icon"><i class="bi bi-people"></i></span>
                        </div>
                        <div>
                            <div class="mkt-kpi-num">{{ number_format($leadsCount, 0, ',', '.') }}</div>
                            <div class="mkt-kpi-hint">{{ $leadsCount > 0 ? 'Total database aktif' : 'Belum ada input' }}</div>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-6 col-md-4 col-xl">
                <a href="{{ route('marketing.database.index', ['category' => 'closing']) }}" class="mkt-kpi-card-link">
                    <div class="mkt-surface mkt-kpi-card">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <span class="mkt-kpi-label">Closing &amp; Closing Rate</span>
                            <span class="mkt-kpi-icon"><i class="bi bi-graph-up-arrow"></i></span>
                        </div>
                        <div>
                            <div class="mkt-kpi-num d-flex align-items-baseline gap-2">
                                <span>{{ number_format($closingCount, 0, ',', '.') }}</span>
                                <span class="badge mkt-badge-ok rounded-pill">{{ $closingPct }}%</span>
                            </div>
                            <div class="mkt-kpi-hint">{{ $closingCount > 0 ? 'Rasio konversi closing' : 'Belum ada input bulan ini' }}</div>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-6 col-md-4 col-xl">
                <a href="{{ route('marketing.database.index', ['category' => 'after_sales']) }}" class="mkt-kpi-card-link">
                    <div class="mkt-surface mkt-kpi-card">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <span class="mkt-kpi-label">Survey After Sales</span>
                            <span class="mkt-kpi-icon"><i class="bi bi-star"></i></span>
                        </div>
                        <div>
                            <div class="mkt-kpi-num">{{ number_format($afterSalesCount, 0, ',', '.') }}</div>
                            <div class="mkt-kpi-hint">{{ $afterSalesCount > 0 ? 'Total responden masuk' : 'Belum ada input' }}</div>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-6 col-md-6 col-xl">
                <a href="{{ route('marketing.database.index', ['category' => 'visitors']) }}" class="mkt-kpi-card-link">
                    <div class="mkt-surface mkt-kpi-card">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <span class="mkt-kpi-label">Database Pendatang</span>
                            <span class="mkt-kpi-icon"><i class="bi bi-person-check"></i></span>
                        </div>
                        <div>
                            <div class="mkt-kpi-num">{{ number_format($visitorsCount, 0, ',', '.') }}</div>
                            <div class="mkt-kpi-hint">{{ $visitorsCount > 0 ? 'Kunjungan cabang tercatat' : 'Belum ada input' }}</div>
                        </div>
                    </div>
                </a>
            </div>

            <div class="col-12 col-md-6 col-xl">
                <a href="{{ route('marketing.database.index', ['category' => 'corporate_trial']) }}" class="mkt-kpi-card-link">
                    <div class="mkt-surface mkt-kpi-card">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <span class="mkt-kpi-label">Corporate &amp; Trial Class</span>
                            <span class="mkt-kpi-icon"><i class="bi bi-building"></i></span>
                        </div>
                        <div>
                            <div class="mkt-kpi-num">{{ number_format($corpTrialCount, 0, ',', '.') }}</div>
                            <div class="mkt-kpi-hint">{{ $corpTrialCount > 0 ? 'Kelas korporat &amp; trial' : 'Belum ada input' }}</div>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        {{-- Filter Bar Tipis --}}
        <div class="mkt-surface mkt-filter-bar mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="search" id="mktSearchInput" class="form-control border-start-0" placeholder="Cari nama peserta, program, atau cabang...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select id="mktBranchFilter" class="form-select form-select-sm">
                                                <option value="">Semua Cabang</option>
                        <option value="Pajajaran">Pajajaran</option>
                        <option value="Sholeh Iskandar">Sholeh Iskandar</option>
                        <option value="Pondok Indah">Pondok Indah</option>
                        <option value="Fatmawati">Fatmawati</option>
                        <option value="Taman Palem">Taman Palem</option>
                        <option value="Kelapa Gading">Kelapa Gading</option>
                        <option value="Riau">Riau</option>
                        <option value="Paskal">Paskal</option>
                        <option value="Taman Soka">Taman Soka</option>
</select>
                </div>
                <div class="col-md-4 text-md-end small text-muted">
                    Sinkronisasi data: <span class="badge mkt-badge-navy rounded-pill">AA · WRM · CPP</span>
                </div>
            </div>
        </div>

        {{-- 2 Tabel Berdampingan (7 : 5 Proporsional) --}}
        <div class="row g-3 align-items-stretch">
            {{-- Kiri: Data Peserta Baru Masuk (2-Line Cell) --}}
            <div class="col-lg-7">
                <div class="mkt-surface h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom" style="border-color: #F1F5F9 !important;">
                        <div>
                            <h6 class="fw-bold mb-0" style="color: #0E345A;">Data Peserta Baru Masuk</h6>
                            <div class="text-muted small">Peserta baru dari form pendaftaran beserta status kelengkapan.</div>
                        </div>
                        <span class="badge mkt-badge-navy rounded-pill px-2 py-1">{{ $totalPesertaBaru ?? $pesertaList->count() }}</span>
                    </div>

                    <div class="table-responsive mkt-table-wrap flex-grow-1">
                        <table class="table mkt-table align-middle" id="mktPesertaTable">
                            <thead>
                                <tr>
                                    <th>Peserta / Cabang</th>
                                    <th>Program</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pesertaList as $p)
                                    @php
                                        $nama = $p->full_name ?: trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')) ?: '-';
                                        $tgl = optional($p->registration_date ?? $p->event_date ?? $p->created_at)->format('d M Y') ?: '-';
                                        $prog = $p->program_1 ?: ($p->language_program ?: '');
                                        $cab = $p->registered_branch_1 ?: ($p->branch ?: '');
                                        $kurang = [];
                                        if (blank($cab)) $kurang[] = 'Cabang';
                                        if (blank($prog)) $kurang[] = 'Program';
                                        if (blank($p->phone)) $kurang[] = 'HP';
                                        $isLengkap = count($kurang) === 0;
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $nama }}</div>
                                            <div class="text-muted" style="font-size: 0.73rem;">
                                                {{ $tgl }} · {{ $cab ?: 'Cabang belum diisi' }}
                                            </div>
                                        </td>
                                        <td>
                                            @if ($prog)
                                                <span class="badge bg-light text-dark border fw-normal">{{ $prog }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($isLengkap)
                                                <span class="badge mkt-badge-ok rounded-pill px-2 py-1">Lengkap</span>
                                            @else
                                                <span class="badge mkt-badge-warn rounded-pill px-2 py-1" title="Kurang: {{ implode(', ', $kurang) }}">
                                                    Kurang: {{ implode(', ', $kurang) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2" data-bs-toggle="modal" data-bs-target="#detailPesertaModal{{ $p->id }}">
                                                Detail
                                            </button>
                                            @if ($activeRole === 'manager_marketing')
                                                <a href="{{ route('marketing.peserta-baru.edit', $p->id) }}" class="btn mkt-btn-navy btn-sm py-1 px-2 ms-1">
                                                    Edit
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="mkt-empty">
                                            <div class="mkt-empty-icon"><i class="bi bi-person-plus"></i></div>
                                            <div class="fw-semibold text-dark small">Belum ada data peserta baru</div>
                                            <div class="small text-muted">Data yang masuk dari form pendaftaran akan muncul di sini.</div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Kanan: CPP - Buku & Lesson Plan --}}
            <div class="col-lg-5">
                <div class="mkt-surface h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom" style="border-color: #F1F5F9 !important;">
                        <div>
                            <h6 class="fw-bold mb-0" style="color: #0E345A;">CPP - Buku &amp; Lesson Plan</h6>
                            <div class="text-muted small">Ringkasan stok buku &amp; materi dari dashboard CPP.</div>
                        </div>
                        <span class="badge mkt-badge-navy rounded-pill px-2 py-1">{{ $cppItems->count() }}</span>
                    </div>

                    <div class="table-responsive mkt-table-wrap flex-grow-1">
                        <table class="table mkt-table align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 100px;">Jenis</th>
                                    <th>Judul</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($cppItems as $item)
                                    <tr>
                                        <td><span class="badge mkt-badge-navy rounded-pill">{{ $item->item_type }}</span></td>
                                        <td class="fw-semibold text-dark">{{ $item->title ?: '-' }}</td>
                                        <td class="text-muted small">{{ $item->meta ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="mkt-empty">
                                            <div class="mkt-empty-icon"><i class="bi bi-book"></i></div>
                                            <div class="fw-semibold text-dark small">Data Buku &amp; Lesson Plan belum tersedia</div>
                                            <div class="small text-muted">Data akan otomatis tampil setelah stok buku diinput di dashboard CPP.</div>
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

{{-- Modal Detail Lengkap Peserta Baru --}}
@foreach ($pesertaList as $p)
    @php
        $fullName = $p->full_name ?: trim(($p->first_name ?? '') . ' ' . ($p->last_name ?? '')) ?: '-';
        $rolesText = $p->sent_to_role ?: (is_array($p->assigned_roles) ? implode(', ', $p->assigned_roles) : ($p->assigned_roles ?? '-'));
    @endphp
    <div class="modal fade" id="detailPesertaModal{{ $p->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header" style="background: #F8FAFC;">
                    <h6 class="modal-title fw-bold" style="color: #0E345A;">Detail Lengkap: {{ $fullName }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body small">
                    <h6 class="fw-bold border-bottom pb-2 mb-3" style="color: #0E345A;">Bagian 1: Data Personal (Profil Murid)</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4"><span class="text-muted d-block">First Name</span><span class="fw-semibold">{{ $p->first_name ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Last Name</span><span class="fw-semibold">{{ $p->last_name ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Gender / Usia</span><span class="fw-semibold">{{ $p->gender ?? '-' }} / {{ $p->age ? $p->age . ' th' : '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Mobile (HP Utama)</span><span class="fw-semibold">{{ $p->phone ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">WhatsApp Number</span><span class="fw-semibold">{{ $p->whatsapp_number ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Email</span><span class="fw-semibold">{{ $p->email ?? '-' }}</span></div>
                        <div class="col-md-8"><span class="text-muted d-block">Address</span><span class="fw-semibold">{{ $p->address ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">City / Post Code</span><span class="fw-semibold">{{ $p->city ?? '-' }} {{ $p->post_code ?? '' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Place / Date of Birth</span><span class="fw-semibold">{{ $p->place_of_birth ?? '-' }}, {{ optional($p->birth_date)->format('d/m/Y') ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">National ID (NIK)</span><span class="fw-semibold">{{ $p->national_id ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Religion</span><span class="fw-semibold">{{ $p->religion ?? '-' }}</span></div>
                        <div class="col-md-6"><span class="text-muted d-block">School / University / Company</span><span class="fw-semibold">{{ $p->institution_name ?? '-' }}</span></div>
                        <div class="col-md-6"><span class="text-muted d-block">Parent's Name / Number</span><span class="fw-semibold">{{ $p->parent_name ?? '-' }} / {{ $p->parent_number ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Any Basics?</span><span class="fw-semibold">{{ $p->any_basics ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Purpose of Study</span><span class="fw-semibold">{{ $p->purpose_of_study ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Why Choose Kukche</span><span class="fw-semibold">{{ $p->why_choose_kukche ?? '-' }}</span></div>
                    </div>

                    <h6 class="fw-bold border-bottom pb-2 mb-3" style="color: #0E345A;">Bagian 2: Data Kursus, Cabang &amp; Atribusi Marketing</h6>
                    <div class="row g-3">
                        <div class="col-md-6"><span class="text-muted d-block">Where do you know about Kukche Languages</span><span class="fw-semibold">{{ $p->known_from ?? '-' }}</span></div>
                        <div class="col-md-6"><span class="text-muted d-block">Source Information</span><span class="fw-semibold">{{ $p->source_information ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Online / Offline</span><span class="fw-semibold">{{ $p->learning_mode ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Reguler / Premiere</span><span class="fw-semibold">{{ $p->class_tier ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Registration Date</span><span class="fw-semibold">{{ optional($p->registration_date)->format('d/m/Y') ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Languages 1</span><span class="fw-semibold">{{ $p->language_1 ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Program 1</span><span class="fw-semibold">{{ $p->program_1 ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Speed 1</span><span class="fw-semibold">{{ $p->speed_1 ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Package Type 1</span><span class="fw-semibold">{{ $p->package_type_1 ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Registered Branch 1</span><span class="fw-semibold">{{ $p->registered_branch_1 ?? ($p->branch ?? '-') }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Level</span><span class="fw-semibold">{{ $p->level ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Start Date</span><span class="fw-semibold">{{ optional($p->start_date)->format('d/m/Y') ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Schedule</span><span class="fw-semibold">{{ $p->schedule ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Status / Role Tujuan</span><span class="fw-semibold">{{ $p->status ?? '-' }} ({{ $rolesText ?: '-' }})</span></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

<script src="{{ asset('js/marketing-dashboard.js') }}" defer></script>
@endsection
@extends('layouts.lms')

@php
    $editing = !empty($isEdit) && !empty($peserta);
    $showManual = !$editing && !empty($showManualForm);
    $showTable = !$editing && !$showManual;
    $pageHeading = $editing
        ? 'Lengkapi Data Kursus & Marketing'
        : ($showManual
            ? 'Input Manual Peserta Baru (Walk-in)'
            : 'Daftar Peserta Baru (Student Academic System)');
    $actionUrl = $editing
        ? route('marketing.peserta-baru.update', $peserta->id)
        : route('marketing.peserta-baru.store');
@endphp

@section('title', $editing ? 'Lengkapi Data Peserta' : 'Daftar Peserta Baru')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/marketing-theme.css') }}">
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <h4 class="mb-1 fw-bold">{{ $pageHeading }}</h4>
                <p class="text-muted small mb-0">
                    @if ($editing)
                        Data personal sudah diisi oleh peserta. Lengkapi data kursus dan atribusi marketing di bawah ini.
                    @elseif ($showManual)
                        Input manual untuk peserta walk-in. Tanda <span class="text-danger fw-bold">*</span> wajib diisi.
                    @else
                        Pilih peserta yang sudah mengisi profil untuk melengkapi data kursus dan meng-assign ke AA, WRM, dan
                        CPP.
                    @endif
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($editing)
                    @if ((auth()->user()->role ?? '') === 'marketing_sc')
<a href="{{ route('marketing.peserta-baru.create') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-table me-1"></i> Kembali ke Tabel Murid
                    </a>
                @elseif ($showManual)
                    <a href="{{ route('marketing.peserta-baru.create') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-table me-1"></i> Kembali ke Tabel Murid
                    </a>
                @else
                    <a href="{{ route('marketing.peserta-baru.create', ['manual' => 1]) }}" class="btn mkt-btn-navy btn-sm">
                        <i class="bi bi-plus-lg me-1"></i> Input Manual (Walk-in)
                    </a>
@endif
                @endif
                <a href="{{ route('marketing.dashboard', ['tab' => 'peserta_baru']) }}"
                    class="btn btn-outline-secondary btn-sm">
                    Kembali ke Dashboard
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm small">
                <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <div class="fw-semibold mb-1">Periksa kembali inputan yang wajib diisi:</div>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($showTable)
            {{-- TABEL MURID YANG SUDAH MENGISI PROFIL --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold">
                        <i class="bi bi-people me-2 text-primary"></i>
                        Daftar Murid Sudah Isi Profil (Siap Dilengkapi Marketing)
                    </h6>
                    <span class="badge bg-light text-dark border">{{ ($pendingStudents ?? collect())->count() }} data</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Nama Murid</th>
                                <th>Kontak</th>
                                <th>Usia / NIK</th>
                                <th>Program / Cabang</th>
                                <th>Status</th>
                                <th>Assign Role</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse (($pendingStudents ?? collect()) as $row)
                                @php
                                    $rolesText =
                                        $row->sent_to_role ?:
                                        (is_array($row->assigned_roles)
                                            ? implode(', ', $row->assigned_roles)
                                            : $row->assigned_roles ?? '-');
                                @endphp
                                <tr>
                                    <td class="fw-semibold">
                                        {{ $row->full_name ?: trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')) ?: '-' }}
                                        <div class="text-muted fw-normal">{{ $row->email ?? '-' }}</div>
                                    </td>
                                    <td>{{ $row->phone ?? '-' }}</td>
                                    <td>
                                        {{ $row->age ? $row->age . ' th' : '-' }}
                                        <div class="text-muted">{{ $row->national_id ?? '-' }}</div>
                                    </td>
                                    <td>
                                        {{ $row->language_program ?? ($row->language_1 ?? 'Belum diisi') }}
                                        <div class="text-muted">{{ $row->registered_branch_1 ?? ($row->branch ?? '-') }}
                                        </div>
                                    </td>
                                    <td>
                                        @if (($row->status ?? '') === 'siap_assign')
                                            <span class="badge bg-success">Siap Assign</span>
                                        @else
                                            <span
                                                class="badge bg-warning text-dark">{{ $row->status ?? 'menunggu_marketing' }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $rolesText ?: '-' }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('marketing.peserta-baru.edit', $row->id) }}"
                                            class="btn btn-sm mkt-btn-navy">
                                            Lengkapi Data Kursus
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        Belum ada murid yang mengisi profil.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            @if ($editing)
                {{-- RINGKASAN DATA PERSONAL (READ-ONLY DARI PROFIL MURID) --}}
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h6 class="mb-0 fw-bold">
                            <i class="bi bi-person-vcard me-2 text-primary"></i>
                            Data Personal Peserta (Sudah Diisi Peserta)
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3 small">
                            <div class="col-md-4">
                                <label class="text-muted d-block">Nama Lengkap</label>
                                <span
                                    class="fw-semibold">{{ $peserta->full_name ?: trim(($peserta->first_name ?? '') . ' ' . ($peserta->last_name ?? '')) ?: '-' }}</span>
                            </div>
                            <div class="col-md-4">
                                <label class="text-muted d-block">Gender / Usia</label>
                                <span class="fw-semibold">{{ $peserta->gender ?? '-' }} /
                                    {{ $peserta->age ? $peserta->age . ' th' : '-' }}</span>
                            </div>
                            <div class="col-md-4">
                                <label class="text-muted d-block">Email</label>
                                <span class="fw-semibold">{{ $peserta->email ?? '-' }}</span>
                            </div>
                            <div class="col-md-4">
                                <label class="text-muted d-block">Mobile / WhatsApp</label>
                                <span class="fw-semibold">{{ $peserta->phone ?? '-' }}
                                    {{ !empty($peserta->whatsapp_number) && $peserta->whatsapp_number !== $peserta->phone ? ' / ' . $peserta->whatsapp_number : '' }}</span>
                            </div>
                            <div class="col-md-4">
                                <label class="text-muted d-block">Tempat, Tanggal Lahir</label>
                                <span class="fw-semibold">{{ $peserta->place_of_birth ?? '-' }},
                                    {{ optional($peserta->birth_date)->format('d/m/Y') ?? '-' }}</span>
                            </div>
                            <div class="col-md-4">
                                <label class="text-muted d-block">NIK (National ID)</label>
                                <span class="fw-semibold">{{ $peserta->national_id ?? '-' }}</span>
                            </div>
                            <div class="col-md-8">
                                <label class="text-muted d-block">Alamat</label>
                                <span class="fw-semibold">{{ $peserta->address ?? '-' }}, {{ $peserta->city ?? '-' }}
                                    {{ $peserta->post_code ?? '' }}</span>
                            </div>
                            <div class="col-md-4">
                                <label class="text-muted d-block">Sekolah / Kampus / Perusahaan</label>
                                <span class="fw-semibold">{{ $peserta->institution_name ?? '-' }}</span>
                            </div>
                            <div class="col-md-4">
                                <label class="text-muted d-block">Agama</label>
                                <span class="fw-semibold">{{ $peserta->religion ?? '-' }}</span>
                            </div>
                            <div class="col-md-4">
                                <label class="text-muted d-block">Orang Tua (Nama / No.)</label>
                                <span class="fw-semibold">{{ $peserta->parent_name ?? '-' }} /
                                    {{ $peserta->parent_number ?? '-' }}</span>
                            </div>
                            <div class="col-md-4">
                                <label class="text-muted d-block">Any Basics?</label>
                                <span class="fw-semibold">{{ $peserta->any_basics ?? '-' }}</span>
                            </div>
                            <div class="col-md-6">
                                <label class="text-muted d-block">Purpose of Study</label>
                                <span class="fw-semibold">{{ $peserta->purpose_of_study ?? '-' }}</span>
                            </div>
                            <div class="col-md-6">
                                <label class="text-muted d-block">Why Choose Kukche Languages?</label>
                                <span class="fw-semibold">{{ $peserta->why_choose_kukche ?? '-' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0 fw-bold">
                        <i class="bi bi-journal-check me-2 text-primary"></i>
                        Bagian 2: Data Kursus, Cabang & Atribusi Marketing
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form action="{{ $actionUrl }}" method="POST">
                        @csrf
                        @if ($editing)
                            @method('PUT')
                        @else
                            {{-- Jika input manual walk-in (create baru), tetap tampilkan data personal --}}
                            <div class="row g-3 mb-4 pb-3 border-bottom">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">First Name <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="first_name" class="form-control form-control-sm"
                                        value="{{ old('first_name') }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Last Name <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="last_name" class="form-control form-control-sm"
                                        value="{{ old('last_name') }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Gender <span
                                            class="text-danger">*</span></label>
                                    <select name="gender" class="form-select form-select-sm" required>
                                        <option value="">-- Pilih Gender --</option>
                                        <option value="Laki-laki" @selected(old('gender') === 'Laki-laki')>Laki-laki</option>
                                        <option value="Perempuan" @selected(old('gender') === 'Perempuan')>Perempuan</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Mobile (HP Utama) <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="mobile" class="form-control form-control-sm"
                                        value="{{ old('mobile') }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Email <span
                                            class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control form-control-sm"
                                        value="{{ old('email') }}" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Address <span
                                            class="text-danger">*</span></label>
                                    <textarea name="address" rows="2" class="form-control form-control-sm" required>{{ old('address') }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">City <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="city" class="form-control form-control-sm"
                                        value="{{ old('city') }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Post code</label>
                                    <input type="text" name="post_code" class="form-control form-control-sm"
                                        value="{{ old('post_code') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Date of Birth <span
                                            class="text-danger">*</span></label>
                                    <input type="date" name="birth_date" class="form-control form-control-sm"
                                        value="{{ old('birth_date') }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Place of Birth <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="place_of_birth" class="form-control form-control-sm"
                                        value="{{ old('place_of_birth') }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">National identification number <span
                                            class="text-danger">*</span></label>
                                    <input type="text" name="national_id" class="form-control form-control-sm"
                                        value="{{ old('national_id') }}" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Religion</label>
                                    <input type="text" name="religion" class="form-control form-control-sm"
                                        value="{{ old('religion') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">School / University / Company</label>
                                    <input type="text" name="institution_name" class="form-control form-control-sm"
                                        value="{{ old('institution_name') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">WhatsApp number</label>
                                    <input type="text" name="whatsapp_number" class="form-control form-control-sm"
                                        value="{{ old('whatsapp_number') }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Parent's Name</label>
                                    <input type="text" name="parent_name" class="form-control form-control-sm"
                                        value="{{ old('parent_name') }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Parent's Number</label>
                                    <input type="text" name="parent_number" class="form-control form-control-sm"
                                        value="{{ old('parent_number') }}">
                                </div>
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Where do you know about Kukche
                                    Languages</label>
                                <input type="text" name="known_from" class="form-control form-control-sm"
                                    value="{{ old('known_from', $peserta->known_from ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Source Information</label>
                                <input type="text" name="source_information" class="form-control form-control-sm"
                                    value="{{ old('source_information', $peserta->source_information ?? '') }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Online / Offline <span
                                        class="text-danger">*</span></label>
                                <select name="learning_mode" class="form-select form-select-sm" required>
                                    <option value="">-- Pilih --</option>
                                    <option value="Online" @selected(old('learning_mode', $peserta->learning_mode ?? '') === 'Online')>Online</option>
                                    <option value="Offline" @selected(old('learning_mode', $peserta->learning_mode ?? '') === 'Offline')>Offline</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Reguler/Premiere <span
                                        class="text-danger">*</span></label>
                                <select name="class_tier" class="form-select form-select-sm" required>
                                    <option value="">-- Pilih --</option>
                                    <option value="Reguler" @selected(old('class_tier', $peserta->class_tier ?? '') === 'Reguler')>Reguler</option>
                                    <option value="Premiere" @selected(old('class_tier', $peserta->class_tier ?? '') === 'Premiere')>Premiere</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Registration Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="registration_date" class="form-control form-control-sm"
                                    value="{{ old('registration_date', optional($peserta->registration_date ?? null)->format('Y-m-d') ?: now()->toDateString()) }}"
                                    required>
                            </div>
                            <div class="col-md-4">

                                <label class="form-label small fw-semibold">
                                    Study Consultant
                                </label>

                                <select name="study_consultant_id" class="form-select form-select-sm">

                                    <option value="">Pilih Study Consultant</option>

                                    @foreach ($consultants as $consultant)
                                        <option value="{{ $consultant->id }}" @selected(old('study_consultant_id', $peserta->study_consultant_id ?? '') == $consultant->id)>

                                            {{ $consultant->name }}

                                        </option>
                                    @endforeach

                                </select>

                            </div>

                            <div class="col-md-4">

                                <label class="form-label small fw-semibold">
                                    Languages 1 <span class="text-danger">*</span>
                                </label>

                                @php
                                    $selectedLanguage = old('language_1', $peserta->language_1 ?? '');
                                @endphp

                                <select name="language_1" class="form-select form-select-sm" required>

                                    <option value="">Pilih Bahasa</option>

                                    @if ($selectedLanguage && !in_array($selectedLanguage, $languages, true))
                                        <option value="{{ $selectedLanguage }}" selected>
                                            {{ $selectedLanguage }}
                                        </option>
                                    @endif

                                    @foreach ($languages as $code => $language)
                                        <option value="{{ $language }}" @selected($selectedLanguage === $language)>

                                            {{ $language }}

                                        </option>
                                    @endforeach

                                </select>

                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Program 1 <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="program_1" class="form-control form-control-sm"
                                    value="{{ old('program_1', $peserta->program_1 ?? '') }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Speed 1 <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="speed_1" class="form-control form-control-sm"
                                    value="{{ old('speed_1', $peserta->speed_1 ?? '') }}" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Package Type 1 <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="package_type_1" class="form-control form-control-sm"
                                    value="{{ old('package_type_1', $peserta->package_type_1 ?? '') }}" required>
                            </div>
                            <div class="col-md-4">

                                <label class="form-label small fw-semibold">
                                    Registered Branch 1
                                    <span class="text-danger">*</span>
                                </label>

                                @php
                                    $selectedBranch = old('registered_branch_1', $peserta->registered_branch_1 ?? '');
                                @endphp

                                <select name="registered_branch_1" class="form-select form-select-sm" required>

                                    <option value="">Pilih Cabang</option>

                                    @if ($selectedBranch && !$branches->contains($selectedBranch))
                                        <option value="{{ $selectedBranch }}" selected>
                                            {{ $selectedBranch }}
                                        </option>
                                    @endif

                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch }}" @selected($selectedBranch === $branch)>

                                            {{ $branch }}

                                        </option>
                                    @endforeach

                                </select>

                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Level <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="level" class="form-control form-control-sm"
                                    value="{{ old('level', $peserta->level ?? '') }}" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Start Date <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="start_date" class="form-control form-control-sm"
                                    value="{{ old('start_date', optional($peserta->start_date ?? null)->format('Y-m-d')) }}"
                                    required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Schedule <span
                                        class="text-danger">*</span></label>
                                <input type="hidden" name="schedule" id="scheduleHidden" value="{{ old('schedule', $peserta->schedule ?? '') }}">
<div class="border rounded-3 p-2 bg-light-subtle mt-1">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label small mb-1">Hari</label>
            <div class="input-group input-group-sm">
                <select id="schedDaySelect" class="form-select form-select-sm">
                    <option value="">-- Pilih Hari --</option>
                    <option value="monday">Senin (Monday)</option>
                    <option value="tuesday">Selasa (Tuesday)</option>
                    <option value="wednesday">Rabu (Wednesday)</option>
                    <option value="thursday">Kamis (Thursday)</option>
                    <option value="friday">Jumat (Friday)</option>
                    <option value="saturday">Sabtu (Saturday)</option>
                    <option value="sunday">Minggu (Sunday)</option>
                </select>
                <button type="button" class="btn btn-outline-primary" id="schedAddDayBtn">Tambah</button>
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label small mb-1">Jam Mulai</label>
            <input type="time" id="schedStart" class="form-control form-control-sm" step="900">
        </div>
        <div class="col-md-4">
            <label class="form-label small mb-1">Jam Selesai</label>
            <input type="time" id="schedEnd" class="form-control form-control-sm" step="900">
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
        <div id="schedChips" class="d-flex flex-wrap gap-1"></div>
        <button type="button" class="btn btn-link btn-sm text-danger p-0 text-decoration-none" id="schedClearBtn">Reset</button>
    </div>
    <div class="small text-muted mt-1">
        Tersimpan: <strong id="schedulePreview">{{ old('schedule', $peserta->schedule ?? '-') }}</strong>
    </div>
</div>
                            </div>
                            {{-- DURATION --}}
                            <div class="col-md-4">

                                <label class="form-label small fw-semibold">
                                    Duration (Minutes)
                                </label>

                                <input type="number" name="duration_minutes" class="form-control form-control-sm"
                                    min="1" placeholder="Contoh: 60"
                                    value="{{ old('duration_minutes', $peserta->duration_minutes ?? '') }}">

                            </div>

                            {{-- TOTAL LESSONS --}}
                            <div class="col-md-4">

                                <label class="form-label small fw-semibold">
                                    Total of Lessons
                                </label>

                                <input type="number" name="total_lessons" class="form-control form-control-sm"
                                    min="1" placeholder="Contoh: 32"
                                    value="{{ old('total_lessons', $peserta->total_lessons ?? '') }}">

                            </div>

                            {{-- POINT --}}
                            <div class="col-md-4">

                                <label class="form-label small fw-semibold">
                                    Point
                                </label>

                                <input type="number" name="point" class="form-control form-control-sm" min="0"
                                    placeholder="Contoh: 2" value="{{ old('point', $peserta->point ?? '') }}">

                            </div>

                            {{-- TEACHER --}}
                            <div class="col-md-6">

                                <label class="form-label small fw-semibold">
                                    Teacher
                                </label>

                                <select name="teacher_id" class="form-select form-select-sm">

                                    <option value="">Pilih Pengajar</option>

                                    @foreach ($teachers as $teacher)
                                        <option value="{{ $teacher->id }}" @selected(old('teacher_id', $peserta->teacher_id ?? '') == $teacher->id)>

                                            {{ $teacher->name }}

                                        </option>
                                    @endforeach

                                </select>

                            </div>

                            {{-- COURSEBOOK --}}
                            <div class="col-md-6">

                                <label class="form-label small fw-semibold">
                                    Coursebook
                                </label>

                                <select name="coursebook_id" class="form-select form-select-sm">

                                    <option value="">Pilih Buku</option>

                                    @foreach ($coursebooks as $book)
                                        <option value="{{ $book->id }}" @selected(old('coursebook_id', $peserta->coursebook_id ?? '') == $book->id)>

                                            {{ $book->book_name }}

                                        </option>
                                    @endforeach

                                </select>

                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end gap-2">
                            <a href="{{ route('marketing.peserta-baru.create') }}"
                                class="btn btn-light border btn-sm">Batal</a>
                            <button type="submit" class="btn mkt-btn-navy btn-sm px-4">
                                {{ $editing ? 'Simpan Data Kursus & Siapkan Assign' : 'Simpan Peserta Baru' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>

@push('scripts')
<script>
(function () {
    function initSchedulePicker() {
        const hidden = document.getElementById('scheduleHidden');
        const selectEl = document.getElementById('schedDaySelect');
        const addBtn = document.getElementById('schedAddDayBtn');
        const clearBtn = document.getElementById('schedClearBtn');
        const chipsEl = document.getElementById('schedChips');
        const startEl = document.getElementById('schedStart');
        const endEl = document.getElementById('schedEnd');
        const preview = document.getElementById('schedulePreview');
        if (!hidden || !selectEl || !chipsEl || !startEl || !endEl) return;
        if (hidden.dataset.schedBound === '1') return;
        hidden.dataset.schedBound = '1';

        const validDays = ['monday','tuesday','wednesday','thursday','friday','saturday','sunday'];
        let selectedDays = [];

        function renderChips() {
            chipsEl.innerHTML = '';
            selectedDays.forEach(function (day) {
                const badge = document.createElement('span');
                badge.className = 'badge text-bg-primary d-inline-flex align-items-center gap-1';
                badge.textContent = day;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn-close btn-close-white';
                btn.style.fontSize = '0.6rem';
                btn.setAttribute('aria-label', 'Hapus ' + day);
                btn.addEventListener('click', function () {
                    selectedDays = selectedDays.filter(function (d) { return d !== day; });
                    sync();
                });
                badge.appendChild(btn);
                chipsEl.appendChild(badge);
            });
        }

        function sync() {
            renderChips();
            const parts = [];
            if (selectedDays.length) parts.push(selectedDays.join('&'));
            if (startEl.value && endEl.value) parts.push(startEl.value + '-' + endEl.value);
            else if (startEl.value) parts.push(startEl.value);
            const out = parts.join(' ').slice(0, 150);
            hidden.value = out;
            if (preview) preview.textContent = out || '-';
        }

        const initial = (hidden.value || '').trim();
        if (initial) {
            const lower = initial.toLowerCase();
            selectedDays = validDays.filter(function (d) { return lower.indexOf(d) !== -1; });
            const tm = initial.match(/(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})/);
            if (tm) {
                if (!startEl.value) startEl.value = tm[1];
                if (!endEl.value) endEl.value = tm[2];
            }
            renderChips();
            if (preview) preview.textContent = initial;
        }

        if (addBtn) {
            addBtn.addEventListener('click', function (e) {
                e.preventDefault();
                const val = (selectEl.value || '').toLowerCase();
                if (val && selectedDays.indexOf(val) === -1) {
                    selectedDays.push(val);
                    sync();
                }
                selectEl.value = '';
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function (e) {
                e.preventDefault();
                selectedDays = [];
                startEl.value = '';
                endEl.value = '';
                sync();
            });
        }

        startEl.addEventListener('change', sync);
        endEl.addEventListener('change', sync);

        const form = hidden.closest('form');
        if (form) {
            form.addEventListener('submit', function () {
                sync();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSchedulePicker);
    } else {
        initSchedulePicker();
    }
})();
</script>
@endpush
@endsection

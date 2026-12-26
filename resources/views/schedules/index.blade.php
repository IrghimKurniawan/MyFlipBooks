@extends('layouts.lms')
@section('title', 'Manajemen & Import Jadwal Mengajar')

@push('styles')
    <style>
        .schedule-modal .modal-dialog {
            height: calc(100vh - 3rem);
        }

        .schedule-modal .modal-content {
            border-radius: 18px;
            border: 1px solid #e5e7eb;
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .schedule-modal .modal-body {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            flex: 1 1 auto;
            min-height: 0;
        }

        .schedule-table-scroll {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: auto;
        }

        .upload-dropzone-box {
            background: #ffffff;
            border: 1.5px dashed #cbd5e1;
            border-radius: 10px;
            padding: 10px 14px;
            transition: border-color .15s ease, background-color .15s ease;
        }

        .upload-dropzone-box:hover {
            border-color: #2563eb;
            background: #f8fafc;
        }

        .schedule-clean-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            font-size: 0.78rem;
            font-weight: 600;
            color: #475569;
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            box-shadow: inset 0 -1px 0 #e2e8f0;
            padding: 10px 12px;
            white-space: nowrap;
        }

        .schedule-clean-table tbody td {
            padding: 11px 12px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            background: #ffffff;
        }

        .schedule-clean-table tbody tr:hover td {
            background-color: #f8fafc;
        }

        .btn-icon-clean {
            background: transparent;
            border: none;
            padding: 4px 6px;
            border-radius: 6px;
            transition: background-color .15s ease;
        }

        .btn-icon-clean:hover {
            background-color: #f1f5f9;
        }
    </style>
@endpush

@section('content')
    @php
        $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $monthNamesId = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        $allSchedulesCol = collect($allSchedules ?? $schedules);
        $schedulesByTeacherAll = $allSchedulesCol->groupBy(fn($item) => (int) ($item->teacher_id ?? 0));

        $selectedMonthLabel = \Illuminate\Support\Carbon::createFromFormat('Y-m', $selectedMonth)
            ->locale('id')
            ->isoFormat('MMMM YYYY');
        [$defaultYearFilter, $defaultMonthFilter] = explode('-', $selectedMonth);
        $currentYearWib = (int) now()->timezone('Asia/Jakarta')->year;

        // Kumpulkan daftar tahun unik untuk dropdown Tahun pada filter utama List Pengajar
        $mainFilterYears = collect($availableMonths ?? [])
            ->map(fn($m) => substr((string) $m, 0, 4))
            ->merge(range($currentYearWib - 1, $currentYearWib + 4))
            ->push($defaultYearFilter)
            ->filter(fn($y) => preg_match('/^\d{4}$/', (string) $y))
            ->map(fn($y) => (int) $y)
            ->unique()
            ->sort()
            ->values();

        $canManageHolidays = in_array(strtolower((string) auth()->user()->role), ['wrm', 'admin'], true);

        // Kumpulkan daftar tahun dari data hari libur untuk Filter Tahun
        $holidayCol = collect($holidays ?? []);
        $holidayYears = $holidayCol
            ->map(fn($h) => \Illuminate\Support\Carbon::parse($h->holiday_date)->format('Y'))
            ->unique()
            ->sort()
            ->values();
        $defaultHolidayYear = $holidayYears->contains(now()->timezone('Asia/Jakarta')->format('Y'))
            ? now()->timezone('Asia/Jakarta')->format('Y')
            : $holidayYears->first() ?? now()->timezone('Asia/Jakarta')->format('Y');
    @endphp

    <div class="py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h4 class="fw-bold text-dark mb-1">Manajemen Jadwal Mengajar</h4>
                <p class="text-muted small mb-0">Filter berdasarkan bulan, tahun & bahasa, lalu klik <strong>Kelola
                        Jadwal</strong> pada masing-masing pengajar.</p>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">

                @if (\Illuminate\Support\Facades\Route::has('schedules.template'))
                    <a href="{{ route('schedules.template', ['month' => $selectedMonth], false) }}"
                        class="btn btn-sm btn-outline-success rounded-3 px-3">

                        <i class="bi bi-download me-1"></i>
                        Download Format

                    </a>
                @endif

                @if (\Illuminate\Support\Facades\Route::has('schedules.clear'))
                    <form action="{{ route('schedules.clear', [], false) }}" method="POST"
                        onsubmit="return confirm('Yakin ingin mengosongkan SEMUA jadwal mengajar di semua bulan?')">

                        @csrf
                        @method('DELETE')

                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-3">

                            <i class="bi bi-trash me-1"></i>
                            Kosongkan Semua

                        </button>

                    </form>
                @endif

            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success rounded-3 small mb-3">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger rounded-3 small mb-3">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger rounded-3 small mb-3">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        {{-- LIST PENGAJAR + SEARCH + FILTER BULAN, TAHUN & BAHASA --}}
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-3 mb-3">
                    <div>
                        <h5 class="fw-bold fs-6 text-dark mb-1">
                            List Pengajar
                            <span class="badge rounded-pill ms-1 fw-semibold"
                                style="background-color: #EEF0FA; color: #120D54;">{{ $selectedMonthLabel }}</span>
                        </h5>
                        <p class="text-muted small mb-0">Upload jadwal bulan depan (misal Januari saat masih Desember) atau
                            cek riwayat bulan sebelumnya langsung dari filter bulan & tahun.</p>
                    </div>

                    <form method="GET" action="{{ route('schedules.index', [], false) }}" id="mainScheduleFilterForm"
                        class="d-flex flex-wrap align-items-center justify-content-xl-end gap-2 flex-shrink-0">
                        <input type="hidden" name="month" id="mainFilterMonthHidden" value="{{ $selectedMonth }}">

                        <div class="input-group input-group-sm" style="width: 205px;">
                            <span class="input-group-text bg-white border-end-0 text-muted rounded-start-3">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" id="teacherSearchInput" class="form-control border-start-0 rounded-end-3"
                                placeholder="Cari nama / email...">
                        </div>

                        <select id="mainFilterMonthPart" class="form-select form-select-sm rounded-3" style="width: 130px;"
                            aria-label="Filter Bulan">
                            @foreach ($monthNamesId as $mNum => $mLabel)
                                <option value="{{ $mNum }}" {{ $defaultMonthFilter === $mNum ? 'selected' : '' }}>
                                    {{ $mLabel }}
                                </option>
                            @endforeach
                        </select>

                        <select id="mainFilterYearPart" class="form-select form-select-sm rounded-3" style="width: 92px;"
                            aria-label="Filter Tahun">
                            @foreach ($mainFilterYears as $yrOpt)
                                <option value="{{ $yrOpt }}"
                                    {{ (int) $defaultYearFilter === (int) $yrOpt ? 'selected' : '' }}>
                                    {{ $yrOpt }}
                                </option>
                            @endforeach
                        </select>

                        <select name="language" class="form-select form-select-sm rounded-3" onchange="this.form.submit()"
                            style="width: 150px;" aria-label="Filter Bahasa">
                            <option value="">Semua Bahasa</option>
                            @foreach ($availableLanguages as $langCode)
                                <option value="{{ $langCode }}"
                                    {{ $selectedLanguage === $langCode ? 'selected' : '' }}>
                                    {{ $languages[$langCode] ?? strtoupper($langCode) }}
                                </option>
                            @endforeach
                        </select>

                        @if ($selectedLanguage !== '' || $selectedMonth !== now()->timezone('Asia/Jakarta')->format('Y-m'))
                            <a href="{{ route('schedules.index', [], false) }}"
                                class="btn btn-sm btn-outline-secondary rounded-3 text-nowrap">
                                Reset
                            </a>
                        @endif
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small" id="teacherListTable">
                        <thead class="table-light">
                            <tr>
                                <th>Nama Pengajar</th>
                                <th>Email</th>
                                <th>Bahasa</th>
                                <th class="text-center">Jumlah Jadwal</th>
                                <th class="text-center">Total Sesi (1 Jam = 1 Sesi)</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($teachers as $t)
                                @php
                                    $st = $teacherStats[$t->id] ?? ['count' => 0, 'minutes' => 0];
                                    $sesiLabel =
                                        rtrim(
                                            rtrim(number_format(round($st['minutes'] / 60, 2), 2, '.', ''), '0'),
                                            '.',
                                        ) ?:
                                        '0';
                                    $tLang = $t->language ?? null;
                                @endphp
                                <tr class="teacher-row" data-search="{{ strtolower($t->name . ' ' . $t->email) }}">
                                    <td class="fw-semibold text-dark">
                                        <i class="bi bi-person-circle me-2 text-secondary"></i>{{ $t->name }}
                                    </td>
                                    <td class="text-muted">{{ $t->email }}</td>
                                    <td>
                                        @if ($tLang)
                                            <span class="badge rounded-pill fw-semibold"
                                                style="background-color: #EEF0FA; color: #120D54;">
                                                {{ $languages[$tLang] ?? strtoupper($tLang) }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center fw-semibold">{{ $st['count'] }}</td>
                                    <td class="text-center fw-semibold">{{ $sesiLabel }} Sesi</td>
                                    <td class="text-end text-nowrap">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold"
                                            data-bs-toggle="modal"
                                            data-bs-target="#teacherScheduleModal-{{ $t->id }}">
                                            <i class="bi bi-calendar2-week me-1"></i> Kelola Jadwal
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Tidak ada pengajar untuk filter yang dipilih.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- CARD KALENDER AKADEMIK / HARI LIBUR NASIONAL (PESERTA) --}}
        <div class="card border-0 shadow-sm rounded-4 mt-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold fs-6 text-dark mb-1">
                            <i class="bi bi-calendar-x text-danger me-1"></i> Kalender Akademik & Hari Libur Nasional
                            (Peserta)
                        </h5>
                        <p class="text-muted small mb-0">
                            @if ($canManageHolidays)
                                Upload kalender akademik (PDF/Excel) atau tambah manual khusus <strong>peserta</strong>.
                                Jadwal kelas yang berada di tanggal libur nasional otomatis dihapus / dikosongkan.
                            @else
                                Daftar hari libur nasional peserta yang aktif. Upload dan perubahan kalender akademik hanya
                                dapat dilakukan oleh <strong>WRM</strong>.
                            @endif
                        </p>
                    </div>

                    {{-- Tombol Tambah Libur + Filter Tahun --}}
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if ($canManageHolidays)
                            <button type="button"
                                class="btn btn-sm btn-primary rounded-3 fw-semibold text-white text-nowrap"
                                data-bs-toggle="modal" data-bs-target="#addHolidayModal">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Libur
                            </button>
                        @endif
                        <label for="holidayYearFilter" class="small fw-semibold text-muted mb-0 text-nowrap">Filter
                            Tahun:</label>
                        <select id="holidayYearFilter" class="form-select form-select-sm rounded-3" style="width: 135px;">
                            <option value="all">Semua Tahun</option>
                            @foreach ($holidayYears as $yr)
                                <option value="{{ $yr }}"
                                    {{ (string) $yr === (string) $defaultHolidayYear ? 'selected' : '' }}>
                                    {{ $yr }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if ($canManageHolidays)
                    <form action="{{ route('schedules.holidays.import', [], false) }}" method="POST"
                        enctype="multipart/form-data" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-12 col-md-8">
                            <label class="form-label small fw-semibold text-muted mb-1">File Kalender Akademik (.pdf,
                                .xlsx, .xls, .csv)</label>
                            <input type="file" name="holiday_file" accept=".pdf,.xlsx,.xls,.csv"
                                class="form-control form-control-sm rounded-3" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <button type="submit" class="btn btn-sm btn-danger w-100 rounded-3 fw-semibold text-white">
                                <i class="bi bi-upload me-1"></i> Upload & Terapkan Libur
                            </button>
                        </div>
                    </form>
                @endif

                <div class="table-responsive rounded-3 border" style="max-height: 280px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0 small" id="holidayTable"
                        style="table-layout: fixed; width: 100%;">
                        <thead class="table-light" style="position: sticky; top: 0; z-index: 2;">
                            <tr>
                                <th style="width: 140px;">Tanggal</th>
                                <th style="width: 110px;">Hari</th>
                                <th>Keterangan Hari Libur</th>
                                @if ($canManageHolidays)
                                    <th class="text-end" style="width: 110px;">Aksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($holidayCol as $h)
                                @php
                                    $hCarbon = \Illuminate\Support\Carbon::parse($h->holiday_date)->locale('id');
                                    $hYear = $hCarbon->format('Y');
                                @endphp
                                <tr class="holiday-row" data-year="{{ $hYear }}">
                                    <td class="fw-semibold text-danger text-nowrap">
                                        {{ $hCarbon->isoFormat('DD MMM YYYY') }}</td>
                                    <td class="text-muted text-nowrap">{{ $hCarbon->isoFormat('dddd') }}</td>
                                    <td>{{ $h->title }}</td>
                                    @if ($canManageHolidays)
                                        <td class="text-end text-nowrap">
                                            <button type="button"
                                                class="btn btn-sm btn-outline-primary rounded-3 py-0 px-2 me-1 btn-edit-holiday"
                                                title="Edit Tanggal Libur" data-bs-toggle="modal"
                                                data-bs-target="#editHolidayModal"
                                                data-action="{{ route('schedules.holidays.update', $h->id, false) }}"
                                                data-date="{{ $hCarbon->format('Y-m-d') }}"
                                                data-title="{{ $h->title }}">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <form action="{{ route('schedules.holidays.destroy', $h->id, false) }}"
                                                method="POST" class="d-inline"
                                                onsubmit="return confirm('Hapus tanggal libur ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="btn btn-sm btn-outline-danger rounded-3 py-0 px-2"
                                                    title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canManageHolidays ? 4 : 3 }}" class="text-center text-muted py-3">
                                        Belum ada hari libur nasional yang diupload.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL POP-UP TAMBAH HARI LIBUR MANUAL --}}
    @if ($canManageHolidays)
        <div class="modal fade" id="addHolidayModal" tabindex="-1" aria-labelledby="addHolidayModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <form method="POST" action="{{ route('schedules.holidays.store', [], false) }}">
                        @csrf
                        <div class="modal-header border-bottom-0 pb-1">
                            <h5 class="modal-title fw-bold fs-6 text-dark" id="addHolidayModalLabel">
                                <i class="bi bi-calendar-plus text-primary me-1"></i> Tambah Hari Libur Manual
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body d-flex flex-column gap-3">
                            <div>
                                <label for="addHolidayDate" class="form-label small fw-semibold">Tanggal Libur <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="holiday_date" id="addHolidayDate"
                                    class="form-control rounded-3" required>
                            </div>
                            <div>
                                <label for="addHolidayTitle" class="form-label small fw-semibold">Keterangan Hari Libur
                                    <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="addHolidayTitle" class="form-control rounded-3"
                                    required placeholder="Contoh: Cuti Bersama / Libur Khusus">
                            </div>
                            <div class="small text-muted">
                                <i class="bi bi-info-circle me-1"></i> Jadwal kelas yang bertepatan dengan tanggal tersebut
                                akan otomatis dihapus/dikosongkan.
                            </div>
                        </div>
                        <div class="modal-footer border-top-0 pt-0">
                            <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                                data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary rounded-3 btn-sm px-3 fw-semibold text-white">
                                <i class="bi bi-plus-circle me-1"></i> Simpan Libur
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- MODAL POP-UP EDIT TANGGAL HARI LIBUR --}}
        <div class="modal fade" id="editHolidayModal" tabindex="-1" aria-labelledby="editHolidayModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <form id="editHolidayForm" method="POST" action="#">
                        @csrf
                        @method('PUT')
                        <div class="modal-header border-bottom-0 pb-1">
                            <h5 class="modal-title fw-bold fs-6 text-dark" id="editHolidayModalLabel">
                                <i class="bi bi-calendar-event text-primary me-1"></i> Edit Tanggal Hari Libur
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body d-flex flex-column gap-3">
                            <div>
                                <label for="editHolidayDate" class="form-label small fw-semibold">Tanggal Baru <span
                                        class="text-danger">*</span></label>
                                <input type="date" name="holiday_date" id="editHolidayDate"
                                    class="form-control rounded-3" required>
                            </div>
                            <div>
                                <label for="editHolidayTitle" class="form-label small fw-semibold">Keterangan Hari Libur
                                    <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="editHolidayTitle"
                                    class="form-control rounded-3" required placeholder="Contoh: Libur Raya Natal">
                            </div>
                            <div class="small text-muted">
                                <i class="bi bi-info-circle me-1"></i> Jadwal kelas yang bertepatan dengan tanggal baru
                                akan otomatis dihapus/dikosongkan.
                            </div>
                        </div>
                        <div class="modal-footer border-top-0 pt-0">
                            <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                                data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary rounded-3 btn-sm px-3 fw-semibold text-white">
                                <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL KELOLA JADWAL PER PENGAJAR --}}
    @foreach ($teachers as $t)
        @php
            $tSchedulesAll = $schedulesByTeacherAll->get((int) $t->id, collect());
            $tTotalCount = $tSchedulesAll->count();

            $availableYears = $tSchedulesAll
                ->pluck('schedule_date')
                ->filter()
                ->map(fn($d) => substr((string) $d, 0, 4))
                ->push($defaultYearFilter)
                ->push((string) now()->timezone('Asia/Jakarta')->year)
                ->push((string) (now()->timezone('Asia/Jakarta')->year + 1))
                ->unique()
                ->sort()
                ->values();
        @endphp
        <div class="modal fade schedule-modal" id="teacherScheduleModal-{{ $t->id }}"
            data-teacher-id="{{ $t->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content shadow-lg bg-white">
                    {{-- Header Modal --}}
                    <div class="modal-header border-bottom px-4 py-3 align-items-start">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <h5 class="modal-title fw-bold text-dark mb-0" style="font-size: 1.15rem;">
                                    Jadwal Mengajar — {{ $t->name }}
                                </h5>
                                <span class="badge rounded-pill fw-medium"
                                    style="background-color: #EEF2F6; color: #475569; font-size: 0.78rem;">
                                    {{ $selectedMonthLabel }}
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge rounded-pill fw-semibold px-2 py-1"
                                    style="background-color: #DCFCE7; color: #166534; font-size: 0.72rem;">Reguler</span>
                                <span class="badge rounded-pill fw-semibold px-2 py-1"
                                    style="background-color: #FCE7F3; color: #9D174D; font-size: 0.72rem;">PR
                                    (Premiere)</span>
                                <span class="badge rounded-pill fw-semibold px-2 py-1"
                                    style="background-color: #DBEAFE; color: #1E40AF; font-size: 0.72rem;">KOL</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if ($tTotalCount > 0 && \Illuminate\Support\Facades\Route::has('schedules.clear-teacher'))
                                <form action="{{ route('schedules.clear-teacher', $t->id, false) }}" method="POST"
                                    onsubmit="return confirm('Hapus semua jadwal milik {{ $t->name }} pada bulan {{ $selectedMonthLabel }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="month" value="{{ $selectedMonth }}">
                                    <button type="submit"
                                        class="btn btn-sm bg-white border rounded-3 text-danger fw-medium px-3 py-1"
                                        style="border-color: #f1c4c4 !important;">
                                        <i class="bi bi-trash3 me-1"></i> Hapus Bulan Ini
                                    </button>
                                </form>
                            @endif
                            <button type="button" class="btn-close ms-1" data-bs-dismiss="modal"
                                aria-label="Tutup"></button>
                        </div>
                    </div>

                    <div class="modal-body px-4 py-3">
                        {{-- Box Upload Jadwal Baru --}}
                        <div class="rounded-4 border p-3 mb-3 flex-shrink-0"
                            style="background-color: #F8FAFC; border-color: #E2E8F0 !important;">
                            <div class="fw-bold text-dark small mb-2">Upload Jadwal Baru</div>
                            <form action="{{ route('schedules.import', [], false) }}" method="POST"
                                enctype="multipart/form-data" class="row g-3 align-items-end">
                                @csrf
                                <input type="hidden" name="teacher_id" value="{{ $t->id }}">
                                <input type="hidden" name="redirect_language" value="{{ $selectedLanguage }}">

                                <div class="col-12 col-md-4">
                                    <label class="form-label text-muted mb-1"
                                        style="font-size: 0.78rem; font-weight: 500;">Untuk Bulan & Tahun</label>
                                    <input type="hidden" name="target_month" class="target-month-hidden"
                                        data-teacher-id="{{ $t->id }}" value="{{ $selectedMonth }}">
                                    <div class="d-flex gap-2">
                                        <select class="form-select form-select-sm rounded-3 py-2 target-month-part"
                                            data-teacher-id="{{ $t->id }}" required>
                                            @foreach ($monthNamesId as $mNum => $mLabel)
                                                <option value="{{ $mNum }}"
                                                    {{ $defaultMonthFilter === $mNum ? 'selected' : '' }}>
                                                    {{ $mLabel }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <select class="form-select form-select-sm rounded-3 py-2 target-year-part"
                                            data-teacher-id="{{ $t->id }}" style="max-width: 95px;" required>
                                            @foreach (range($currentYearWib - 1, $currentYearWib + 4) as $yrOpt)
                                                <option value="{{ $yrOpt }}"
                                                    {{ (int) $defaultYearFilter === $yrOpt ? 'selected' : '' }}>
                                                    {{ $yrOpt }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-12 col-md-5">
                                    <label class="form-label text-muted mb-1"
                                        style="font-size: 0.78rem; font-weight: 500;">File Jadwal (.xlsx, .xls, .csv,
                                        .pdf)</label>
                                    <div class="upload-dropzone-box d-flex align-items-center gap-3">
                                        <i class="bi bi-upload text-secondary fs-5"></i>
                                        <div class="flex-grow-1 overflow-hidden">
                                            <div class="small text-secondary fw-medium mb-1">Pilih file atau seret ke sini
                                            </div>
                                            <input type="file" name="schedule_file" accept=".xlsx,.xls,.csv,.pdf"
                                                class="form-control form-control-sm" style="font-size: 0.78rem;" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 col-md-3">
                                    <button type="submit"
                                        class="btn w-100 rounded-3 fw-semibold text-white py-2 shadow-sm"
                                        style="background-color: #2563EB; font-size: 0.87rem;">
                                        <i class="bi bi-upload me-1"></i> Upload & Import
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- Toolbar Daftar Jadwal Mengajar (Search + Bulan + Tahun + Kategori) --}}
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 flex-shrink-0">
                            <div class="fw-bold text-dark" style="font-size: 0.95rem;">Daftar Jadwal Mengajar</div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <div class="input-group input-group-sm" style="width: 200px;">
                                    <span class="input-group-text bg-white border-end-0 text-muted rounded-start-3">
                                        <i class="bi bi-search"></i>
                                    </span>
                                    <input type="text"
                                        class="form-control border-start-0 rounded-end-3 schedule-search-input"
                                        data-teacher-id="{{ $t->id }}" placeholder="Cari kelas atau topik...">
                                </div>

                                <select class="form-select form-select-sm rounded-3 schedule-month-select"
                                    data-teacher-id="{{ $t->id }}" style="width: 130px;">
                                    <option value="">Semua Bulan</option>
                                    @foreach ($monthNamesId as $mNum => $mLabel)
                                        <option value="{{ $mNum }}"
                                            {{ $defaultMonthFilter === $mNum ? 'selected' : '' }}>
                                            {{ $mLabel }}
                                        </option>
                                    @endforeach
                                </select>

                                <select class="form-select form-select-sm rounded-3 schedule-year-select"
                                    data-teacher-id="{{ $t->id }}" style="width: 105px;">
                                    <option value="">Semua Tahun</option>
                                    @foreach ($availableYears as $yr)
                                        <option value="{{ $yr }}"
                                            {{ $defaultYearFilter === $yr ? 'selected' : '' }}>
                                            {{ $yr }}
                                        </option>
                                    @endforeach
                                </select>

                                <select class="form-select form-select-sm rounded-3 schedule-filter-select"
                                    data-teacher-id="{{ $t->id }}" style="width: 120px;">
                                    <option value="">Semua Kelas</option>
                                    <option value="Reguler">Reguler</option>
                                    <option value="PR">PR</option>
                                    <option value="KOL">KOL</option>
                                </select>

                                <span class="text-muted small ms-1 schedule-total-label"
                                    data-teacher-id="{{ $t->id }}">
                                    Total: {{ $tTotalCount }} Jadwal
                                </span>
                            </div>
                        </div>

                        {{-- Tabel Bersih (Scroll khusus di sini, header tetap sticky) --}}
                        <div class="schedule-table-scroll rounded-3 border" style="border-color: #E2E8F0 !important;">
                            <table class="table schedule-clean-table align-middle mb-0 small"
                                id="scheduleTable-{{ $t->id }}">
                                <thead>
                                    <tr>
                                        <th>Tanggal / Hari</th>
                                        <th>Jam</th>
                                        <th>Kelas / Sesi</th>
                                        <th>Topik</th>
                                        <th>Buku / Materi</th>
                                        <th class="text-center">Murid</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($tSchedulesAll as $s)
                                        @php
                                            $sStart = substr((string) ($s->start_time ?? '09:00'), 0, 5);
                                            $sEnd = substr((string) ($s->end_time ?? '10:00'), 0, 5);
                                            $sDate = !empty($s->schedule_date)
                                                ? \Illuminate\Support\Carbon::parse($s->schedule_date)->format('Y-m-d')
                                                : '';
                                            $rowMonth = $sDate !== '' ? substr($sDate, 5, 2) : '';
                                            $rowYear = $sDate !== '' ? substr($sDate, 0, 4) : '';

                                            $dateTop =
                                                $sDate !== ''
                                                    ? \Illuminate\Support\Carbon::parse($sDate)
                                                        ->locale('id')
                                                        ->isoFormat('DD MMM YYYY')
                                                    : '-';
                                            $daySub =
                                                $sDate !== ''
                                                    ? \Illuminate\Support\Carbon::parse($sDate)
                                                        ->locale('id')
                                                        ->isoFormat('dddd')
                                                    : ($s->day_of_week !== null
                                                        ? $days[(int) $s->day_of_week] ?? '-'
                                                        : '-');

                                            $classUpper = strtoupper(
                                                (string) ($s->class_name ?? '') . ' ' . (string) ($s->topic ?? ''),
                                            );
                                            if (preg_match('/\bKOL\b/', $classUpper)) {
                                                $catLabel = 'KOL';
                                                $badgeBg = '#DBEAFE';
                                                $badgeText = '#1E40AF';
                                            } elseif (preg_match('/\bPR\b|PREMIERE/', $classUpper)) {
                                                $catLabel = 'PR';
                                                $badgeBg = '#FCE7F3';
                                                $badgeText = '#9D174D';
                                            } else {
                                                $catLabel = 'Reguler';
                                                $badgeBg = '#DCFCE7';
                                                $badgeText = '#166534';
                                            }
                                            $searchHaystack = strtolower(
                                                ($s->class_name ?? '') .
                                                    ' ' .
                                                    ($s->topic ?? '') .
                                                    ' ' .
                                                    ($s->book_title ?? '') .
                                                    ' ' .
                                                    $catLabel,
                                            );
                                        @endphp
                                        <tr class="schedule-row" data-category="{{ $catLabel }}"
                                            data-month="{{ $rowMonth }}" data-year="{{ $rowYear }}"
                                            data-search="{{ $searchHaystack }}">
                                            <td class="text-nowrap">
                                                <div class="fw-semibold text-dark">{{ $dateTop }}</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $daySub }}
                                                </div>
                                            </td>
                                            <td class="text-nowrap text-dark">{{ $sStart }} - {{ $sEnd }}
                                            </td>
                                            <td>
                                                <span class="fw-semibold text-dark">{{ $s->class_name ?? '-' }}</span>
                                                <span class="badge rounded-pill ms-1 fw-semibold"
                                                    style="background-color: {{ $badgeBg }}; color: {{ $badgeText }}; font-size: 0.68rem;">
                                                    {{ $catLabel }}
                                                </span>
                                            </td>
                                            <td class="text-secondary">{{ $s->topic ?? '-' }}</td>
                                            <td class="text-secondary">{{ $s->book_title ?? '-' }}</td>
                                            <td class="text-center text-nowrap">
                                                <span class="badge rounded-pill fw-medium px-2 py-1"
                                                    style="background-color: #F1F5F9; color: #334155; font-size: 0.72rem;">
                                                    {{ $s->student_count ?? 1 }} Murid
                                                </span>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <button type="button"
                                                    class="btn-icon-clean text-primary me-1 btn-edit-schedule"
                                                    data-bs-toggle="modal" data-bs-target="#editScheduleModal"
                                                    data-action="{{ route('schedules.update', $s->id, false) }}"
                                                    data-date="{{ $sDate }}"
                                                    data-dow="{{ $s->day_of_week ?? '' }}"
                                                    data-start="{{ $sStart }}" data-end="{{ $sEnd }}"
                                                    data-class="{{ $s->class_name ?? '' }}"
                                                    data-topic="{{ $s->topic ?? '' }}"
                                                    data-book="{{ $s->book_title ?? '' }}"
                                                    data-count="{{ $s->student_count ?? 1 }}" title="Edit Jadwal">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form action="{{ route('schedules.destroy', $s->id, false) }}"
                                                    method="POST" class="d-inline"
                                                    onsubmit="return confirm('Hapus jadwal ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-icon-clean text-danger"
                                                        title="Hapus">
                                                        <i class="bi bi-trash3"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                Belum ada jadwal untuk {{ $t->name }}. Silakan upload di atas.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Footer Modal --}}
                    <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between align-items-center">
                        <span class="text-muted small schedule-footer-label" data-teacher-id="{{ $t->id }}">
                            Menampilkan {{ $tTotalCount }} jadwal
                        </span>
                        <button type="button" class="btn btn-light border rounded-3 btn-sm px-4 fw-medium"
                            data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    {{-- Modal Edit Satu Baris Jadwal --}}
    <div class="modal fade" id="editScheduleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form id="editScheduleForm" method="POST" action="#">
                    @csrf
                    @method('PUT')
                    <div class="modal-header border-bottom-0 pb-1">
                        <h5 class="modal-title fw-bold fs-6 text-dark">Edit Jadwal Mengajar</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body d-flex flex-column gap-3">
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Tanggal (Opsional)</label>
                                <input type="date" name="schedule_date" id="editScheduleDate"
                                    class="form-control rounded-3">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Hari (Opsional)</label>
                                <select name="day_of_week" id="editScheduleDow" class="form-select rounded-3">
                                    <option value="">-- Pilih Hari --</option>
                                    @foreach ($days as $idx => $dName)
                                        <option value="{{ $idx }}">{{ $dName }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Jam Mulai <span
                                        class="text-danger">*</span></label>
                                <input type="time" name="start_time" id="editScheduleStart"
                                    class="form-control rounded-3" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Jam Selesai <span
                                        class="text-danger">*</span></label>
                                <input type="time" name="end_time" id="editScheduleEnd"
                                    class="form-control rounded-3" required>
                            </div>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Nama Kelas / Sesi <span
                                    class="text-danger">*</span></label>
                            <input type="text" name="class_name" id="editScheduleClass"
                                class="form-control rounded-3" required>
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Topik</label>
                            <input type="text" name="topic" id="editScheduleTopic" class="form-control rounded-3">
                        </div>
                        <div class="row g-2">
                            <div class="col-8">
                                <label class="form-label small fw-semibold">Buku / Materi</label>
                                <input type="text" name="book_title" id="editScheduleBook"
                                    class="form-control rounded-3">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Murid</label>
                                <input type="number" name="student_count" id="editScheduleCount"
                                    class="form-control rounded-3" min="1" max="200">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 btn-sm px-3 fw-semibold text-white">Simpan
                            Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // 0. Sync dropdown Bulan + Tahun filter utama ke hidden input month (YYYY-MM) lalu submit
            const mainFilterForm = document.getElementById('mainScheduleFilterForm');
            const mainMonthPart = document.getElementById('mainFilterMonthPart');
            const mainYearPart = document.getElementById('mainFilterYearPart');
            const mainMonthHidden = document.getElementById('mainFilterMonthHidden');

            function syncAndSubmitMainFilter() {
                if (!mainFilterForm || !mainMonthPart || !mainYearPart || !mainMonthHidden) return;
                mainMonthHidden.value = `${mainYearPart.value}-${mainMonthPart.value}`;
                mainFilterForm.submit();
            }

            if (mainMonthPart) mainMonthPart.addEventListener('change', syncAndSubmitMainFilter);
            if (mainYearPart) mainYearPart.addEventListener('change', syncAndSubmitMainFilter);

            // 1. Live Filter Tahun pada Tabel Kalender Akademik / Hari Libur Nasional
            const holidayYearFilter = document.getElementById('holidayYearFilter');
            const holidayRows = document.querySelectorAll('#holidayTable tbody tr.holiday-row');

            function applyHolidayYearFilter() {
                const selected = holidayYearFilter ? holidayYearFilter.value : 'all';
                holidayRows.forEach((row) => {
                    const show = selected === 'all' || row.dataset.year === selected;
                    row.style.display = show ? '' : 'none';
                });
            }

            if (holidayYearFilter) {
                holidayYearFilter.addEventListener('change', applyHolidayYearFilter);
                applyHolidayYearFilter();
            }

            // 2. Handler Modal Pop-up Edit Tanggal Hari Libur
            const editHolidayForm = document.getElementById('editHolidayForm');
            document.querySelectorAll('.btn-edit-holiday').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (editHolidayForm) editHolidayForm.action = btn.dataset.action || '#';
                    const dEl = document.getElementById('editHolidayDate');
                    const tEl = document.getElementById('editHolidayTitle');
                    if (dEl) dEl.value = btn.dataset.date || '';
                    if (tEl) tEl.value = btn.dataset.title || '';
                });
            });

            // 3. Live Search List Pengajar
            const teacherSearchInput = document.getElementById('teacherSearchInput');
            if (teacherSearchInput) {
                teacherSearchInput.addEventListener('input', () => {
                    const q = teacherSearchInput.value.trim().toLowerCase();
                    document.querySelectorAll('#teacherListTable tbody tr.teacher-row').forEach((row) => {
                        const text = row.dataset.search || '';
                        row.style.display = (!q || text.includes(q)) ? '' : 'none';
                    });
                });
            }

            // 4. Sync dropdown Bulan + Tahun upload ke hidden input target_month (YYYY-MM)
            function syncUploadTargetMonth(teacherId) {
                const mEl = document.querySelector(`.target-month-part[data-teacher-id="${teacherId}"]`);
                const yEl = document.querySelector(`.target-year-part[data-teacher-id="${teacherId}"]`);
                const hiddenEl = document.querySelector(`.target-month-hidden[data-teacher-id="${teacherId}"]`);
                if (mEl && yEl && hiddenEl) {
                    hiddenEl.value = `${yEl.value}-${mEl.value}`;
                }
            }

            document.querySelectorAll('.target-month-part, .target-year-part').forEach((el) => {
                el.addEventListener('change', () => syncUploadTargetMonth(el.dataset.teacherId));
            });

            // 5. Handler modal edit satu baris jadwal
            const form = document.getElementById('editScheduleForm');
            document.querySelectorAll('.btn-edit-schedule').forEach((btn) => {
                btn.addEventListener('click', () => {
                    form.action = btn.dataset.action || '#';
                    document.getElementById('editScheduleDate').value = btn.dataset.date || '';
                    document.getElementById('editScheduleDow').value = btn.dataset.dow ?? '';
                    document.getElementById('editScheduleStart').value = btn.dataset.start ||
                        '09:00';
                    document.getElementById('editScheduleEnd').value = btn.dataset.end || '10:00';
                    document.getElementById('editScheduleClass').value = btn.dataset.class || '';
                    document.getElementById('editScheduleTopic').value = btn.dataset.topic || '';
                    document.getElementById('editScheduleBook').value = btn.dataset.book || '';
                    document.getElementById('editScheduleCount').value = btn.dataset.count || '1';
                });
            });

            // 6. Live Search + Filter Bulan, Tahun, dan Kategori (STRICT untuk data yang punya tanggal)
            function applyTableFilter(teacherId) {
                const searchInput = document.querySelector(
                    `.schedule-search-input[data-teacher-id="${teacherId}"]`);
                const monthSelect = document.querySelector(
                    `.schedule-month-select[data-teacher-id="${teacherId}"]`);
                const yearSelect = document.querySelector(`.schedule-year-select[data-teacher-id="${teacherId}"]`);
                const filterSelect = document.querySelector(
                    `.schedule-filter-select[data-teacher-id="${teacherId}"]`);
                const table = document.getElementById(`scheduleTable-${teacherId}`);
                const totalLabel = document.querySelector(`.schedule-total-label[data-teacher-id="${teacherId}"]`);
                const footerLabel = document.querySelector(
                    `.schedule-footer-label[data-teacher-id="${teacherId}"]`);
                if (!table) return;

                const q = (searchInput?.value || '').trim().toLowerCase();
                const m = monthSelect?.value || '';
                const y = yearSelect?.value || '';
                const cat = filterSelect?.value || '';
                let visibleCount = 0;

                table.querySelectorAll('tbody tr.schedule-row').forEach((row) => {
                    const rowCat = row.dataset.category || '';
                    const rowMonth = row.dataset.month || '';
                    const rowYear = row.dataset.year || '';
                    const rowText = row.dataset.search || '';

                    const matchCat = !cat || rowCat === cat;
                    const matchMonth = !m || rowMonth === m;
                    const matchYear = !y || rowYear === y;
                    const matchText = !q || rowText.includes(q);
                    const show = matchCat && matchMonth && matchYear && matchText;

                    row.style.display = show ? '' : 'none';
                    if (show) visibleCount++;
                });

                if (totalLabel) totalLabel.textContent = `Total: ${visibleCount} Jadwal`;
                if (footerLabel) footerLabel.textContent = `Menampilkan ${visibleCount} jadwal`;
            }

            document.querySelectorAll('.schedule-modal').forEach((modal) => {
                const tid = modal.dataset.teacherId;
                if (tid) {
                    syncUploadTargetMonth(tid);
                    applyTableFilter(tid);
                }
            });

            document.querySelectorAll('.schedule-search-input').forEach((el) => {
                el.addEventListener('input', () => applyTableFilter(el.dataset.teacherId));
            });
            document.querySelectorAll('.schedule-month-select').forEach((el) => {
                el.addEventListener('change', () => applyTableFilter(el.dataset.teacherId));
            });
            document.querySelectorAll('.schedule-year-select').forEach((el) => {
                el.addEventListener('change', () => applyTableFilter(el.dataset.teacherId));
            });
            document.querySelectorAll('.schedule-filter-select').forEach((el) => {
                el.addEventListener('change', () => applyTableFilter(el.dataset.teacherId));
            });
        });
    </script>
@endpush

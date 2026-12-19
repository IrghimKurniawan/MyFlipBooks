@extends('layouts.lms')
@section('title', 'Dashboard Pengajar')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/teacher-dashboard.css') }}">
    <style>
        /* Styling Tanggal Hari Libur Nasional (Bulat Sempurna 1:1) */
        .td-cal-day.is-holiday,
        .td-cal-grid button.is-holiday,
        .td-cal-grid .is-holiday {
            background-color: #fee2e2 !important;
            border: 1.5px solid #fca5a5 !important;
            color: #dc2626 !important;
            font-weight: 700 !important;
            width: 38px !important;
            height: 38px !important;
            min-width: 38px !important;
            min-height: 38px !important;
            aspect-ratio: 1 / 1 !important;
            padding: 0 !important;
            margin: 0 auto !important;
            border-radius: 50% !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            line-height: 1 !important;
            justify-self: center !important;
            align-self: center !important;
        }
        .td-cal-day.is-holiday.active,
        .td-cal-day.is-holiday.is-selected,
        .td-cal-day.is-holiday.is-today {
            background-color: #dc2626 !important;
            border-color: #dc2626 !important;
            color: #ffffff !important;
        }
        .td-cal-legend {
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.82rem;
            font-weight: 600;
            color: #dc2626;
        }
        .td-cal-legend-dot {
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background-color: #fee2e2;
            border: 1.5px solid #dc2626;
            display: inline-block;
            flex-shrink: 0;
        }
        .td-holiday-alert-box {
            background-color: #fef2f2;
            border: 1.5px dashed #ef4444;
            border-radius: 12px;
            padding: 18px 16px;
            text-align: center;
            color: #b91c1c;
        }

        /* Kunci tinggi card kalender & detail agar kalender tidak ikut membesar */
        .td-cal-row {
            align-items: stretch;
        }
        .td-cal-fixed-card {
            display: flex;
            flex-direction: column;
            height: 460px;
            overflow: hidden;
        }
        .td-session-scroll {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            padding-right: 6px;
        }
        .td-session-scroll::-webkit-scrollbar {
            width: 6px;
        }
        .td-session-scroll::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 999px;
        }
        .td-session-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }
        .td-session-scroll::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        @media (max-width: 991.98px) {
            .td-cal-fixed-card {
                height: auto;
                max-height: 460px;
            }
        }
    </style>
@endpush

@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Facades\Schema;
    use Illuminate\Support\Carbon;

    $teacher = auth()->user();
    $tId = $teacher->id;

    // 1. Statistik Peserta Diajar, Buku Pembelajaran Aktif, dan Total Tugas Di-Assign
    $assignedBooksQuery = Schema::hasTable('book_assignments')
        ? DB::table('book_assignments')
            ->join('books', 'book_assignments.book_id', '=', 'books.id')
            ->where('book_assignments.recipient_id', $tId)
            ->where(function ($q) {
                $q->whereNull('book_assignments.expires_at')->orWhere('book_assignments.expires_at', '>', now());
            })
            ->select('books.id', 'books.title', 'books.description', 'book_assignments.expires_at')
            ->get()
        : collect();

    $activeBooksCount = $assignedBooksQuery->unique('id')->count();

    $studentAssignments = collect();
    if (Schema::hasTable('book_assignments')) {
        $baCols = Schema::getColumnListing('book_assignments');
        $grantorCol = collect(['granted_by', 'assigned_by', 'grantor_id', 'user_id', 'created_by'])->first(
            fn($col) => in_array($col, $baCols, true),
        );

        $querySa = DB::table('book_assignments')
            ->join('users', 'book_assignments.recipient_id', '=', 'users.id')
            ->join('books', 'book_assignments.book_id', '=', 'books.id');

        if ($grantorCol) {
            $querySa->where('book_assignments.' . $grantorCol, $tId);
        } else {
            $querySa->where('users.role', 'murid');
        }

        $studentAssignments = $querySa
            ->select(
                'book_assignments.id',
                'book_assignments.recipient_id',
                'users.name as student_name',
                'books.title as book_title',
                'book_assignments.created_at',
                'book_assignments.expires_at',
            )
            ->orderByDesc('book_assignments.created_at')
            ->get();
    }

    // ============================
    // MURID BIMBINGAN
    // ============================

    $languages = config('quiz.languages', []);

    $assignedStudents = $teacher->assignedStudents()->where('users.role', 'murid')->orderBy('users.name')->get();

    $totalStudentsCount = $assignedStudents->filter(fn($student) => $student->hasActiveAccess())->count();

    $totalAssignedCount = $studentAssignments->count();

    // ============================
    // HARI LIBUR NASIONAL (DARI TABEL academic_holidays)
    // ============================
    $holidayMap = [];
    if (Schema::hasTable('academic_holidays')) {
        $holidayMap = DB::table('academic_holidays')
            ->pluck('title', 'holiday_date')
            ->mapWithKeys(fn($title, $date) => [substr((string) $date, 0, 10) => (string) $title])
            ->all();
    }

    // Fallback otomatis jika tabel academic_holidays masih kosong
    if (empty($holidayMap)) {
        $holidayMap = [
            '2026-01-01' => 'Libur Tahun Baru Masehi 2026 & Ulang Tahun Kukche',
            '2026-01-02' => 'Libur Tahun Baru Masehi 2026 & Ulang Tahun Kukche',
            '2026-01-03' => 'Libur Tahun Baru Masehi 2026 & Ulang Tahun Kukche',
            '2026-01-16' => "Isra Mi'raj Nabi Muhammad SAW",
            '2026-02-17' => 'Tahun Baru Imlek 2577 Kongzili',
            '2026-03-19' => 'Hari Suci Nyepi Tahun Baru Saka 1948',
            '2026-03-20' => 'Hari Raya Idul Fitri 1447 Hijriah',
            '2026-03-21' => 'Hari Raya Idul Fitri 1447 Hijriah',
            '2026-03-22' => 'Hari Raya Idul Fitri 1447 Hijriah',
            '2026-03-23' => 'Hari Raya Idul Fitri 1447 Hijriah',
            '2026-03-24' => 'Hari Raya Idul Fitri 1447 Hijriah',
            '2026-03-25' => 'Hari Raya Idul Fitri 1447 Hijriah',
            '2026-03-26' => 'Hari Raya Idul Fitri 1447 Hijriah',
            '2026-04-03' => 'Wafat Yesus Kristus',
            '2026-04-05' => 'Kebangkitan Yesus Kristus (Paskah)',
            '2026-05-01' => 'Hari Buruh Internasional',
            '2026-05-14' => 'Kenaikan Yesus Kristus',
            '2026-05-27' => 'Hari Raya Idul Adha 1447 H',
            '2026-05-31' => 'Hari Raya Waisak 2570 BE',
            '2026-06-01' => 'Hari Lahir Pancasila',
            '2026-06-16' => 'Tahun Baru Islam 1448 H',
            '2026-08-17' => 'Hari Kemerdekaan Republik Indonesia',
            '2026-08-25' => 'Maulid Nabi Muhammad S.A.W',
            '2026-12-24' => 'Libur Raya Natal',
            '2026-12-25' => 'Libur Raya Natal',
            '2026-12-30' => 'Libur Tahun Baru Masehi 2027',
            '2026-12-31' => 'Libur Tahun Baru Masehi 2027',
        ];
    }

    // 2. Jadwal Mengajar (Membaca tabel teaching_schedules hasil import Excel/PDF oleh WRM & AA)
    $todayKey = now()->timezone('Asia/Jakarta')->format('Y-m-d');
    $schedulesPayload = [];
    $weeklySchedules = [];

    if (Schema::hasTable('teaching_schedules')) {
        $rows = DB::table('teaching_schedules')
            ->where(function ($q) use ($tId, $teacher) {
                $q->where('teacher_id', $tId)->orWhere('teacher_name', 'like', '%' . $teacher->name . '%');
            })
            ->orderBy('start_time')
            ->get();

        foreach ($rows as $r) {
            $item = [
                'time' => substr($r->start_time, 0, 5) . ' - ' . substr($r->end_time, 0, 5),
                'class_name' => $r->class_name ?? 'Kelas Pembelajaran',
                'topic' => $r->topic ?? '-',
                'book_title' => $r->book_title ?? '-',
                'student_count' => $r->student_count ?? 1,
                'valid_until' => $r->valid_until,
            ];

            if (!empty($r->schedule_date)) {
                $dKey = Carbon::parse($r->schedule_date)->format('Y-m-d');
                if (isset($holidayMap[$dKey])) {
                    continue;
                }
                $schedulesPayload[$dKey][] = $item;
            } elseif ($r->day_of_week !== null) {
                $weeklySchedules[(int) $r->day_of_week][] = $item;
            }
        }
    } else {
        $sampleBook1 = $assignedBooksQuery->first()->title ?? 'Modul Pembelajaran 1';
        if (!isset($holidayMap[$todayKey])) {
            $schedulesPayload[$todayKey] = [
                [
                    'time' => '09:00 - 10:30',
                    'class_name' => 'Sesi Kelas Pagi — Batch A',
                    'topic' => 'Percakapan Dasar & Kosakata',
                    'book_title' => $sampleBook1,
                    'student_count' => max($totalStudentsCount, 1),
                    'valid_until' => null,
                ],
            ];
        }
    }

    // Gabungkan jadwal tambahan yang disimpan di session jika belum ada tabel teaching_schedules
    foreach (session('pengajar_schedules_' . $tId, []) as $s) {
        if (!empty($s['schedule_date'])) {
            $dKey = Carbon::parse($s['schedule_date'])->format('Y-m-d');
            if (isset($holidayMap[$dKey])) {
                continue;
            }
            $schedulesPayload[$dKey][] = [
                'time' => substr((string) ($s['start_time'] ?? '09:00'), 0, 5) . ' - ' . substr((string) ($s['end_time'] ?? '10:30'), 0, 5),
                'class_name' => $s['class_name'] ?? 'Kelas Pembelajaran',
                'topic' => $s['topic'] ?? '-',
                'book_title' => $s['book_title'] ?? '-',
                'student_count' => $s['student_count'] ?? 1,
                'valid_until' => null,
            ];
        }
    }

    $assignBukuUrl = Route::has('book-assignments.index') ? route('book-assignments.index', [], false) : '#';
    $learningBooksUrl = Route::has('learning.books.index') ? route('learning.books.index', [], false) : '#';
    $schedulePageUrl = Route::has('pengajar.schedules.index')
        ? route('pengajar.schedules.index', [], false)
        : url('/pengajar/jadwal');
@endphp

@section('content')
    <div class="td-wrapper py-4 px-2 px-md-4">
        <div class="container-fluid" style="max-width: 1440px;">

            {{-- Page Title --}}
            <h1 class="h3 fw-bold text-dark mb-3" style="letter-spacing: -0.02em;">Dashboard Pengajar</h1>

            {{-- 1. WELCOME BANNER --}}
            <div class="td-card p-4 mb-4">
                <h2 class="h5 fw-bold text-dark mb-1">Selamat datang, {{ $teacher->name }}</h2>
                <p class="text-muted small mb-0">Kelola aktivitas pembelajaran peserta, pantau jadwal mengajar, dan riwayat
                    penugasan.</p>
            </div>

            {{-- 2. 3 KARTU STATISTIK ATAS --}}
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <div class="td-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="td-icon-box">
                                <i class="bi bi-people"></i>
                            </div>
                            <span
                                class="badge rounded-pill bg-success-subtle text-success border border-success-subtle fw-semibold"
                                style="font-size: 0.7rem;">
                                Aktif
                            </span>
                        </div>
                        <div class="small fw-semibold text-muted mb-1">Jumlah Peserta Diajar</div>
                        <div class="h3 fw-bold text-dark mb-1">{{ $totalStudentsCount }}</div>
                        <div class="text-muted" style="font-size: 0.76rem;">Peserta aktif dalam bimbingan</div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="td-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="td-icon-box">
                                <i class="bi bi-book"></i>
                            </div>
                            <span class="badge rounded-pill fw-semibold"
                                style="background-color: #EEF0FA; color: #120D54; font-size: 0.7rem;">
                                WRM & AA
                            </span>
                        </div>
                        <div class="small fw-semibold text-muted mb-1">Buku Pembelajaran</div>
                        <div class="h3 fw-bold text-dark mb-1">{{ $activeBooksCount }}</div>
                        <div class="text-muted" style="font-size: 0.76rem;">Akses buku pembelajaran aktif</div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="td-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="td-icon-box">
                                <i class="bi bi-clipboard-check"></i>
                            </div>
                        </div>
                        <div class="small fw-semibold text-muted mb-1">Total Tugas Di-Assign</div>
                        <div class="h3 fw-bold text-dark mb-1">{{ $totalAssignedCount }}</div>
                        <div class="text-muted" style="font-size: 0.76rem;">Pemberian akses ke murid</div>
                    </div>
                </div>
            </div>

            {{-- MURID BIMBINGAN --}}
            <div class="td-card p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h5 class="fw-bold text-dark fs-6 mb-1">
                            <i class="bi bi-people me-2"></i>
                            Murid Bimbingan Saya
                        </h5>
                        <p class="small text-muted mb-0">
                            Daftar murid yang di-assign oleh WRM atau AA.
                        </p>
                    </div>

                    <span class="badge bg-primary">
                        {{ $assignedStudents->count() }} Murid
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 td-table">
                        <thead class="table-light">
                            <tr>
                                <th>Nama Murid</th>
                                <th>Email</th>
                                <th>Program Bahasa</th>
                                <th>Masa Berlaku Akun</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($assignedStudents as $student)
                                <tr>
                                    <td class="fw-semibold">
                                        <i class="bi bi-person-circle me-2"></i>
                                        {{ $student->name }}
                                    </td>

                                    <td class="text-muted">
                                        {{ $student->email }}
                                    </td>

                                    <td>
                                        {{ $languages[$student->language] ?? ($student->language ?? 'Belum ditentukan') }}
                                    </td>

                                    <td>
                                        {{ $student->access_expires_at ? $student->access_expires_at->format('d M Y') : 'Tanpa batas' }}
                                    </td>

                                    <td>
                                        @if ($student->hasActiveAccess())
                                            <span class="badge bg-success-subtle text-success">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="bi bi-people fs-3 d-block mb-2"></i>
                                        Belum ada murid bimbingan yang di-assign.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 3. KALENDER JADWAL MENGAJAR & DETAIL JADWAL PER JAM (FIXED HEIGHT + SCROLL) --}}
            <div class="row g-4 mb-4 td-cal-row">
                {{-- Kalender --}}
                <div class="col-12 col-lg-7">
                    <div class="td-card p-4 td-cal-fixed-card">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 flex-shrink-0">
                            <div>
                                <h5 class="fw-bold text-dark fs-6 mb-1">Kalender Jadwal Mengajar</h5>
                                <div id="tdCalMonthLabel" class="fw-bold small" style="color: #120D54;"></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <a href="{{ $schedulePageUrl }}"
                                    class="btn btn-sm btn-primary rounded-3 px-3 py-1 fw-semibold text-white text-nowrap">
                                    <i class="bi bi-calendar-plus me-1"></i> Kelola Jadwal
                                </a>
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button" id="tdPrevMonth"
                                        class="btn btn-sm bg-white border rounded-3 px-2 py-1 text-dark"
                                        title="Bulan Sebelumnya">
                                        <i class="bi bi-chevron-left"></i>
                                    </button>
                                    <button type="button" id="tdNextMonth"
                                        class="btn btn-sm bg-white border rounded-3 px-2 py-1 text-dark"
                                        title="Bulan Berikutnya">
                                        <i class="bi bi-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="flex-grow-1 overflow-auto">
                            <div id="tdCalendarGrid" class="td-cal-grid"></div>
                        </div>

                        {{-- Legenda Hari Libur Nasional --}}
                        <div class="td-cal-legend flex-shrink-0">
                            <span class="td-cal-legend-dot"></span>
                            <span>Hari Libur Nasional</span>
                        </div>
                    </div>
                </div>

                {{-- Detail Jadwal Per Jam (Scroll khusus di list ini) --}}
                <div class="col-12 col-lg-5">
                    <div class="td-card p-4 td-cal-fixed-card">
                        <div class="flex-shrink-0">
                            <h5 class="fw-bold text-dark fs-6 mb-2">Detail Jadwal Per Jam</h5>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <i class="bi bi-calendar-event" style="color: #120D54;"></i>
                                <span id="tdDetailDateLabel" class="fw-semibold small text-dark"></span>
                                <span id="tdDetailSessionBadge" class="badge rounded-pill fw-semibold"
                                    style="background-color: #EEF0FA; color: #120D54; font-size: 0.7rem;">
                                    0 Sesi
                                </span>
                            </div>
                        </div>

                        <div id="tdSessionListContainer" class="d-flex flex-column gap-2 td-session-scroll"></div>
                    </div>
                </div>
            </div>

            {{-- 4. LIST BUKU PEMBELAJARAN & RIWAYAT ASSIGN TUGAS KEPADA MURID --}}
            <div class="row g-4">
                {{-- List Buku Pembelajaran --}}
                <div class="col-12 col-lg-6">
                    <div class="td-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <h5 class="fw-bold text-dark fs-6 mb-0">List Buku Pembelajaran</h5>
                            <div class="position-relative" style="width: 190px;">
                                <i
                                    class="bi bi-search text-muted position-absolute top-50 start-0 translate-middle-y ms-3 small"></i>
                                <input type="text" id="tdBookSearchInput"
                                    class="form-control form-control-sm rounded-3 border ps-5"
                                    style="background-color: #F6F7F9;" placeholder="Search">
                            </div>
                        </div>

                        <div class="d-flex flex-column divide-y">
                            @forelse ($assignedBooksQuery->unique('id') as $bItem)
                                @php
                                    $bExp = $bItem->expires_at ? Carbon::parse($bItem->expires_at) : null;
                                    $sisaHari = $bExp
                                        ? max(0, now()->diffInDays($bExp, false)) . ' hari'
                                        : 'Tanpa batas';
                                    $bReadUrl = Route::has('learning.books.show')
                                        ? route('learning.books.show', $bItem->id, false)
                                        : $learningBooksUrl;
                                @endphp
                                <div class="td-book-row align-items-center justify-content-between gap-3 py-3 border-bottom"
                                    style="display: flex;" data-title="{{ strtolower($bItem->title) }}">
                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                        <div class="td-mini-cover">PDF</div>
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark small text-truncate">{{ $bItem->title }}</div>
                                            <div class="text-muted text-truncate" style="font-size: 0.75rem;">
                                                Sisa akses: {{ $sisaHari }}
                                            </div>
                                        </div>
                                    </div>
                                    <a href="{{ $bReadUrl }}"
                                        class="btn btn-sm bg-white border rounded-3 px-3 py-1 fw-semibold text-dark text-nowrap">
                                        Lihat Buku
                                    </a>
                                </div>
                            @empty
                                <div class="text-center py-5 text-muted small">
                                    Belum ada buku pembelajaran yang diberikan oleh WRM atau AA.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Riwayat Assign Tugas kepada Murid --}}
                <div class="col-12 col-lg-6">
                    <div class="td-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h5 class="fw-bold text-dark fs-6 mb-0">Riwayat Assign Tugas kepada Murid</h5>
                            <a href="{{ $assignBukuUrl }}" class="small fw-semibold text-decoration-none"
                                style="color: #120D54;">
                                Lihat Semua →
                            </a>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 td-table">
                                <thead class="small text-muted" style="background-color: #F6F7F9;">
                                    <tr>
                                        <th class="py-2">Nama Murid</th>
                                        <th class="py-2">Buku / Tugas</th>
                                        <th class="py-2">Tanggal Diberikan</th>
                                        <th class="py-2">Batas Akses</th>
                                        <th class="py-2 text-end">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($studentAssignments->take(6) as $sa)
                                        @php
                                            $saExp = $sa->expires_at ? Carbon::parse($sa->expires_at) : null;
                                            $isDone = $saExp && $saExp->isPast();
                                        @endphp
                                        <tr>
                                            <td class="py-2 fw-semibold text-dark">{{ $sa->student_name }}</td>
                                            <td class="py-2 text-muted">{{ $sa->book_title }}</td>
                                            <td class="py-2 text-muted">
                                                {{ Carbon::parse($sa->created_at)->timezone('Asia/Jakarta')->format('d M Y') }}
                                            </td>
                                            <td class="py-2 text-muted">
                                                {{ $saExp ? $saExp->timezone('Asia/Jakarta')->format('d M Y') : '-' }}
                                            </td>
                                            <td class="py-2 text-end">
                                                @if ($isDone)
                                                    <span
                                                        class="badge rounded-pill bg-light text-secondary border fw-semibold"
                                                        style="font-size: 0.7rem;">Selesai</span>
                                                @else
                                                    <span
                                                        class="badge rounded-pill bg-success-subtle text-success border border-success-subtle fw-semibold"
                                                        style="font-size: 0.7rem;">Aktif</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted small">
                                                Belum ada riwayat pemberian akses buku kepada murid.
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

    <script>
        window.TD_SCHEDULES = @json($schedulesPayload);
        window.TD_WEEKLY_SCHEDULES = @json($weeklySchedules);
        window.TD_HOLIDAYS = @json($holidayMap);
    </script>
    @vite('resources/js/teacher-dashboard.js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const holidays = window.TD_HOLIDAYS || {};
            const grid = document.getElementById('tdCalendarGrid');
            const monthLabel = document.getElementById('tdCalMonthLabel');
            const sessionContainer = document.getElementById('tdSessionListContainer');
            const sessionBadge = document.getElementById('tdDetailSessionBadge');

            const monthMapId = {
                'januari': 0, 'january': 0,
                'februari': 1, 'february': 1,
                'maret': 2, 'march': 2,
                'april': 3,
                'mei': 4, 'may': 4,
                'juni': 5, 'june': 5,
                'juli': 6, 'july': 6,
                'agustus': 7, 'august': 7,
                'september': 8,
                'oktober': 9, 'october': 9,
                'november': 10,
                'desember': 11, 'december': 11
            };

            function getCurrentYearMonth() {
                const txt = (monthLabel?.textContent || '').trim().toLowerCase();
                const yearMatch = txt.match(/\b(20\d{2})\b/);
                const year = yearMatch ? parseInt(yearMatch[1], 10) : new Date().getFullYear();
                let month = new Date().getMonth();
                for (const [name, idx] of Object.entries(monthMapId)) {
                    if (txt.includes(name)) {
                        month = idx;
                        break;
                    }
                }
                return { year, month };
            }

            function pad2(n) {
                return String(n).padStart(2, '0');
            }

            function markHolidayCells() {
                if (!grid) return;
                const { year, month } = getCurrentYearMonth();

                grid.querySelectorAll('button, .td-cal-day, [data-date]').forEach((el) => {
                    let dateStr = el.dataset.date || '';

                    if (!dateStr) {
                        const numText = (el.textContent || '').replace(/[^\d]/g, '').trim();
                        const dayNum = parseInt(numText, 10);
                        if (!dayNum || dayNum < 1 || dayNum > 31) return;
                        dateStr = `${year}-${pad2(month + 1)}-${pad2(dayNum)}`;
                    }

                    const holidayTitle = holidays[dateStr];
                    if (holidayTitle) {
                        el.classList.add('is-holiday');
                        el.title = `LIBUR: ${holidayTitle}`;
                        el.style.setProperty('background-color', '#fee2e2', 'important');
                        el.style.setProperty('border', '1.5px solid #fca5a5', 'important');
                        el.style.setProperty('color', '#dc2626', 'important');
                        el.style.setProperty('font-weight', '700', 'important');
                        el.style.setProperty('width', '38px', 'important');
                        el.style.setProperty('height', '38px', 'important');
                        el.style.setProperty('aspect-ratio', '1 / 1', 'important');
                        el.style.setProperty('padding', '0', 'important');
                        el.style.setProperty('margin', '0 auto', 'important');
                        el.style.setProperty('border-radius', '50%', 'important');
                        el.style.setProperty('display', 'inline-flex', 'important');
                        el.style.setProperty('align-items', 'center', 'important');
                        el.style.setProperty('justify-content', 'center', 'important');
                        el.style.setProperty('justify-self', 'center', 'important');
                        el.style.setProperty('align-self', 'center', 'important');
                        el.dataset.holidayDate = dateStr;
                        el.dataset.holidayTitle = holidayTitle;
                    }
                });
            }

            if (grid) {
                grid.addEventListener('click', (e) => {
                    const target = e.target.closest('[data-holiday-date], .is-holiday');
                    if (target && target.dataset.holidayTitle && sessionContainer) {
                        setTimeout(() => {
                            if (sessionBadge) {
                                sessionBadge.textContent = 'LIBUR';
                                sessionBadge.style.backgroundColor = '#fee2e2';
                                sessionBadge.style.color = '#dc2626';
                            }
                            sessionContainer.innerHTML = `
                                <div class="td-holiday-alert-box">
                                    <div class="fw-bold"><i class="bi bi-calendar-x me-1"></i> HARI LIBUR NASIONAL</div>
                                    <div class="small mt-1">${target.dataset.holidayTitle}</div>
                                </div>
                            `;
                        }, 30);
                    }
                });

                const observer = new MutationObserver(() => markHolidayCells());
                observer.observe(grid, { childList: true, subtree: true });
            }

            markHolidayCells();
        });
    </script>
@endsection
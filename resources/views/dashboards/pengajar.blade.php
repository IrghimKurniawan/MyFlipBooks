@extends('layouts.lms')
@section('title', 'Dashboard Pengajar')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/teacher-dashboard.css') }}">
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
                $schedulesPayload[$dKey][] = $item;
            } elseif ($r->day_of_week !== null) {
                $weeklySchedules[(int) $r->day_of_week][] = $item;
            }
        }
    } else {
        // Fallback sampel jadwal realistis sebelum migrasi teaching_schedules dijalankan
        $sampleBook1 = $assignedBooksQuery->first()->title ?? 'Modul Pembelajaran 1';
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

    // Gabungkan jadwal tambahan yang disimpan di session jika belum ada tabel teaching_schedules
    foreach (session('pengajar_schedules_' . $tId, []) as $s) {
        if (!empty($s['schedule_date'])) {
            $dKey = Carbon::parse($s['schedule_date'])->format('Y-m-d');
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
                                WRM &amp; AA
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

            {{-- 3. KALENDER JADWAL MENGAJAR & DETAIL JADWAL PER JAM --}}
            <div class="row g-4 mb-4">
                {{-- Kalender --}}
                <div class="col-12 col-lg-7">
                    <div class="td-card p-4 h-100">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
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

                        <div id="tdCalendarGrid" class="td-cal-grid"></div>
                    </div>
                </div>

                {{-- Detail Jadwal Per Jam --}}
                <div class="col-12 col-lg-5">
                    <div class="td-card p-4 h-100">
                        <h5 class="fw-bold text-dark fs-6 mb-2">Detail Jadwal Per Jam</h5>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-calendar-event" style="color: #120D54;"></i>
                            <span id="tdDetailDateLabel" class="fw-semibold small text-dark"></span>
                            <span id="tdDetailSessionBadge" class="badge rounded-pill fw-semibold"
                                style="background-color: #EEF0FA; color: #120D54; font-size: 0.7rem;">
                                0 Sesi
                            </span>
                        </div>

                        <div id="tdSessionListContainer" class="d-flex flex-column gap-2"></div>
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
                                Lihat Semua &rarr;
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
    </script>
    @vite('resources/js/teacher-dashboard.js')
@endsection

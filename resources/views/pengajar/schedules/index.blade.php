@extends('layouts.lms')
@section('title', 'Jadwal Mengajar')

@php
    $hourHeight = 56; // px per jam (07:00 - 20:00)
    $startHour = 7;
    $gridStartMinutes = $startHour * 60;
    $totalGridHeight = count($hours) * $hourHeight;

    $themeMap = [
        'blue' => ['bg' => '#1A73E8', 'border' => '#1558B0', 'text' => '#FFFFFF'],
        'emerald' => ['bg' => '#0B8043', 'border' => '#086132', 'text' => '#FFFFFF'],
        'amber' => ['bg' => '#E37400', 'border' => '#B25A00', 'text' => '#FFFFFF'],
        'rose' => ['bg' => '#D93025', 'border' => '#A52118', 'text' => '#FFFFFF'],
        'indigo' => ['bg' => '#3F51B5', 'border' => '#2E3C8B', 'text' => '#FFFFFF'],
    ];

    $nowTopPx = (($nowMinutesWib - $gridStartMinutes) / 60) * $hourHeight;
    $showNowLine = $nowMinutesWib >= $gridStartMinutes && $nowMinutesWib <= (21 * 60);
@endphp

@section('content')
<style>
    .gcal-shell {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    .gcal-topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 18px;
        background: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
    }
    .gcal-body {
        display: grid;
        grid-template-columns: 265px 1fr;
        min-height: 680px;
    }
    @media (max-width: 992px) {
        .gcal-body {
            grid-template-columns: 1fr;
        }
        .gcal-left-pane {
            border-right: 0 !important;
            border-bottom: 1px solid #E2E8F0;
        }
    }
    .gcal-left-pane {
        padding: 16px;
        border-right: 1px solid #E2E8F0;
        background: #FFFFFF;
    }
    .gcal-create-btn {
        background: #FFFFFF;
        border: 1px solid #DADCE0;
        border-radius: 16px;
        padding: 10px 18px;
        font-weight: 600;
        font-size: 0.88rem;
        color: #1F2937;
        box-shadow: 0 1px 3px rgba(60, 64, 67, 0.16);
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }
    .gcal-create-btn:hover {
        background: #F8FAFC;
        box-shadow: 0 2px 6px rgba(60, 64, 67, 0.2);
    }
    .gcal-week-scroll {
        overflow-x: auto;
    }
    .gcal-week-inner {
        min-width: 760px;
    }
    .gcal-days-header {
        display: grid;
        grid-template-columns: 64px repeat(7, 1fr);
        border-bottom: 1px solid #E2E8F0;
        background: #FFFFFF;
        position: sticky;
        top: 0;
        z-index: 15;
    }
    .gcal-tz-label {
        font-size: 0.68rem;
        color: #64748B;
        display: flex;
        align-items: flex-end;
        justify-content: flex-end;
        padding: 0 8px 6px 0;
    }
    .gcal-day-head {
        text-align: center;
        padding: 8px 4px;
        border-left: 1px solid #F1F5F9;
    }
    .gcal-day-name {
        font-size: 0.68rem;
        font-weight: 600;
        color: #64748B;
        letter-spacing: 0.04em;
    }
    .gcal-day-num {
        width: 34px;
        height: 34px;
        line-height: 34px;
        border-radius: 999px;
        margin: 2px auto 0;
        font-size: 1.15rem;
        font-weight: 500;
        color: #1F2937;
    }
    .gcal-day-num.is-today {
        background: #1A73E8;
        color: #FFFFFF;
        font-weight: 700;
    }
    .gcal-grid-wrap {
        display: grid;
        grid-template-columns: 64px repeat(7, 1fr);
        position: relative;
        height: {{ $totalGridHeight }}px;
        background: #FFFFFF;
    }
    .gcal-time-col {
        position: relative;
        border-right: 1px solid #E2E8F0;
    }
    .gcal-hour-label {
        position: absolute;
        right: 8px;
        transform: translateY(-50%);
        font-size: 0.68rem;
        color: #64748B;
        user-select: none;
    }
    .gcal-day-col {
        position: relative;
        border-left: 1px solid #F1F5F9;
        height: 100%;
        cursor: pointer;
    }
    .gcal-hour-line {
        position: absolute;
        left: 0;
        right: 0;
        border-top: 1px solid #F1F5F9;
        height: {{ $hourHeight }}px;
        pointer-events: none;
    }
    .gcal-now-line {
        position: absolute;
        left: 0;
        right: 0;
        height: 2px;
        background: #EA4335;
        z-index: 12;
        pointer-events: none;
    }
    .gcal-now-dot {
        position: absolute;
        left: -5px;
        top: -4px;
        width: 10px;
        height: 10px;
        border-radius: 999px;
        background: #EA4335;
    }
    .gcal-event-block {
        position: absolute;
        left: 3px;
        right: 3px;
        border-radius: 6px;
        padding: 4px 7px;
        font-size: 0.72rem;
        line-height: 1.25;
        overflow: hidden;
        z-index: 8;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.14);
    }
    .gcal-mini-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 2px;
        text-align: center;
        font-size: 0.72rem;
    }
    .gcal-mini-day {
        padding: 4px 0;
        border-radius: 999px;
        color: #334155;
        text-decoration: none;
    }
    .gcal-mini-day:hover {
        background: #EFF6FF;
    }
    .gcal-mini-day.is-today {
        background: #1A73E8;
        color: #FFFFFF;
        font-weight: 700;
    }
</style>

<div class="py-2">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="fw-bold text-dark mb-0">Kalender &amp; Pemberian Jadwal Mengajar</h4>
            <p class="text-muted small mb-0">Atur jadwal mengajar mingguan per jam dan lihat sesi aktif per hari.</p>
        </div>
        <a href="{{ route('pengajar.dashboard', [], false) }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3">
            &larr; Kembali ke Dashboard
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger rounded-3 small mb-3">
            @foreach ($errors->all() as $err)
                <div>{{ $err }}</div>
            @endforeach
        </div>
    @endif

    <div class="gcal-shell">
        <div class="gcal-topbar">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="fw-bold text-dark fs-6 me-2">
                    <i class="bi bi-calendar3 text-primary me-1"></i> Calendar
                </span>
                <a href="{{ route('pengajar.schedules.index', ['week' => $todayWeekParam], false) }}" class="btn btn-sm btn-white bg-white border rounded-3 px-3 fw-semibold text-dark">
                    Today
                </a>
                <div class="d-flex align-items-center gap-1">
                    <a href="{{ route('pengajar.schedules.index', ['week' => $prevWeekParam], false) }}" class="btn btn-sm btn-white bg-white border rounded-circle px-2 py-1 text-dark" title="Minggu Sebelumnya">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <a href="{{ route('pengajar.schedules.index', ['week' => $nextWeekParam], false) }}" class="btn btn-sm btn-white bg-white border rounded-circle px-2 py-1 text-dark" title="Minggu Berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
                <span class="fw-semibold text-dark ms-1">{{ $monthTitle }}</span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-dark border px-3 py-2">Week · WIB</span>
                <button type="button" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold text-white" data-bs-toggle="modal" data-bs-target="#createScheduleModal">
                    <i class="bi bi-plus-lg me-1"></i> Buat Jadwal
                </button>
            </div>
        </div>

        <div class="gcal-body">
            {{-- Sidebar Kiri: Tombol Create + Mini Kalender + Form Cepat --}}
            <div class="gcal-left-pane">
                <button type="button" class="gcal-create-btn w-100 justify-content-center mb-3" data-bs-toggle="modal" data-bs-target="#createScheduleModal">
                    <i class="bi bi-plus-lg text-primary fs-5"></i>
                    <span>Create Jadwal</span>
                </button>

                <div class="mb-3">
                    <div class="fw-bold small text-dark mb-2">{{ $monthTitle }}</div>
                    <div class="gcal-mini-grid text-muted fw-semibold mb-1">
                        <span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span>
                    </div>
                    <div class="gcal-mini-grid" id="gcalMiniCalendar" data-year="{{ $weekStart->year }}" data-month="{{ $weekStart->month - 1 }}" data-today="{{ $todayDateWib }}"></div>
                </div>

                <hr class="my-3">

                <div class="fw-bold small text-dark mb-2">Tambah Jadwal Cepat</div>
                <form action="{{ route('pengajar.schedules.store', [], false) }}" method="POST" class="d-flex flex-column gap-2">
                    @csrf
                    <div>
                        <label class="form-label small mb-1">Tanggal</label>
                        <input type="date" name="schedule_date" id="quickScheduleDate" class="form-control form-control-sm rounded-3" value="{{ $todayDateWib }}" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small mb-1">Mulai</label>
                            <input type="time" name="start_time" id="quickStartTime" class="form-control form-control-sm rounded-3" value="09:00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small mb-1">Selesai</label>
                            <input type="time" name="end_time" id="quickEndTime" class="form-control form-control-sm rounded-3" value="10:30" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label small mb-1">Nama Kelas / Sesi</label>
                        <input type="text" name="class_name" class="form-control form-control-sm rounded-3" placeholder="Contoh: Kelas Percakapan" required>
                    </div>
                    <div>
                        <label class="form-label small mb-1">Buku / Materi</label>
                        <input type="text" name="book_title" list="assignedBookOptions" class="form-control form-control-sm rounded-3" placeholder="Pilih atau ketik buku">
                        <datalist id="assignedBookOptions">
                            @foreach ($assignedBooks as $b)
                                <option value="{{ $b->title }}">
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="form-label small mb-1">Jumlah Murid</label>
                        <input type="number" name="student_count" class="form-control form-control-sm rounded-3" value="{{ max(1, $assignedStudents->count()) }}" min="1" max="200">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm rounded-3 fw-semibold text-white mt-1">
                        Simpan Jadwal
                    </button>
                </form>
            </div>

            {{-- Grid Mingguan Per Jam --}}
            <div class="gcal-week-scroll">
                <div class="gcal-week-inner">
                    <div class="gcal-days-header">
                        <div class="gcal-tz-label">WIB</div>
                        @foreach ($weekDays as $day)
                            <div class="gcal-day-head">
                                <div class="gcal-day-name">{{ $day['day_short'] }}</div>
                                <div class="gcal-day-num {{ $day['is_today'] ? 'is-today' : '' }}">
                                    {{ $day['day_num'] }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="gcal-grid-wrap">
                        <div class="gcal-time-col">
                            @foreach ($hours as $idx => $hr)
                                @if ($idx > 0)
                                    <div class="gcal-hour-label" style="top: {{ $idx * $hourHeight }}px;">
                                        {{ sprintf('%02d:00', $hr) }}
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        @foreach ($weekDays as $day)
                            <div class="gcal-day-col" data-date="{{ $day['date'] }}" title="Klik untuk tambah jadwal pada {{ $day['date'] }}">
                                @foreach ($hours as $idx => $hr)
                                    <div class="gcal-hour-line" style="top: {{ $idx * $hourHeight }}px;"></div>
                                @endforeach

                                @if ($showNowLine && $day['date'] === $todayDateWib)
                                    <div class="gcal-now-line" style="top: {{ $nowTopPx }}px;">
                                        <span class="gcal-now-dot"></span>
                                    </div>
                                @endif

                                @foreach ($events as $ev)
                                    @php
                                        $matchesDate = !empty($ev['schedule_date']) && $ev['schedule_date'] === $day['date'];
                                        $matchesDow = empty($ev['schedule_date']) && isset($ev['day_of_week']) && (int) $ev['day_of_week'] === $day['day_of_week'];
                                    @endphp
                                    @if ($matchesDate || $matchesDow)
                                        @php
                                            $topPx = max(0, (($ev['start_minutes'] - $gridStartMinutes) / 60) * $hourHeight);
                                            $durMins = max(25, $ev['end_minutes'] - $ev['start_minutes']);
                                            $heightPx = max(24, ($durMins / 60) * $hourHeight);
                                            $th = $themeMap[$ev['color_theme']] ?? $themeMap['blue'];
                                        @endphp
                                        <div
                                            class="gcal-event-block"
                                            style="top: {{ $topPx }}px; height: {{ $heightPx }}px; background: {{ $th['bg'] }}; border-left: 3px solid {{ $th['border'] }}; color: {{ $th['text'] }};"
                                            onclick="event.stopPropagation();"
                                        >
                                            <div class="d-flex align-items-start justify-content-between gap-1">
                                                <div class="fw-bold text-truncate">{{ $ev['class_name'] }}</div>
                                                @if (!empty($ev['id']))
                                                    <form action="{{ route('pengajar.schedules.destroy', ['scheduleId' => $ev['id']], false) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus jadwal ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-link p-0 text-white opacity-75" style="font-size: 0.72rem; line-height: 1;" title="Hapus">
                                                            <i class="bi bi-x-lg"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                            <div class="text-truncate" style="font-size: 0.67rem; opacity: 0.92;">
                                                {{ $ev['start_time'] }} - {{ $ev['end_time'] }} · {{ $ev['book_title'] }}
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Buat Jadwal --}}
<div class="modal fade" id="createScheduleModal" tabindex="-1" aria-labelledby="createScheduleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('pengajar.schedules.store', [], false) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom-0 pb-1">
                    <h5 class="modal-title fw-bold fs-6 text-dark" id="createScheduleModalLabel">Buat Jadwal Mengajar Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label small fw-semibold">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="schedule_date" id="modalScheduleDate" class="form-control rounded-3" value="{{ $todayDateWib }}" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
                            <input type="time" name="start_time" id="modalStartTime" class="form-control rounded-3" value="09:00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
                            <input type="time" name="end_time" id="modalEndTime" class="form-control rounded-3" value="10:30" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Nama Kelas / Sesi <span class="text-danger">*</span></label>
                        <input type="text" name="class_name" class="form-control rounded-3" placeholder="Contoh: Kelas Bahasa Korea Batch 2" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Topik / Materi</label>
                        <input type="text" name="topic" class="form-control rounded-3" placeholder="Contoh: Bab 3 - Percakapan">
                    </div>
                    <div class="row g-2">
                        <div class="col-8">
                            <label class="form-label small fw-semibold">Buku Pembelajaran</label>
                            <input type="text" name="book_title" list="assignedBookOptions" class="form-control rounded-3" placeholder="Pilih atau ketik judul buku">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Jml Murid</label>
                            <input type="number" name="student_count" class="form-control rounded-3" value="{{ max(1, $assignedStudents->count()) }}" min="1" max="200">
                        </div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Warna Blok Jadwal</label>
                        <select name="color_theme" class="form-select rounded-3">
                            <option value="blue">Biru (Standar)</option>
                            <option value="emerald">Hijau</option>
                            <option value="indigo">Indigo</option>
                            <option value="amber">Oranye</option>
                            <option value="rose">Merah</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light border rounded-3 btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 btn-sm px-3 fw-semibold text-white">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @vite('resources/js/teacher-schedule-calendar.js')
@endpush

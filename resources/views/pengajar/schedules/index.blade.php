@extends('layouts.lms')
@section('title', 'Kalender & Jadwal Mengajar')

@push('styles')
<style>
    .teacher-cal-wrapper {
        display: flex;
        gap: 16px;
        align-items: flex-start;
    }
    .teacher-cal-sidebar {
        width: 245px;
        flex-shrink: 0;
    }
    .teacher-cal-main {
        flex: 1 1 auto;
        min-width: 0;
        overflow-x: auto;
    }

    /* Mini Calendar */
    .mini-cal-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 4px;
        text-align: center;
    }
    .mini-cal-head {
        font-size: 0.68rem;
        font-weight: 700;
        color: #94a3b8;
        padding: 4px 0;
    }
    .mini-cal-day {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 28px;
        font-size: 0.78rem;
        border-radius: 50%;
        text-decoration: none;
        color: #334155;
        font-weight: 500;
        transition: background-color .15s ease, color .15s ease;
    }
    .mini-cal-day:hover {
        background-color: #eef2ff;
        color: #1d4ed8;
    }
    .mini-cal-day.is-outside {
        color: #cbd5e1;
    }
    .mini-cal-day.is-today {
        background-color: #2563eb !important;
        color: #ffffff !important;
        font-weight: 700;
    }
    .mini-cal-day.is-holiday {
        color: #dc2626 !important;
        font-weight: 700 !important;
        background-color: #fee2e2 !important;
        border: 1px solid #fca5a5 !important;
    }
    .mini-cal-day.is-today.is-holiday {
        background-color: #dc2626 !important;
        color: #ffffff !important;
    }

    /* Weekly Calendar Grid */
    .cal-grid-table {
        min-width: 820px;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        background: #ffffff;
    }
    .cal-grid-header {
        display: grid;
        grid-template-columns: 60px repeat(7, 1fr);
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .cal-time-head {
        border-right: 1px solid #e2e8f0;
    }
    .cal-day-header {
        text-align: center;
        padding: 10px 6px;
        border-right: 1px solid #e2e8f0;
    }
    .cal-day-header:last-child {
        border-right: none;
    }
    .cal-day-header .day-name {
        font-size: 0.72rem;
        font-weight: 600;
        color: #64748b;
        letter-spacing: 0.4px;
    }
    .cal-day-header .day-num {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        margin-top: 2px;
        font-size: 0.92rem;
        font-weight: 700;
        color: #0f172a;
        border-radius: 50%;
    }
    .cal-day-header.is-today .day-num {
        background-color: #2563eb;
        color: #ffffff;
    }

    /* Header Hari Libur */
    .cal-day-header.is-holiday {
        background-color: #fef2f2 !important;
        border-bottom: 2px solid #ef4444 !important;
    }
    .cal-day-header.is-holiday .day-name,
    .cal-day-header.is-holiday .day-num {
        color: #dc2626 !important;
        font-weight: 800 !important;
    }
    .cal-day-header.is-today.is-holiday .day-num {
        background-color: #dc2626 !important;
        color: #ffffff !important;
    }
    .holiday-badge {
        display: inline-block;
        margin-top: 2px;
        padding: 1px 7px;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 0.5px;
        color: #ffffff !important;
        background-color: #dc2626 !important;
        border-radius: 999px;
    }

    /* Body Grid */
    .cal-grid-body {
        display: grid;
        grid-template-columns: 60px repeat(7, 1fr);
        position: relative;
    }
    .cal-time-col {
        border-right: 1px solid #e2e8f0;
        background: #ffffff;
    }
    .cal-time-slot {
        height: 60px;
        padding: 4px 8px 0 0;
        text-align: right;
        font-size: 0.72rem;
        color: #94a3b8;
        font-weight: 500;
        border-bottom: 1px solid #f1f5f9;
        box-sizing: border-box;
    }
    .cal-day-col {
        position: relative;
        border-right: 1px solid #e2e8f0;
        background: #ffffff;
    }
    .cal-day-col:last-child {
        border-right: none;
    }
    .cal-hour-cell {
        height: 60px;
        border-bottom: 1px solid #f1f5f9;
        box-sizing: border-box;
    }

    /* BLOCK KOLOM JAM HARI LIBUR */
    .cal-day-col.is-holiday {
        background-color: #fef2f2 !important;
        background-image: repeating-linear-gradient(
            -45deg,
            rgba(239, 68, 68, 0.14),
            rgba(239, 68, 68, 0.14) 10px,
            rgba(254, 242, 242, 0.75) 10px,
            rgba(254, 242, 242, 0.75) 20px
        ) !important;
        border-left: 1px solid #fecaca !important;
        border-right: 1px solid #fecaca !important;
    }
    .cal-day-col.is-holiday .cal-hour-cell {
        border-bottom-color: rgba(239, 68, 68, 0.15) !important;
        background: transparent !important;
    }
    .holiday-col-overlay {
        position: sticky;
        top: 16px;
        z-index: 4;
        margin: 12px 6px;
        padding: 10px 8px;
        text-align: center;
        background: rgba(254, 226, 226, 0.96);
        border: 1.5px dashed #ef4444;
        border-radius: 10px;
        color: #b91c1c;
        pointer-events: none;
        box-shadow: 0 2px 6px rgba(220, 38, 38, 0.08);
    }
    .holiday-col-overlay .holiday-label-title {
        font-size: 0.74rem;
        font-weight: 800;
        letter-spacing: 0.4px;
    }
    .holiday-col-overlay .holiday-label-desc {
        font-size: 0.7rem;
        font-weight: 500;
        margin-top: 3px;
        line-height: 1.3;
    }

    /* Event Cards */
    .cal-event-card {
        position: absolute;
        left: 4px;
        right: 4px;
        border-radius: 8px;
        padding: 4px 6px;
        color: #ffffff;
        font-size: 0.7rem;
        line-height: 1.2;
        overflow: hidden;
        z-index: 2;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.12);
    }
    .cal-event-card.theme-emerald { background-color: #15803d; }
    .cal-event-card.theme-blue    { background-color: #2563eb; }
    .cal-event-card.theme-rose    { background-color: #dc2626; }
    .cal-event-card.theme-amber   { background-color: #d97706; }
    .cal-event-card.theme-indigo  { background-color: #4f46e5; }
    .cal-event-del {
        background: transparent;
        border: none;
        color: rgba(255, 255, 255, 0.8);
        padding: 0 2px;
        line-height: 1;
        font-size: 0.8rem;
        cursor: pointer;
    }
    .cal-event-del:hover {
        color: #ffffff;
    }

    /* Current Time Line */
    .cal-now-line {
        position: absolute;
        left: 0;
        right: 0;
        height: 2px;
        background-color: #ef4444;
        z-index: 5;
        pointer-events: none;
    }
    .cal-now-line::before {
        content: '';
        position: absolute;
        left: -4px;
        top: -4px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background-color: #ef4444;
    }

    @media (max-width: 991.98px) {
        .teacher-cal-wrapper {
            flex-direction: column;
        }
        .teacher-cal-sidebar {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')
@php
    $firstHour = $hours[0] ?? 7;
    $pxPerHour = 60;
    $totalGridHeight = count($hours) * $pxPerHour;

    $calMonthStart = $weekStart->copy()->startOfMonth();
    $calMonthEnd   = $weekStart->copy()->endOfMonth();
    $miniGridStart = $calMonthStart->copy()->startOfWeek(\Illuminate\Support\Carbon::SUNDAY);
    $miniGridEnd   = $calMonthEnd->copy()->endOfWeek(\Illuminate\Support\Carbon::SATURDAY);
@endphp

<div class="py-3">
    {{-- Header Top --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="fw-bold text-dark mb-0">Kalender & Pemberian Jadwal Mengajar</h4>
            <p class="text-muted small mb-0">Atur jadwal mengajar mingguan per jam dan lihat hari libur akademik.</p>
        </div>
        <a href="{{ route('pengajar.dashboard', [], false) }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3">
            ← Kembali ke Dashboard
        </a>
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

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-3">
            {{-- Toolbar Kalender --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="fw-bold text-dark me-1">
                        <i class="bi bi-calendar3 me-1"></i> Calendar
                    </span>
                    <a href="{{ route('pengajar.schedules.index', ['week' => $todayWeekParam], false) }}"
                       class="btn btn-sm btn-outline-secondary rounded-3 px-3">
                        Today
                    </a>
                    <div class="btn-group btn-group-sm">
                        <a href="{{ route('pengajar.schedules.index', ['week' => $prevWeekParam], false) }}"
                           class="btn btn-outline-secondary" title="Minggu Sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                        <a href="{{ route('pengajar.schedules.index', ['week' => $nextWeekParam], false) }}"
                           class="btn btn-outline-secondary" title="Minggu Berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </div>
                    <h5 class="fw-bold fs-6 text-dark mb-0 ms-2">{{ $monthTitle }}</h5>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-pill bg-light text-dark border fw-semibold px-3 py-2">
                        Minggu Ini: {{ rtrim(rtrim(number_format($totalSessionsWeek ?? 0, 2, '.', ''), '0'), '.') ?: '0' }} Sesi
                    </span>
                </div>
            </div>

            {{-- Layout Sidebar Kiri + Grid Mingguan --}}
            <div class="teacher-cal-wrapper">
                {{-- Sidebar Kiri: Hanya Tombol Create & Mini Calendar --}}
                <div class="teacher-cal-sidebar">
                    <button type="button"
                            class="btn btn-light border rounded-pill w-100 py-2 mb-3 fw-semibold shadow-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#createScheduleModal">
                        <i class="bi bi-plus-lg me-1"></i> Create Jadwal
                    </button>

                    <div class="border rounded-4 p-3 bg-white">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-bold small text-dark">{{ $monthTitle }}</span>
                            <div class="d-flex gap-1">
                                <a href="{{ route('pengajar.schedules.index', ['week' => $prevWeekParam], false) }}" class="text-secondary small px-1">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                                <a href="{{ route('pengajar.schedules.index', ['week' => $nextWeekParam], false) }}" class="text-secondary small px-1">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </div>
                        </div>

                        <div class="mini-cal-grid mb-1">
                            @foreach (['S','M','T','W','T','F','S'] as $dh)
                                <div class="mini-cal-head">{{ $dh }}</div>
                            @endforeach
                        </div>

                        <div class="mini-cal-grid">
                            @php
                                $cursor = $miniGridStart->copy();
                            @endphp
                            @while ($cursor->lte($miniGridEnd))
                                @php
                                    $cDate = $cursor->format('Y-m-d');
                                    $isOutside = $cursor->month !== $weekStart->month;
                                    $isMiniToday = $cDate === $todayDateWib;
                                    $isMiniHoliday = isset($holidayMap[$cDate]);
                                    $miniWeekLink = $cursor->copy()->startOfWeek(\Illuminate\Support\Carbon::SUNDAY)->format('Y-m-d');
                                @endphp
                                <a href="{{ route('pengajar.schedules.index', ['week' => $miniWeekLink], false) }}"
                                   class="mini-cal-day {{ $isOutside ? 'is-outside' : '' }} {{ $isMiniToday ? 'is-today' : '' }} {{ $isMiniHoliday ? 'is-holiday' : '' }}"
                                   @if ($isMiniHoliday)
                                       title="LIBUR: {{ $holidayMap[$cDate] }}"
                                       style="color: #dc2626 !important; font-weight: 700 !important;"
                                   @endif>
                                    {{ $cursor->day }}
                                </a>
                                @php $cursor->addDay(); @endphp
                            @endwhile
                        </div>

                        {{-- Legenda Libur --}}
                        <div class="mt-3 pt-2 border-top small text-muted d-flex flex-column gap-1">
                            <div class="d-flex align-items-center gap-2">
                                <span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#fee2e2;border:1px solid #ef4444;"></span>
                                <span class="text-danger fw-semibold">Hari Libur Nasional</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Grid Kalender Mingguan --}}
                <div class="teacher-cal-main">
                    <div class="cal-grid-table">
                        {{-- Header Hari --}}
                        <div class="cal-grid-header">
                            <div class="cal-time-head"></div>
                            @foreach ($weekDays as $wd)
                                @php
                                    $isHol = ! empty($wd['is_holiday']);
                                @endphp
                                <div class="cal-day-header {{ $wd['is_today'] ? 'is-today' : '' }} {{ $isHol ? 'is-holiday' : '' }}"
                                     @if ($isHol)
                                         title="LIBUR: {{ $wd['holiday_title'] }}"
                                         style="background-color: #fef2f2 !important;"
                                     @endif>
                                    <div class="day-name" @if ($isHol) style="color: #dc2626 !important;" @endif>
                                        {{ $wd['day_short'] }}
                                    </div>
                                    <div class="day-num" @if ($isHol && ! $wd['is_today']) style="color: #dc2626 !important;" @endif>
                                        {{ $wd['day_num'] }}
                                    </div>
                                    @if ($isHol)
                                        <div>
                                            <span class="holiday-badge">LIBUR</span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        {{-- Body Grid Jam --}}
                        <div class="cal-grid-body">
                            {{-- Kolom Jam --}}
                            <div class="cal-time-col">
                                @foreach ($hours as $h)
                                    <div class="cal-time-slot">{{ sprintf('%02d:00', $h) }}</div>
                                @endforeach
                            </div>

                            {{-- Kolom per Hari --}}
                            @foreach ($weekDays as $wd)
                                @php
                                    $isHol = ! empty($wd['is_holiday']);
                                    $colDate = $wd['date'];
                                    $colDow = (int) $wd['day_of_week'];

                                    $dayEvents = [];
                                    if (! $isHol) {
                                        foreach ($events as $ev) {
                                            $match = (! empty($ev['schedule_date']) && $ev['schedule_date'] === $colDate)
                                                || (empty($ev['schedule_date']) && isset($ev['day_of_week']) && (int) $ev['day_of_week'] === $colDow);
                                            if ($match) {
                                                $dayEvents[] = $ev;
                                            }
                                        }
                                    }
                                @endphp
                                <div class="cal-day-col {{ $isHol ? 'is-holiday' : '' }}"
                                     style="height: {{ $totalGridHeight }}px; @if ($isHol) background-color: #fef2f2 !important; background-image: repeating-linear-gradient(-45deg, rgba(239,68,68,0.14), rgba(239,68,68,0.14) 10px, rgba(254,242,242,0.75) 10px, rgba(254,242,242,0.75) 20px) !important; @endif">
                                    {{-- Slot Garis Per Jam --}}
                                    @foreach ($hours as $h)
                                        <div class="cal-hour-cell"></div>
                                    @endforeach

                                    {{-- Overlay Hari Libur --}}
                                    @if ($isHol)
                                        <div class="holiday-col-overlay">
                                            <div class="holiday-label-title">
                                                <i class="bi bi-calendar-x me-1"></i> HARI LIBUR
                                            </div>
                                            <div class="holiday-label-desc">
                                                {{ $wd['holiday_title'] ?? 'Libur Nasional' }}
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Garis Jam Sekarang (WIB) --}}
                                    @if ($wd['is_today'])
                                        @php
                                            $nowTop = (($nowMinutesWib - ($firstHour * 60)) / 60) * $pxPerHour;
                                        @endphp
                                        @if ($nowTop >= 0 && $nowTop <= $totalGridHeight)
                                            <div class="cal-now-line" style="top: {{ $nowTop }}px;"></div>
                                        @endif
                                    @endif

                                    {{-- Render Kartu Jadwal (Otomatis tersembunyi di hari libur) --}}
                                    @foreach ($dayEvents as $ev)
                                        @php
                                            $startMins = (int) ($ev['start_minutes'] ?? ($firstHour * 60));
                                            $endMins = (int) ($ev['end_minutes'] ?? ($startMins + 30));
                                            $topPx = max(0, (($startMins - ($firstHour * 60)) / 60) * $pxPerHour);
                                            $heightPx = max(28, (($endMins - $startMins) / 60) * $pxPerHour);
                                            $theme = $ev['color_theme'] ?? 'emerald';
                                        @endphp
                                        <div class="cal-event-card theme-{{ $theme }}"
                                             style="top: {{ $topPx }}px; height: {{ $heightPx }}px;"
                                             title="{{ $ev['class_name'] }} ({{ $ev['start_time'] }} - {{ $ev['end_time'] }})">
                                            <div class="d-flex justify-content-between align-items-start gap-1">
                                                <div class="fw-bold text-truncate">{{ $ev['class_name'] }}</div>
                                                @if (! empty($ev['id']))
                                                    <form action="{{ route('pengajar.schedules.destroy', $ev['id'], false) }}"
                                                          method="POST"
                                                          onsubmit="return confirm('Hapus jadwal ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="cal-event-del" title="Hapus">×</button>
                                                    </form>
                                                @endif
                                            </div>
                                            <div class="opacity-75 text-truncate" style="font-size: 0.65rem;">
                                                {{ $ev['start_time'] }} - {{ $ev['end_time'] }} · {{ $ev['book_title'] ?? '-' }}
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Buat Jadwal --}}
<div class="modal fade" id="createScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('pengajar.schedules.store', [], false) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom-0 pb-1">
                    <h5 class="modal-title fw-bold fs-6 text-dark">Buat Jadwal Mengajar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label small fw-semibold">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="schedule_date" class="form-control rounded-3" value="{{ $todayDateWib }}" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
                            <input type="time" name="start_time" class="form-control rounded-3" value="09:00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
                            <input type="time" name="end_time" class="form-control rounded-3" value="10:00" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Nama Kelas / Sesi <span class="text-danger">*</span></label>
                        <input type="text" name="class_name" class="form-control rounded-3" placeholder="contoh: kelas percakapan" required>
                    </div>
                    <div>
                        <label class="form-label small fw-semibold">Buku / Materi</label>
                        <input type="text" name="book_title" list="assignedBooksList" class="form-control rounded-3" placeholder="Pilih atau ketik buku">
                        <datalist id="assignedBooksList">
                            @foreach (($assignedBooks ?? collect()) as $b)
                                <option value="{{ $b->title }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Jumlah Murid</label>
                            <input type="number" name="student_count" class="form-control rounded-3" value="1" min="1" max="200">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tema Warna</label>
                            <select name="color_theme" class="form-select rounded-3">
                                <option value="emerald">Hijau (Reguler)</option>
                                <option value="blue">Biru (KOL)</option>
                                <option value="rose">Merah (PR)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light border rounded-3 btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 btn-sm px-3 fw-semibold">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
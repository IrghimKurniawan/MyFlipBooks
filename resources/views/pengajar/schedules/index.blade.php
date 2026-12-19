@extends('layouts.lms')
@section('title', 'Kalender Jadwal Mengajar')

@push('styles')
    <style>
        .kj-shell {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        /* Top Header Bar */
        .kj-topbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 12px 16px;
        }

        .kj-title-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .kj-nav-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 2px;
        }

        .kj-month-label {
            font-size: 1.05rem;
            font-weight: 800;
            color: #0f172a;
            min-width: 145px;
            text-align: center;
        }

        .kj-nav-btn {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #334155;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all .15s ease;
        }

        .kj-nav-btn:hover {
            background: #eef2ff;
            color: #1d4ed8;
            border-color: #c7d2fe;
        }

        /* Filter Pills */
        .kj-pill-group {
            display: inline-flex;
            align-items: center;
            background: #f1f5f9;
            padding: 3px;
            border-radius: 10px;
            gap: 2px;
        }

        .kj-pill-btn {
            border: none;
            background: transparent;
            color: #475569;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: all .15s ease;
            white-space: nowrap;
        }

        .kj-pill-btn.active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
        }

        /* Main 3-Column Layout */
        .kj-layout {
            display: flex;
            gap: 16px;
            align-items: flex-start;
        }

        /* Sidebar Kiri: Mini Calendar */
        .kj-left-sidebar {
            width: 245px;
            flex-shrink: 0;
        }

        .mini-cal-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            row-gap: 4px;
            column-gap: 0;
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
            height: 29px;
            font-size: 0.78rem;
            border-radius: 50%;
            text-decoration: none;
            color: #334155;
            font-weight: 500;
            cursor: pointer;
            border: none;
            background: transparent;
            transition: background-color .15s ease, color .15s ease;
            user-select: none;
        }

        .mini-cal-day:hover {
            background-color: #eef2ff;
            color: #1d4ed8;
        }

        .mini-cal-day.is-outside {
            color: #cbd5e1;
        }

        /* Highlight Rentang Aktif di Mini Calendar */
        .mini-cal-day.is-in-range {
            background-color: #dbeafe;
            color: #1e40af;
            border-radius: 0;
            font-weight: 600;
        }

        .mini-cal-day.is-range-start {
            background-color: #2563eb !important;
            color: #ffffff !important;
            border-radius: 50% 0 0 50% !important;
            font-weight: 700;
        }

        .mini-cal-day.is-range-end {
            background-color: #2563eb !important;
            color: #ffffff !important;
            border-radius: 0 50% 50% 0 !important;
            font-weight: 700;
        }

        .mini-cal-day.is-range-start.is-range-end {
            border-radius: 50% !important;
        }

        .mini-cal-day.is-today:not(.is-range-start):not(.is-range-end) {
            box-shadow: inset 0 0 0 1.5px #2563eb;
            color: #1d4ed8;
            font-weight: 700;
        }

        .mini-cal-day.is-holiday:not(.is-range-start):not(.is-range-end) {
            color: #dc2626 !important;
            font-weight: 700 !important;
            background-color: #fee2e2 !important;
        }

        .mini-cal-day.is-holiday.is-in-range {
            background-color: #fecaca !important;
            color: #b91c1c !important;
        }

        .mini-range-hint {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            padding: 8px 10px;
            font-size: 0.71rem;
            color: #475569;
        }

        /* Kolom Tengah: Grid Kalender */
        .kj-main-card {
            flex: 1 1 auto;
            min-width: 0;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            overflow: hidden;
        }

        .kj-main-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 12px 16px;
            border-bottom: 1px solid #e2e8f0;
            background: #ffffff;
        }

        .kj-range-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 0.74rem;
            font-weight: 700;
        }

        .kj-summary-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 5px 12px;
            font-size: 0.76rem;
            color: #475569;
            font-weight: 600;
        }

        /* Grid Table Fleksibel */
        .kj-grid-scroll {
            overflow-x: auto;
        }

        .kj-grid {
            width: 100%;
        }

        .kj-grid-header {
            display: grid;
            grid-template-columns: 58px repeat(var(--day-count, 7), minmax(135px, 1fr));
            border-bottom: 1px solid #e2e8f0;
            background: #ffffff;
        }

        .kj-time-head {
            border-right: 1px solid #e2e8f0;
        }

        .kj-day-head {
            text-align: center;
            padding: 10px 6px;
            border-right: 1px solid #e2e8f0;
            cursor: pointer;
            transition: background-color .15s ease, box-shadow .15s ease;
            user-select: none;
        }

        .kj-day-head:last-child {
            border-right: none;
        }

        .kj-day-head:hover {
            background: #f8fafc;
        }

        .kj-day-head.is-selected {
            background: #eef4ff;
            box-shadow: inset 0 0 0 2px #3b82f6;
            border-radius: 8px;
        }

        .kj-day-head.is-holiday {
            background: #fef2f2 !important;
            box-shadow: inset 0 -2px 0 #ef4444;
        }

        .kj-day-name {
            font-size: 0.84rem;
            font-weight: 700;
            color: #0f172a;
        }

        .kj-day-date-badge {
            display: inline-block;
            margin-top: 1px;
            font-size: 0.69rem;
            font-weight: 600;
            color: #2563eb;
            background: #eff6ff;
            padding: 1px 7px;
            border-radius: 999px;
        }

        .kj-day-head.is-holiday .kj-day-date-badge {
            color: #b91c1c;
            background: #fee2e2;
        }

        .kj-day-range {
            font-size: 0.67rem;
            color: #64748b;
            margin-top: 3px;
        }

        .kj-day-count {
            font-size: 0.67rem;
            font-weight: 600;
            color: #475569;
        }

        /* Body Grid Fleksibel */
        .kj-grid-body {
            display: grid;
            grid-template-columns: 58px repeat(var(--day-count, 7), minmax(135px, 1fr));
            position: relative;
        }

        .kj-time-col {
            border-right: 1px solid #e2e8f0;
            background: #fcfdff;
        }

        .kj-time-slot {
            height: 44px;
            padding: 4px 8px 0 0;
            text-align: right;
            font-size: 0.68rem;
            color: #64748b;
            font-weight: 600;
            border-bottom: 1px solid #f1f5f9;
            box-sizing: border-box;
        }

        .kj-time-slot.is-half {
            color: #94a3b8;
            font-weight: 500;
            border-bottom-style: dashed;
            border-bottom-color: #e2e8f0;
        }

        .kj-day-col {
            position: relative;
            border-right: 1px solid #e2e8f0;
            background: #ffffff;
        }

        .kj-day-col:last-child {
            border-right: none;
        }

        /* Overlay biru tipis untuk kolom Hari Ini */
        .kj-day-col.is-today-col {
            background-color: rgba(59, 130, 246, 0.06);
            box-shadow: inset 1.5px 0 0 rgba(59, 130, 246, 0.35), inset -1.5px 0 0 rgba(59, 130, 246, 0.35);
        }

        .kj-day-col.is-today-col .kj-hour-cell {
            border-bottom-color: rgba(59, 130, 246, 0.14);
        }

        .kj-day-col.is-today-col .kj-hour-cell.is-half {
            border-bottom-color: rgba(59, 130, 246, 0.22);
        }

        .kj-hour-cell {
            height: 44px;
            border-bottom: 1px solid #f1f5f9;
            box-sizing: border-box;
        }

        .kj-hour-cell.is-half {
            border-bottom-style: dashed;
            border-bottom-color: #e2e8f0;
        }

        .kj-day-col.is-holiday {
            background-color: #fef2f2 !important;
            background-image: repeating-linear-gradient(-45deg,
                    rgba(239, 68, 68, 0.09),
                    rgba(239, 68, 68, 0.09) 10px,
                    rgba(254, 242, 242, 0.7) 10px,
                    rgba(254, 242, 242, 0.7) 20px);
        }

        .kj-holiday-banner {
            position: sticky;
            top: 12px;
            margin: 12px 6px;
            padding: 8px 6px;
            text-align: center;
            border-radius: 8px;
            background: rgba(254, 226, 226, 0.96);
            border: 1.5px dashed #ef4444;
            color: #b91c1c;
            font-size: 0.7rem;
            font-weight: 700;
            pointer-events: none;
        }

        /* Mode Hari */
        .kj-grid.is-day-view {
            min-width: 100%;
        }

        .kj-grid.is-day-view .kj-grid-header,
        .kj-grid.is-day-view .kj-grid-body {
            grid-template-columns: 64px 1fr;
        }

        .kj-grid.is-day-view .kj-day-head:not(.is-day-active),
        .kj-grid.is-day-view .kj-day-col:not(.is-day-active) {
            display: none;
        }

        /* Mode Bulan */
        .kj-month-grid-wrap {
            display: none;
            padding: 12px;
        }

        .kj-month-grid-wrap.is-active {
            display: block;
        }

        .kj-month-weekdays {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 6px;
            margin-bottom: 6px;
            text-align: center;
            font-size: 0.74rem;
            font-weight: 700;
            color: #64748b;
        }

        .kj-month-cells {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 6px;
        }

        .kj-month-cell {
            min-height: 92px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 6px;
            background: #ffffff;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .kj-month-cell:hover {
            border-color: #93c5fd;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.08);
        }

        .kj-month-cell.is-outside {
            background: #f8fafc;
            opacity: 0.55;
        }

        .kj-month-cell.is-today {
            border-color: #2563eb;
            background: #eff6ff;
        }

        .kj-month-cell.is-holiday {
            border-color: #fca5a5;
            background: #fef2f2;
        }

        .kj-month-num {
            font-size: 0.76rem;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .kj-month-pill {
            font-size: 0.62rem;
            font-weight: 600;
            padding: 2px 5px;
            border-radius: 5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            cursor: pointer;
        }

        .kj-month-pill.tone-reg {
            background: #dcfce7;
            color: #166534;
        }

        .kj-month-pill.tone-kol {
            background: #dbeafe;
            color: #1e40af;
        }

        .kj-month-pill.tone-pr {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Soft Pastel Event Card */
        .kj-event {
            position: absolute;
            left: 4px;
            right: 4px;
            border-radius: 8px;
            padding: 4px 6px;
            font-size: 0.67rem;
            line-height: 1.22;
            overflow: hidden;
            z-index: 2;
            border: 1px solid transparent;
            border-left-width: 3px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            cursor: pointer;
            transition: transform .12s ease, box-shadow .12s ease;
        }

        .kj-event:hover {
            z-index: 6;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.14);
        }

        .kj-event.tone-reg {
            background: #ecfdf5;
            border-color: #bbf7d0;
            border-left-color: #16a34a;
            color: #14532d;
        }

        .kj-event.tone-kol {
            background: #eff6ff;
            border-color: #bfdbfe;
            border-left-color: #2563eb;
            color: #1e3a8a;
        }

        .kj-event.tone-pr {
            background: #fef2f2;
            border-color: #fecaca;
            border-left-color: #dc2626;
            color: #7f1d1d;
        }

        .kj-event-time {
            font-weight: 700;
            font-size: 0.63rem;
            opacity: 0.85;
        }

        .kj-event-name {
            font-weight: 700;
            font-size: 0.68rem;
            text-transform: uppercase;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .kj-event-topic {
            font-size: 0.61rem;
            opacity: 0.82;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 1px;
        }

        .kj-event-tag {
            display: inline-block;
            margin-top: 2px;
            padding: 0px 5px;
            border-radius: 4px;
            font-size: 0.58rem;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.75);
            border: 1px solid rgba(15, 23, 42, 0.08);
        }

        /* Now Line */
        .kj-now-line {
            position: absolute;
            left: 0;
            right: 0;
            height: 2px;
            background: #ef4444;
            z-index: 4;
            pointer-events: none;
        }

        .kj-now-line::before {
            content: '';
            position: absolute;
            left: -4px;
            top: -4px;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #ef4444;
        }

        /* Footer Weekly Summary */
        .kj-footer {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 10px 16px;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
            font-size: 0.76rem;
            color: #475569;
        }

        /* Right Sidebar: Catatan Sesi Prediksi */
        .kj-side-card {
            width: 265px;
            flex-shrink: 0;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .kj-side-head {
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
            background: #fffbeb;
        }

        .kj-side-body {
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-height: 680px;
            overflow-y: auto;
        }

        .kj-pred-item {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px;
            background: #ffffff;
        }

        @media (max-width: 1399.98px) {
            .kj-layout {
                flex-wrap: wrap;
            }

            .kj-left-sidebar {
                width: 100%;
            }

            .kj-side-card {
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $firstHour = $hours[0] ?? 8;
        $pxPerHalfHour = 44;
        $pxPerHour = $pxPerHalfHour * 2;
        $totalGridHeight = count($hours) * $pxPerHour;

        $monthLabelId = $weekStart->copy()->locale('id')->isoFormat('MMMM YYYY');
        $dayNamesId = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        // Mini Calendar dates
        $calMonthStart = $weekStart->copy()->startOfMonth();
        $calMonthEnd = $weekStart->copy()->endOfMonth();
        $miniGridStart = $calMonthStart->copy()->startOfWeek(\Illuminate\Support\Carbon::SUNDAY);
        $miniGridEnd = $calMonthEnd->copy()->endOfWeek(\Illuminate\Support\Carbon::SATURDAY);

        // Urutkan default 7 hari (Senin -> Minggu)
        $defaultOrderedDays = collect($weekDays)
            ->sortBy(fn($d) => (int) $d['day_of_week'] === 0 ? 7 : (int) $d['day_of_week'])
            ->values()
            ->all();

        // Rentang tanggal aktif (bisa < 7 atau > 7 hari)
        $reqStart = request('start');
        $reqEnd = request('end');
        $isCustomRange = false;

        if ($reqStart && $reqEnd) {
            try {
                $activeStart = \Illuminate\Support\Carbon::parse($reqStart)->startOfDay();
                $activeEnd = \Illuminate\Support\Carbon::parse($reqEnd)->startOfDay();
                if ($activeEnd->lt($activeStart)) {
                    [$activeStart, $activeEnd] = [$activeEnd, $activeStart];
                }
                if ($activeStart->diffInDays($activeEnd) > 30) {
                    $activeEnd = $activeStart->copy()->addDays(30);
                }
                $isCustomRange = true;
            } catch (\Throwable $e) {
                $activeStart = \Illuminate\Support\Carbon::parse(
                    $defaultOrderedDays[0]['date'] ?? $weekStart->format('Y-m-d'),
                );
                $activeEnd = \Illuminate\Support\Carbon::parse(
                    $defaultOrderedDays[count($defaultOrderedDays) - 1]['date'] ??
                        $weekStart->copy()->addDays(6)->format('Y-m-d'),
                );
            }
        } else {
            $activeStart = \Illuminate\Support\Carbon::parse(
                $defaultOrderedDays[0]['date'] ?? $weekStart->format('Y-m-d'),
            );
            $activeEnd = \Illuminate\Support\Carbon::parse(
                $defaultOrderedDays[count($defaultOrderedDays) - 1]['date'] ??
                    $weekStart->copy()->addDays(6)->format('Y-m-d'),
            );
        }

        if ($isCustomRange) {
            $orderedDays = [];
            $dCur = $activeStart->copy();
            while ($dCur->lte($activeEnd)) {
                $dStr = $dCur->format('Y-m-d');
                $orderedDays[] = [
                    'date' => $dStr,
                    'day_of_week' => (int) $dCur->dayOfWeek,
                    'day_short' => $dCur->copy()->locale('id')->isoFormat('ddd'),
                    'is_today' => $dStr === $todayDateWib,
                    'is_holiday' => isset($holidayMap[$dStr]),
                    'holiday_title' => $holidayMap[$dStr] ?? null,
                ];
                $dCur->addDay();
            }
        } else {
            $orderedDays = $defaultOrderedDays;
        }

        $displayDayCount = max(1, count($orderedDays));
        $activeStartStr = $activeStart->format('Y-m-d');
        $activeEndStr = $activeEnd->format('Y-m-d');
        $activeRangeLabel =
            $activeStart->copy()->locale('id')->isoFormat('D MMM') .
            ' – ' .
            $activeEnd->copy()->locale('id')->isoFormat('D MMM YYYY');

        $targetYm = $weekStart->format('Y-m');
        $monthSessionsCount = 0;
        $weekBuckets = [];
        $predictionNotes = [];
        $eventsByDate = [];

        foreach ($events as $ev) {
            $evDate = $ev['schedule_date'] ?? null;
            $evDur = max(0, (int) ($ev['duration_minutes'] ?? 0));
            $evSessions = round($evDur / 60, 2);

            if ($evDate && str_starts_with($evDate, $targetYm)) {
                $monthSessionsCount += $evSessions;
                $wkNum = (int) ceil(((int) substr($evDate, 8, 2)) / 7);
                $weekBuckets[$wkNum] = ($weekBuckets[$wkNum] ?? 0) + $evSessions;
            }

            $haystackUpper = strtoupper(($ev['class_name'] ?? '') . ' ' . ($ev['topic'] ?? ''));
            if (str_contains($haystackUpper, 'PREDIKSI')) {
                $predictionNotes[] = $ev;
            }
        }
        ksort($weekBuckets);

        $fmtNum = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.') ?: '0';
        $totalSessionsMonth = $monthSessionsCount > 0 ? $monthSessionsCount : $totalSessionsWeek ?? 0;
    @endphp

    <div class="kj-shell py-2">
        @if (session('success'))
            <div class="alert alert-success rounded-3 small mb-0">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger rounded-3 small mb-0">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger rounded-3 small mb-0">
                @foreach ($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        {{-- Top Bar Header & Filter --}}
        <div class="kj-topbar">
            <div>
                <div class="kj-title-wrap">
                    <i class="bi bi-calendar3 text-primary"></i>
                    <span class="fw-bold text-dark" style="font-size: 1rem;">Kalender Jadwal Mengajar</span>
                    <a href="{{ route('pengajar.dashboard', [], false) }}"
                        class="btn btn-sm btn-outline-secondary rounded-3 py-0 px-2 ms-2" style="font-size: 0.72rem;">
                        ← Dashboard
                    </a>
                </div>
                <div class="kj-nav-row">
                    <a href="{{ route('pengajar.schedules.index', ['week' => $prevWeekParam], false) }}" class="kj-nav-btn"
                        title="Minggu Sebelumnya">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                    <span class="kj-month-label">{{ $monthLabelId }}</span>
                    <a href="{{ route('pengajar.schedules.index', ['week' => $nextWeekParam], false) }}" class="kj-nav-btn"
                        title="Minggu Berikutnya">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                    <a href="{{ route('pengajar.schedules.index', ['week' => $todayWeekParam], false) }}"
                        class="btn btn-sm btn-light border rounded-3 px-3 py-1 fw-semibold ms-1"
                        style="font-size: 0.76rem;">
                        Hari Ini
                    </a>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="kj-pill-group">
                    <button type="button" class="kj-pill-btn" data-view-mode="day">Hari</button>
                    <button type="button" class="kj-pill-btn active" data-view-mode="week">Minggu</button>
                    <button type="button" class="kj-pill-btn" data-view-mode="month">Bulan</button>
                </div>

                <div class="kj-pill-group" id="sessionFilterGroup">
                    <button type="button" class="kj-pill-btn active" data-filter="all">Semua Sesi</button>
                    <button type="button" class="kj-pill-btn" data-filter="off">OFF (Tatap Muka)</button>
                    <button type="button" class="kj-pill-btn" data-filter="kol">KOL</button>
                    <button type="button" class="kj-pill-btn" data-filter="prediksi">Sesi Prediksi</button>
                </div>
            </div>
        </div>

        {{-- Main 3-Column Layout --}}
        <div class="kj-layout">
            {{-- Sidebar Kiri: Mini Calendar --}}
            <div class="kj-left-sidebar">
                <div class="border rounded-4 p-3 bg-white">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-bold small text-dark">{{ $monthLabelId }}</span>
                        <div class="d-flex gap-1">
                            <a href="{{ route('pengajar.schedules.index', ['week' => $prevWeekParam], false) }}"
                                class="text-secondary small px-1">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                            <a href="{{ route('pengajar.schedules.index', ['week' => $nextWeekParam], false) }}"
                                class="text-secondary small px-1">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </div>
                    </div>

                    <div class="mini-cal-grid mb-1">
                        @foreach (['M', 'S', 'S', 'R', 'K', 'J', 'S'] as $dh)
                            <div class="mini-cal-head">{{ $dh }}</div>
                        @endforeach
                    </div>

                    <div class="mini-cal-grid" id="miniRangeCalendar">
                        @php $cursor = $miniGridStart->copy(); @endphp
                        @while ($cursor->lte($miniGridEnd))
                            @php
                                $cDate = $cursor->format('Y-m-d');
                                $isOutside = $cursor->month !== $weekStart->month;
                                $isMiniToday = $cDate === $todayDateWib;
                                $isMiniHoliday = isset($holidayMap[$cDate]);
                                $inRange = $cDate >= $activeStartStr && $cDate <= $activeEndStr;
                                $isStart = $cDate === $activeStartStr;
                                $isEnd = $cDate === $activeEndStr;
                                $miniWeekLink = $cursor
                                    ->copy()
                                    ->startOfWeek(\Illuminate\Support\Carbon::SUNDAY)
                                    ->format('Y-m-d');
                            @endphp
                            <button type="button"
                                class="mini-cal-day {{ $isOutside ? 'is-outside' : '' }} {{ $isMiniToday ? 'is-today' : '' }} {{ $isMiniHoliday ? 'is-holiday' : '' }} {{ $inRange ? 'is-in-range' : '' }} {{ $isStart ? 'is-range-start' : '' }} {{ $isEnd ? 'is-range-end' : '' }}"
                                data-cal-date="{{ $cDate }}" data-week-link="{{ $miniWeekLink }}"
                                @if ($isMiniHoliday) title="LIBUR: {{ $holidayMap[$cDate] }}"
                                @else
                                    title="Klik untuk pilih rentang tanggal ({{ $cursor->locale('id')->isoFormat('D MMM YYYY') }})" @endif>
                                {{ $cursor->day }}
                            </button>
                            @php $cursor->addDay(); @endphp
                        @endwhile
                    </div>

                    <div class="mini-range-hint mt-3">
                        <div class="fw-bold text-dark mb-1" style="font-size: 0.72rem;">
                            <i class="bi bi-calendar-range text-primary me-1"></i>
                            <span id="miniRangeText">{{ $activeRangeLabel }}</span>
                        </div>
                        <div class="text-muted" id="miniRangeHintMsg">
                            Menampilkan <strong>{{ $displayDayCount }} hari</strong>. Klik <strong>tanggal awal</strong>
                            lalu <strong>tanggal akhir</strong> untuk ubah rentang.
                        </div>
                        @if ($isCustomRange)
                            <a href="{{ route('pengajar.schedules.index', ['week' => $todayWeekParam], false) }}"
                                class="btn btn-sm btn-outline-secondary w-100 rounded-3 mt-2 py-0"
                                style="font-size: 0.7rem;">
                                Reset ke Minggu Ini
                            </a>
                        @endif
                    </div>

                    <div class="mt-3 pt-2 border-top small text-muted d-flex flex-column gap-1">
                        <div class="d-flex align-items-center gap-2">
                            <span
                                style="display:inline-block;width:12px;height:12px;border-radius:50%;background:#fee2e2;border:1px solid #ef4444;"></span>
                            <span class="text-danger fw-semibold">Hari Libur Nasional</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span
                                style="display:inline-block;width:12px;height:12px;border-radius:3px;background:#dbeafe;border:1px solid #2563eb;"></span>
                            <span class="text-primary fw-semibold">Rentang Tanggal Aktif</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <i class="bi bi-hand-index-thumb text-secondary"></i>
                            <span>Klik jadwal untuk isi materi</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kolom Tengah: Grid Kalender --}}
            <div class="kj-main-card">
                <div class="kj-main-head">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-bold text-dark" style="font-size: 0.95rem;">{{ $monthLabelId }}</span>
                        <span class="kj-range-pill">
                            <i class="bi bi-calendar-week"></i> {{ $activeRangeLabel }} ({{ $displayDayCount }} Hari)
                        </span>
                    </div>
                    <div class="kj-summary-badge">
                        <span>Sesi Bulan Ini: <strong class="text-dark">{{ $fmtNum($totalSessionsMonth) }}
                                Sesi</strong></span>
                        <span class="text-muted">|</span>
                        <span>Minggu Ini: <strong class="text-primary">{{ $fmtNum($totalSessionsWeek ?? 0) }}
                                Sesi</strong></span>
                    </div>
                </div>

                {{-- View Mode: Rentang Fleksibel / Minggu & Hari --}}
                <div class="kj-grid-scroll">
                    <div class="kj-grid" style="--day-count: {{ $displayDayCount }};">
                        <div class="kj-grid-header">
                            <div class="kj-time-head"></div>
                            @foreach ($orderedDays as $wd)
                                @php
                                    $isHol = !empty($wd['is_holiday']);
                                    $colDate = $wd['date'];
                                    $colDow = (int) $wd['day_of_week'];
                                    $colCarbon = \Illuminate\Support\Carbon::parse($colDate);
                                    $shortDateBadge = $colCarbon->copy()->locale('id')->isoFormat('D MMM');
                                    $dayEvs = [];
                                    $minStart = null;
                                    $maxEnd = null;
                                    $daySessSum = 0;

                                    if (!$isHol) {
                                        foreach ($events as $ev) {
                                            $match =
                                                (!empty($ev['schedule_date']) && $ev['schedule_date'] === $colDate) ||
                                                (empty($ev['schedule_date']) &&
                                                    isset($ev['day_of_week']) &&
                                                    (int) $ev['day_of_week'] === $colDow);
                                            if ($match) {
                                                $dayEvs[] = $ev;
                                                $sm = (int) ($ev['start_minutes'] ?? 0);
                                                $em = (int) ($ev['end_minutes'] ?? 0);
                                                $minStart = $minStart === null ? $sm : min($minStart, $sm);
                                                $maxEnd = $maxEnd === null ? $em : max($maxEnd, $em);
                                                $daySessSum += ((int) ($ev['duration_minutes'] ?? 0)) / 60;
                                            }
                                        }
                                    }

                                    $rangeLabel =
                                        $minStart !== null && $maxEnd !== null
                                            ? sprintf(
                                                '%02d.%02d - %02d.%02d',
                                                intdiv($minStart, 60),
                                                $minStart % 60,
                                                intdiv($maxEnd, 60),
                                                $maxEnd % 60,
                                            )
                                            : ($isHol
                                                ? 'Libur Nasional'
                                                : 'Hari Istirahat / OFF');

                                    $eventsByDate[$colDate] = $dayEvs;
                                    $fullDateLabel = $colCarbon->copy()->locale('id')->isoFormat('dddd, DD MMMM YYYY');
                                @endphp
                                <div class="kj-day-head {{ $isHol ? 'is-holiday' : '' }} {{ $wd['is_today'] ? 'is-selected is-day-active' : '' }}"
                                    data-date="{{ $colDate }}" data-label="{{ $fullDateLabel }}"
                                    data-range="{{ $rangeLabel }}" data-count="{{ $fmtNum($daySessSum) }}"
                                    title="Klik untuk melihat detail jadwal {{ $fullDateLabel }}">
                                    <div class="kj-day-name {{ $isHol ? 'text-danger' : '' }}">
                                        {{ $dayNamesId[$colDow] ?? $wd['day_short'] }}
                                    </div>
                                    <div>
                                        <span class="kj-day-date-badge">{{ $shortDateBadge }}</span>
                                    </div>
                                    <div class="kj-day-range {{ $isHol ? 'text-danger fw-semibold' : '' }}">
                                        {{ $rangeLabel }}
                                    </div>
                                    <div class="kj-day-count {{ $isHol ? 'text-danger' : '' }}">
                                        @if ($isHol)
                                            LIBUR
                                        @elseif (count($dayEvs) > 0)
                                            {{ $fmtNum($daySessSum) }} Sesi
                                        @else
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="kj-grid-body">
                            <div class="kj-time-col">
                                @foreach ($hours as $h)
                                    <div class="kj-time-slot">{{ sprintf('%02d.00', $h) }}</div>
                                    <div class="kj-time-slot is-half">{{ sprintf('%02d.30', $h) }}</div>
                                @endforeach
                            </div>

                            @foreach ($orderedDays as $wd)
                                @php
                                    $isHol = !empty($wd['is_holiday']);
                                    $colDate = $wd['date'];
                                    $dayEvs = $eventsByDate[$colDate] ?? [];
                                @endphp
                                <div class="kj-day-col {{ $isHol ? 'is-holiday' : '' }} {{ $wd['is_today'] ? 'is-today-col is-day-active' : '' }}"
                                    data-date="{{ $colDate }}" style="height: {{ $totalGridHeight }}px;">
                                    @foreach ($hours as $h)
                                        <div class="kj-hour-cell"></div>
                                        <div class="kj-hour-cell is-half"></div>
                                    @endforeach

                                    @if ($isHol)
                                        <div class="kj-holiday-banner">
                                            <div><i class="bi bi-calendar-x me-1"></i> HARI LIBUR</div>
                                            <div class="fw-normal mt-1">{{ $wd['holiday_title'] ?? 'Libur Nasional' }}
                                            </div>
                                        </div>
                                    @endif

                                    @if ($wd['is_today'])
                                        @php
                                            $nowTop = (($nowMinutesWib - $firstHour * 60) / 60) * $pxPerHour;
                                        @endphp
                                        @if ($nowTop >= 0 && $nowTop <= $totalGridHeight)
                                            <div class="kj-now-line" style="top: {{ $nowTop }}px;"></div>
                                        @endif
                                    @endif

                                    @foreach ($dayEvs as $ev)
                                        @php
                                            $startMins = (int) ($ev['start_minutes'] ?? $firstHour * 60);
                                            $endMins = (int) ($ev['end_minutes'] ?? $startMins + 30);
                                            $topPx = max(0, (($startMins - $firstHour * 60) / 60) * $pxPerHour);
                                            $heightPx = max(34, (($endMins - $startMins) / 60) * $pxPerHour);

                                            $rawClass = (string) ($ev['class_name'] ?? 'Kelas');
                                            $rawTopic = (string) ($ev['topic'] ?? '');
                                            $rawBook = (string) ($ev['book_title'] ?? '');
                                            $upperAll = strtoupper($rawClass . ' ' . $rawTopic);

                                            $isPrediksi = str_contains($upperAll, 'PREDIKSI');
                                            $isKol =
                                                str_contains($upperAll, 'KOL') || str_contains($upperAll, 'HYBRID');
                                            $isOff = str_contains($upperAll, 'OFF') || !$isKol;

                                            if ($isPrediksi || str_contains($upperAll, 'PR')) {
                                                $toneClass = 'tone-pr';
                                            } elseif ($isKol) {
                                                $toneClass = 'tone-kol';
                                            } else {
                                                $toneClass = 'tone-reg';
                                            }

                                            $tagLabel = $isPrediksi ? 'PREDIKSI' : ($isKol ? 'KOL' : 'OFF / REG');
                                            $startDot = str_replace(':', '.', $ev['start_time']);
                                            $endDot = str_replace(':', '.', $ev['end_time']);
                                            $evDateLabel = \Illuminate\Support\Carbon::parse($colDate)
                                                ->locale('id')
                                                ->isoFormat('dddd, DD MMM YYYY');
                                        @endphp
                                        <div class="kj-event js-edit-materi {{ $toneClass }}"
                                            data-id="{{ $ev['id'] ?? '' }}" data-class-name="{{ $rawClass }}"
                                            data-date="{{ $colDate }}" data-date-label="{{ $evDateLabel }}"
                                            data-time="{{ $startDot }} - {{ $endDot }}"
                                            data-book-title="{{ $rawBook }}" data-topic="{{ $rawTopic }}"
                                            data-is-off="{{ $isOff ? '1' : '0' }}"
                                            data-is-kol="{{ $isKol ? '1' : '0' }}"
                                            data-is-prediksi="{{ $isPrediksi ? '1' : '0' }}"
                                            style="top: {{ $topPx }}px; height: {{ $heightPx }}px;"
                                            title="Klik untuk isi / edit materi ajar — {{ $rawClass }}">
                                            <div class="kj-event-time">{{ $startDot }} - {{ $endDot }}</div>
                                            <div class="kj-event-name">{{ $rawClass }}</div>
                                            @if ($rawTopic !== '' && $heightPx >= 56)
                                                <div class="kj-event-topic"><i
                                                        class="bi bi-book me-1"></i>{{ $rawTopic }}</div>
                                            @endif
                                            @if ($heightPx >= 48)
                                                <div>
                                                    <span class="kj-event-tag">{{ $tagLabel }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- View Mode: Bulan --}}
                <div class="kj-month-grid-wrap" id="monthGridWrap">
                    <div class="kj-month-weekdays">
                        <div>Senin</div>
                        <div>Selasa</div>
                        <div>Rabu</div>
                        <div>Kamis</div>
                        <div>Jumat</div>
                        <div>Sabtu</div>
                        <div>Minggu</div>
                    </div>
                    <div class="kj-month-cells">
                        @php
                            $mStart = $weekStart
                                ->copy()
                                ->startOfMonth()
                                ->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
                            $mEnd = $weekStart->copy()->endOfMonth()->endOfWeek(\Illuminate\Support\Carbon::SUNDAY);
                            $mCur = $mStart->copy();
                        @endphp
                        @while ($mCur->lte($mEnd))
                            @php
                                $mcDate = $mCur->format('Y-m-d');
                                $mcDow = (int) $mCur->dayOfWeek;
                                $mcOut = $mCur->month !== $weekStart->month;
                                $mcToday = $mcDate === $todayDateWib;
                                $mcHol = isset($holidayMap[$mcDate]);
                                $mcLabel = $mCur->copy()->locale('id')->isoFormat('dddd, DD MMMM YYYY');

                                $mcEvents = [];
                                if (!$mcHol) {
                                    foreach ($events as $ev) {
                                        $match =
                                            (!empty($ev['schedule_date']) && $ev['schedule_date'] === $mcDate) ||
                                            (empty($ev['schedule_date']) &&
                                                isset($ev['day_of_week']) &&
                                                (int) $ev['day_of_week'] === $mcDow);
                                        if ($match) {
                                            $mcEvents[] = $ev;
                                        }
                                    }
                                }
                                if (!isset($eventsByDate[$mcDate])) {
                                    $eventsByDate[$mcDate] = $mcEvents;
                                }
                            @endphp
                            <div class="kj-month-cell {{ $mcOut ? 'is-outside' : '' }} {{ $mcToday ? 'is-today' : '' }} {{ $mcHol ? 'is-holiday' : '' }}"
                                data-date="{{ $mcDate }}" data-label="{{ $mcLabel }}"
                                data-count="{{ count($mcEvents) }}"
                                data-range="{{ $mcHol ? 'Libur Nasional' : (count($mcEvents) > 0 ? count($mcEvents) . ' Jadwal' : 'Tidak ada jadwal') }}">
                                <div class="kj-month-num">
                                    <span class="{{ $mcHol ? 'text-danger' : '' }}">{{ $mCur->day }}</span>
                                    @if ($mcHol)
                                        <span class="badge bg-danger text-white" style="font-size: 0.52rem;">LIBUR</span>
                                    @endif
                                </div>
                                @if ($mcHol)
                                    <div class="text-danger fw-semibold" style="font-size: 0.62rem; line-height: 1.2;">
                                        {{ $holidayMap[$mcDate] }}
                                    </div>
                                @else
                                    @foreach (array_slice($mcEvents, 0, 3) as $mev)
                                        @php
                                            $mUpper = strtoupper(
                                                ($mev['class_name'] ?? '') . ' ' . ($mev['topic'] ?? ''),
                                            );
                                            $mIsPrediksi = str_contains($mUpper, 'PREDIKSI');
                                            $mIsKol = str_contains($mUpper, 'KOL') || str_contains($mUpper, 'HYBRID');
                                            $mIsOff = str_contains($mUpper, 'OFF') || !$mIsKol;

                                            $mTone =
                                                $mIsPrediksi || str_contains($mUpper, 'PR')
                                                    ? 'tone-pr'
                                                    : ($mIsKol
                                                        ? 'tone-kol'
                                                        : 'tone-reg');
                                        @endphp
                                        <div class="kj-month-pill js-edit-materi {{ $mTone }}"
                                            data-id="{{ $mev['id'] ?? '' }}"
                                            data-class-name="{{ $mev['class_name'] ?? 'Kelas' }}"
                                            data-date="{{ $mcDate }}" data-date-label="{{ $mcLabel }}"
                                            data-time="{{ $mev['start_time'] }} - {{ $mev['end_time'] }}"
                                            data-book-title="{{ $mev['book_title'] ?? '' }}"
                                            data-topic="{{ $mev['topic'] ?? '' }}"
                                            data-is-off="{{ $mIsOff ? '1' : '0' }}"
                                            data-is-kol="{{ $mIsKol ? '1' : '0' }}"
                                            data-is-prediksi="{{ $mIsPrediksi ? '1' : '0' }}"
                                            title="Klik untuk isi materi — {{ $mev['start_time'] }} - {{ $mev['end_time'] }} | {{ $mev['class_name'] }}">
                                            {{ $mev['start_time'] }} {{ $mev['class_name'] }}
                                        </div>
                                    @endforeach
                                    @if (count($mcEvents) > 3)
                                        <div class="text-muted fw-semibold" style="font-size: 0.6rem;">
                                            +{{ count($mcEvents) - 3 }} lagi...
                                        </div>
                                    @endif
                                @endif
                            </div>
                            @php $mCur->addDay(); @endphp
                        @endwhile
                    </div>
                </div>

                <div class="kj-footer">
                    <div>
                        <strong class="text-dark">Sesi Mingguan:</strong>
                        @forelse ($weekBuckets as $wk => $sum)
                            <span class="ms-2">Minggu {{ $wk }}
                                (<strong>{{ $fmtNum($sum) }}</strong>)</span>
                            @if (!$loop->last)
                                <span class="text-muted mx-1">•</span>
                            @endif
                        @empty
                            <span class="ms-2 text-muted">Belum ada sesi terjadwal bulan ini</span>
                        @endforelse
                    </div>
                    <div>
                        Total: <strong class="text-dark">{{ $fmtNum($totalSessionsMonth) }} Sesi Perbulan</strong>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Catatan Sesi Prediksi --}}
            <aside class="kj-side-card">
                <div class="kj-side-head">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-3 bg-warning text-dark p-2">
                            <i class="bi bi-journal-text"></i>
                        </span>
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 0.9rem;">Catatan Sesi Prediksi</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $monthLabelId }}</div>
                        </div>
                    </div>
                </div>
                <div class="kj-side-body">
                    @forelse ($predictionNotes as $note)
                        @php
                            $nName = trim(explode('(', $note['class_name'] ?? 'Sesi')[0] ?? 'Sesi');
                            $nDate = !empty($note['schedule_date'])
                                ? \Illuminate\Support\Carbon::parse($note['schedule_date'])
                                    ->locale('id')
                                    ->isoFormat('DD MMM YYYY')
                                : '-';
                        @endphp
                        <div class="kj-pred-item">
                            <div class="fw-bold text-dark" style="font-size: 0.88rem;">{{ $nName }}</div>
                            <div class="text-muted mb-1" style="font-size: 0.72rem;">
                                Sesi Prediksi · {{ $note['class_name'] ?? '-' }}
                            </div>
                            <div class="text-secondary small mb-2" style="font-size: 0.74rem; line-height: 1.35;">
                                {{ $note['topic'] ?? 'Persiapan & review kemajuan belajar.' }}
                            </div>
                            <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                <span class="text-success fw-semibold" style="font-size: 0.7rem;">
                                    <i class="bi bi-calendar-check me-1"></i>{{ $nDate }}
                                </span>
                                <span class="badge bg-light text-dark border fw-semibold" style="font-size: 0.68rem;">
                                    {{ $note['start_time'] }} - {{ $note['end_time'] }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4 small">
                            <i class="bi bi-clipboard2-check fs-4 d-block mb-2 opacity-50"></i>
                            Belum ada sesi bertanda <strong>[PREDIKSI]</strong> pada minggu ini.
                        </div>
                    @endforelse
                </div>
            </aside>
        </div>
    </div>

    {{-- Modal Detail Jadwal Harian --}}
    <div class="modal fade" id="dayDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom pb-2">
                    <div>
                        <h5 class="modal-title fw-bold fs-6 text-dark mb-0" id="dayDetailTitle">Detail Jadwal</h5>
                        <div class="small text-muted" id="dayDetailSub">-</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" id="dayDetailBody" style="max-height: 420px; overflow-y: auto;"></div>
                <div class="modal-footer border-top pt-2">
                    <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                        data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Isi / Edit Materi Ajar --}}
    <div class="modal fade" id="editMateriModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <form id="editMateriForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <div class="modal-header border-bottom pb-2">
                        <div>
                            <h5 class="modal-title fw-bold fs-6 text-dark mb-0">
                                <i class="bi bi-journal-bookmark-fill text-primary me-1"></i>
                                Isi Materi Mengajar
                            </h5>
                            <div class="small text-muted" id="emSubHeader">-</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body d-flex flex-column gap-3">
                        <div class="p-2 px-3 rounded-3 bg-light border small">
                            <div class="fw-bold text-dark" id="emClassName">-</div>
                            <div class="text-muted" id="emDateTime">-</div>
                        </div>

                        <div>
                            <label class="form-label small fw-semibold mb-1">Buku / Modul yang Digunakan</label>
                            <input type="text" name="book_title" id="emBookTitle" list="assignedBooksList"
                                class="form-control rounded-3" placeholder="Pilih atau ketik judul buku">
                            <datalist id="assignedBooksList">
                                @foreach ($assignedBooks ?? collect() as $b)
                                    <option value="{{ $b->title }}"></option>
                                @endforeach
                            </datalist>
                        </div>

                        <div>
                            <label class="form-label small fw-semibold mb-1">
                                Materi / Topik / Progres Peserta <span class="text-danger">*</span>
                            </label>
                            <textarea name="topic" id="emTopic" rows="4" class="form-control rounded-3"
                                placeholder="Contoh: Bab 3 hal. 45 (partikel & latihan dialog). Peserta sudah lancar kosakata dasar, lanjut latihan membaca."
                                required></textarea>
                            <div class="form-text" style="font-size: 0.7rem;">
                                Catatan ini membantu pengajar mengingat materi apa yang akan diajarkan dan sudah sampai mana
                                peserta.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top pt-2">
                        <button type="button" class="btn btn-light border rounded-3 btn-sm px-3"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 btn-sm px-3 fw-semibold">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Materi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            let activeSessionFilter = 'all';

            function matchesSessionFilter(el) {
                if (activeSessionFilter === 'off') return el.dataset.isOff === '1';
                if (activeSessionFilter === 'kol') return el.dataset.isKol === '1';
                if (activeSessionFilter === 'prediksi') return el.dataset.isPrediksi === '1';
                return true;
            }

            function matchesEventObj(ev) {
                const upper = ((ev.class_name || '') + ' ' + (ev.topic || '')).toUpperCase();
                const isPrediksi = upper.includes('PREDIKSI');
                const isKol = upper.includes('KOL') || upper.includes('HYBRID');
                const isOff = upper.includes('OFF') || !isKol;

                if (activeSessionFilter === 'off') return isOff;
                if (activeSessionFilter === 'kol') return isKol;
                if (activeSessionFilter === 'prediksi') return isPrediksi;
                return true;
            }

            // 1. Live Filter Sesi
            const filterButtons = document.querySelectorAll('#sessionFilterGroup .kj-pill-btn');
            const eventCards = document.querySelectorAll('.kj-event');
            const monthPills = document.querySelectorAll('.kj-month-pill');

            function applySessionFilter() {
                eventCards.forEach((card) => {
                    card.style.display = matchesSessionFilter(card) ? '' : 'none';
                });
                monthPills.forEach((pill) => {
                    pill.style.display = matchesSessionFilter(pill) ? '' : 'none';
                });
            }

            filterButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    filterButtons.forEach((b) => b.classList.remove('active'));
                    btn.classList.add('active');
                    activeSessionFilter = btn.dataset.filter || 'all';
                    applySessionFilter();
                });
            });

            // 2. Select Rentang Tanggal Langsung di Mini Calendar
            const miniButtons = document.querySelectorAll('#miniRangeCalendar .mini-cal-day');
            const rangeHintMsg = document.getElementById('miniRangeHintMsg');
            const baseIndexUrl = @json(route('pengajar.schedules.index', [], false));
            let pickStart = null;
            let pickWeekLink = null;

            function paintMiniRange(startDate, endDate) {
                const s = startDate <= endDate ? startDate : endDate;
                const e = startDate <= endDate ? endDate : startDate;
                miniButtons.forEach((btn) => {
                    const d = btn.dataset.calDate;
                    btn.classList.toggle('is-in-range', d >= s && d <= e);
                    btn.classList.toggle('is-range-start', d === s);
                    btn.classList.toggle('is-range-end', d === e);
                });
            }

            miniButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const clickedDate = btn.dataset.calDate;
                    if (!pickStart) {
                        pickStart = clickedDate;
                        pickWeekLink = btn.dataset.weekLink;
                        paintMiniRange(clickedDate, clickedDate);
                        if (rangeHintMsg) {
                            rangeHintMsg.innerHTML =
                                `Awal: <strong>${clickedDate}</strong>. Klik <strong>tanggal akhir</strong>...`;
                        }
                    } else {
                        const startDate = pickStart <= clickedDate ? pickStart : clickedDate;
                        const endDate = pickStart <= clickedDate ? clickedDate : pickStart;
                        paintMiniRange(startDate, endDate);
                        window.location.href =
                            `${baseIndexUrl}?week=${encodeURIComponent(pickWeekLink || btn.dataset.weekLink)}&start=${encodeURIComponent(startDate)}&end=${encodeURIComponent(endDate)}`;
                    }
                });
            });

            // 3. Modal Isi / Edit Materi Mengajar saat klik Jadwal Kelas
            const editMateriModalEl = document.getElementById('editMateriModal');
            const editMateriModal = (editMateriModalEl && typeof bootstrap !== 'undefined') ?
                bootstrap.Modal.getOrCreateInstance(editMateriModalEl) :
                null;
            const editMateriForm = document.getElementById('editMateriForm');
            const updateBaseUrl = @json(url('pengajar/schedules'));

            function openEditMateriModal(el) {
                const id = el.dataset.id;
                if (!id) return;
                editMateriForm.action = `${updateBaseUrl}/${encodeURIComponent(id)}`;
                document.getElementById('emClassName').textContent = el.dataset.className || 'Kelas';
                document.getElementById('emDateTime').textContent =
                    `${el.dataset.dateLabel || ''} · ${el.dataset.time || ''}`;
                document.getElementById('emSubHeader').textContent = `${el.dataset.className || ''}`;
                document.getElementById('emBookTitle').value = el.dataset.bookTitle || '';
                document.getElementById('emTopic').value = el.dataset.topic || '';
                if (editMateriModal) editMateriModal.show();
            }

            document.querySelectorAll('.js-edit-materi').forEach((el) => {
                el.addEventListener('click', (e) => {
                    e.stopPropagation();
                    openEditMateriModal(el);
                });
            });

            // 4. Data Detail Jadwal & Modal Harian
            const dayEventsData = @json($eventsByDate);
            const detailModalEl = document.getElementById('dayDetailModal');
            const detailModal = (detailModalEl && typeof bootstrap !== 'undefined') ?
                bootstrap.Modal.getOrCreateInstance(detailModalEl) :
                null;

            function openDetailModal(dateKey, label, count, range) {
                const list = (dayEventsData[dateKey] || []).filter(matchesEventObj);
                document.getElementById('dayDetailTitle').textContent = `Detail Jadwal · ${label}`;
                document.getElementById('dayDetailSub').textContent = `${list.length} Sesi Terjadwal · ${range}`;

                const body = document.getElementById('dayDetailBody');
                if (list.length === 0) {
                    body.innerHTML =
                        `<div class="text-center text-muted py-4 small">Tidak ada sesi mengajar yang sesuai filter pada hari ini.</div>`;
                } else {
                    body.innerHTML = list.map((ev) => `
                        <div class="d-flex justify-content-between align-items-start border-bottom py-2">
                            <div>
                                <div class="fw-bold text-dark small">${ev.start_time} - ${ev.end_time} | ${ev.class_name || '-'}</div>
                                <div class="text-muted" style="font-size: 0.74rem;">${ev.topic || 'Belum ada materi diisi'} · ${ev.book_title || '-'}</div>
                            </div>
                            <span class="badge bg-light text-dark border ms-2">${ev.student_count || 1} Murid</span>
                        </div>
                    `).join('');
                }
                if (detailModal) detailModal.show();
            }

            // 5. Switch View Mode: Hari / Minggu / Bulan
            const gridScroll = document.querySelector('.kj-grid-scroll');
            const kjGrid = document.querySelector('.kj-grid');
            const monthGridWrap = document.getElementById('monthGridWrap');
            const dayHeads = document.querySelectorAll('.kj-day-head');
            const dayCols = document.querySelectorAll('.kj-day-col');

            function setActiveDayColumn(dateKey) {
                dayHeads.forEach((h) => h.classList.toggle('is-day-active', h.dataset.date === dateKey));
                dayCols.forEach((c) => c.classList.toggle('is-day-active', c.dataset.date === dateKey));
            }

            const initialActiveHead = document.querySelector('.kj-day-head.is-selected') || dayHeads[0];
            if (initialActiveHead) {
                setActiveDayColumn(initialActiveHead.dataset.date);
            }

            document.querySelectorAll('[data-view-mode]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('[data-view-mode]').forEach((b) => b.classList.remove(
                        'active'));
                    btn.classList.add('active');
                    const mode = btn.dataset.viewMode;

                    if (mode === 'month') {
                        gridScroll.style.display = 'none';
                        monthGridWrap.classList.add('is-active');
                    } else if (mode === 'day') {
                        monthGridWrap.classList.remove('is-active');
                        gridScroll.style.display = '';
                        kjGrid.classList.add('is-day-view');
                        const selectedHead = document.querySelector('.kj-day-head.is-selected') ||
                            dayHeads[0];
                        if (selectedHead) setActiveDayColumn(selectedHead.dataset.date);
                    } else {
                        monthGridWrap.classList.remove('is-active');
                        gridScroll.style.display = '';
                        kjGrid.classList.remove('is-day-view');
                    }
                    applySessionFilter();
                });
            });

            // 6. Klik Header Hari -> Detail Modal
            dayHeads.forEach((head) => {
                head.addEventListener('click', () => {
                    dayHeads.forEach((h) => h.classList.remove('is-selected'));
                    head.classList.add('is-selected');
                    setActiveDayColumn(head.dataset.date);
                    openDetailModal(head.dataset.date, head.dataset.label, head.dataset.count, head
                        .dataset.range);
                });
            });

            // 7. Klik Tanggal Mode Bulan -> Detail Modal
            document.querySelectorAll('.kj-month-cell').forEach((cell) => {
                cell.addEventListener('click', () => {
                    openDetailModal(cell.dataset.date, cell.dataset.label, cell.dataset.count, cell
                        .dataset.range);
                });
            });
        });
    </script>
@endpush

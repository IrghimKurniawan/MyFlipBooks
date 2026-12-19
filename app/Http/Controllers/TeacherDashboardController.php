<?php

namespace App\Http\Controllers;

use App\Services\BookAssignmentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TeacherDashboardController extends Controller
{
    public function index(Request $request)
    {
        $teacher = $request->user();
        abort_unless($teacher && strtolower((string) $teacher->role) === 'pengajar', 403);

        $tz = 'Asia/Jakarta';
        $today = now()->timezone($tz);
        $todayDate = $today->format('Y-m-d');

        // Ambil bulan yang sedang ditampilkan (default bulan berjalan)
        $monthParam = trim((string) $request->query('month', $today->format('Y-m')));
        if (! preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
            $monthParam = $today->format('Y-m');
        }

        $currentMonth = Carbon::createFromFormat('Y-m', $monthParam, $tz)->startOfMonth();
        $prevMonthParam = $currentMonth->copy()->subMonth()->format('Y-m');
        $nextMonthParam = $currentMonth->copy()->addMonth()->format('Y-m');
        $monthTitle = $currentMonth->copy()->locale('id')->isoFormat('MMMM YYYY');

        // Ambil hari libur nasional dari tabel academic_holidays
        $holidayMap = [];
        if (Schema::hasTable('academic_holidays')) {
            $holidayMap = DB::table('academic_holidays')
                ->pluck('title', 'holiday_date')
                ->mapWithKeys(fn ($title, $date) => [substr((string) $date, 0, 10) => (string) $title])
                ->all();
        }

        // Fallback otomatis jika tabel academic_holidays masih kosong
        if (empty($holidayMap)) {
            $holidayMap = ((int) $currentMonth->year === 2027)
                ? $this->presetPesertaHolidays2027()
                : $this->presetPesertaHolidays2026();
        }

        // Ambil jadwal mengajar milik pengajar untuk bulan aktif
        $schedulesByDate = [];
        if (Schema::hasTable('teaching_schedules')) {
            $rows = DB::table('teaching_schedules')
                ->where(function ($q) use ($teacher) {
                    $q->where('teacher_id', $teacher->id)
                        ->orWhere('teacher_name', 'like', '%'.$teacher->name.'%');
                })
                ->where(function ($q) use ($monthParam) {
                    $q->where('schedule_date', 'like', $monthParam.'%')
                        ->orWhereNull('schedule_date');
                })
                ->orderBy('start_time')
                ->get();

            foreach ($rows as $r) {
                $dateKey = ! empty($r->schedule_date)
                    ? Carbon::parse($r->schedule_date)->format('Y-m-d')
                    : null;

                if (! $dateKey) {
                    continue;
                }

                // Otomatis sembunyikan jadwal jika jatuh di hari libur nasional
                if (isset($holidayMap[$dateKey])) {
                    continue;
                }

                $schedulesByDate[$dateKey][] = [
                    'id' => $r->id,
                    'start_time' => substr((string) ($r->start_time ?? '09:00'), 0, 5),
                    'end_time' => substr((string) ($r->end_time ?? '10:00'), 0, 5),
                    'class_name' => (string) ($r->class_name ?? 'Sesi Kelas'),
                    'topic' => (string) ($r->topic ?? '-'),
                    'book_title' => (string) ($r->book_title ?? '-'),
                    'student_count' => (int) ($r->student_count ?? 1),
                ];
            }
        }

        // Data Murid Bimbingan
        $assignedStudents = method_exists($teacher, 'assignedStudents')
            ? $teacher->assignedStudents()
                ->whereRaw('LOWER(users.role) = ?', ['murid'])
                ->orderBy('users.name')
                ->get()
            : collect();

        // Data Buku Pembelajaran yang di-assign ke pengajar
        $assignedBooks = class_exists(BookAssignmentAccess::class)
            ? app(BookAssignmentAccess::class)
                ->books($teacher)
                ->orderBy('title')
                ->get()
            : collect();

        // Data Riwayat Assign Tugas ke Murid (jika tabel tersedia)
        $assignmentHistory = collect();
        $totalAssignments = 0;
        if (Schema::hasTable('book_assignments')) {
            $q = DB::table('book_assignments');
            if (Schema::hasColumn('book_assignments', 'assigned_by')) {
                $q->where('assigned_by', $teacher->id);
            } elseif (Schema::hasColumn('book_assignments', 'teacher_id')) {
                $q->where('teacher_id', $teacher->id);
            }
            $totalAssignments = (clone $q)->count();
            $assignmentHistory = $q->latest()->limit(10)->get();
        }

        return view('dashboards.pengajar', [
            'teacher' => $teacher,
            'todayDate' => $todayDate,
            'currentMonth' => $currentMonth,
            'monthParam' => $monthParam,
            'monthTitle' => $monthTitle,
            'prevMonthParam' => $prevMonthParam,
            'nextMonthParam' => $nextMonthParam,
            'holidayMap' => $holidayMap,
            'schedulesByDate' => $schedulesByDate,
            'assignedStudents' => $assignedStudents,
            'studentCount' => $assignedStudents->count(),
            'assignedBooks' => $assignedBooks,
            'bookCount' => $assignedBooks->count(),
            'totalAssignments' => $totalAssignments,
            'assignmentHistory' => $assignmentHistory,
        ]);
    }

    private function presetPesertaHolidays2026(): array
    {
        return [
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

    private function presetPesertaHolidays2027(): array
    {
        return [
            '2027-01-01' => 'Libur Tahun Baru Masehi 2027',
            '2027-01-02' => 'Libur Tahun Baru Masehi 2027',
            '2027-01-03' => 'Libur Tahun Baru Masehi 2027',
            '2027-01-05' => "Isra Mi'raj Nabi Muhammad SAW",
            '2027-02-06' => 'Tahun Baru Imlek 2578',
            '2027-03-08' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)',
            '2027-03-09' => 'Hari Raya Idul Fitri 1448 Hijriah',
            '2027-03-10' => 'Hari Raya Idul Fitri 1448 Hijriah',
            '2027-03-11' => 'Hari Raya Idul Fitri 1448 Hijriah',
            '2027-03-12' => 'Hari Raya Idul Fitri 1448 Hijriah',
            '2027-03-13' => 'Hari Raya Idul Fitri 1448 Hijriah',
            '2027-03-14' => 'Hari Raya Idul Fitri 1448 Hijriah',
            '2027-03-15' => 'Hari Raya Idul Fitri 1448 Hijriah',
            '2027-03-16' => 'Hari Raya Idul Fitri 1448 Hijriah',
            '2027-03-26' => 'Wafat Yesus Kristus (Jumat Agung)',
            '2027-03-28' => 'Kebangkitan Yesus Kristus (Paskah)',
            '2027-05-01' => 'Hari Buruh Internasional',
            '2027-05-06' => 'Kenaikan Yesus Kristus',
            '2027-05-17' => 'Hari Raya Idul Adha 1448 H',
            '2027-05-20' => 'Hari Raya Waisak 2571 BE',
            '2027-06-01' => 'Hari Lahir Pancasila',
            '2027-06-06' => 'Tahun Baru Islam 1449 H',
            '2027-08-15' => 'Maulid Nabi Muhammad SAW',
            '2027-08-17' => 'Hari Kemerdekaan Republik Indonesia',
            '2027-12-24' => 'Hari Raya Natal',
            '2027-12-25' => 'Hari Raya Natal',
            '2027-12-26' => "Isra Mi'raj Nabi Muhammad SAW",
            '2027-12-30' => 'Libur Akhir Tahun 2027',
            '2027-12-31' => 'Libur Akhir Tahun 2027',
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\BookAssignmentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class TeachingScheduleController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | WRM & AA: MANAJEMEN & IMPORT JADWAL MENGAJAR
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $teachers = User::query()
            ->whereRaw('LOWER(role) = ?', ['pengajar'])
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $selectedTeacherId = $request->query('teacher_id');
        $schedules = collect();

        if (Schema::hasTable('teaching_schedules')) {
            $query = DB::table('teaching_schedules')
                ->orderBy('schedule_date')
                ->orderBy('day_of_week')
                ->orderBy('start_time');

            if (! empty($selectedTeacherId)) {
                $query->where('teacher_id', (int) $selectedTeacherId);
            }

            $schedules = $query->get();
        }

        return view('schedules.index', [
            'teachers' => $teachers,
            'schedules' => $schedules,
            'selectedTeacherId' => $selectedTeacherId,
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'schedule_file' => 'required|file|mimes:xlsx,xls,csv,pdf|max:10240',
            'teacher_id' => 'nullable|integer|exists:users,id',
        ], [
            'schedule_file.required' => 'File jadwal wajib dipilih.',
            'schedule_file.mimes' => 'Format file harus Excel (.xlsx, .xls, .csv) atau PDF.',
        ]);

        if (! Schema::hasTable('teaching_schedules')) {
            return back()->with('error', 'Tabel teaching_schedules belum tersedia di database.');
        }

        $file = $request->file('schedule_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $defaultTeacher = ! empty($request->teacher_id)
            ? User::query()->find((int) $request->teacher_id)
            : null;

        $teachersByName = User::query()
            ->whereRaw('LOWER(role) = ?', ['pengajar'])
            ->get(['id', 'name'])
            ->keyBy(fn ($u) => strtolower(trim((string) $u->name)));

        $validCols = Schema::getColumnListing('teaching_schedules');
        $inserted = 0;

        if (in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

            foreach ($rows as $idx => $row) {
                if ($idx === 0) {
                    continue; // Lewati header baris pertama
                }

                $col0 = trim((string) ($row[0] ?? ''));
                $col1 = trim((string) ($row[1] ?? ''));
                $col2 = trim((string) ($row[2] ?? ''));
                $col3 = trim((string) ($row[3] ?? ''));
                $col4 = trim((string) ($row[4] ?? ''));
                $col5 = trim((string) ($row[5] ?? ''));
                $col6 = trim((string) ($row[6] ?? ''));

                if ($col0 === '' && $col1 === '' && $col3 === '') {
                    continue;
                }

                $teacher = $defaultTeacher;
                $teacherName = $col0;

                if (! $teacher && $teacherName !== '') {
                    $teacher = $teachersByName->get(strtolower($teacherName))
                        ?? $teachersByName->first(fn ($t) => str_contains(strtolower($t->name), strtolower($teacherName)));
                }

                [$scheduleDate, $dayOfWeek] = $this->parseDateOrDay($row[1] ?? null);
                [$startTime, $endTime] = $this->parseTimeRange($col2);

                if (! $startTime) {
                    continue;
                }

                $payload = [
                    'teacher_id' => $teacher?->id,
                    'teacher_name' => $teacher?->name ?? ($teacherName !== '' ? $teacherName : 'Pengajar'),
                    'schedule_date' => $scheduleDate,
                    'day_of_week' => $dayOfWeek,
                    'start_time' => $startTime,
                    'end_time' => $endTime ?? $this->addMinutesToTime($startTime, 90),
                    'class_name' => $col3 !== '' ? $col3 : 'Kelas Pembelajaran',
                    'topic' => $col4 !== '' ? $col4 : '-',
                    'book_title' => $col5 !== '' ? $col5 : '-',
                    'student_count' => is_numeric($col6) ? max(1, (int) $col6) : 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                DB::table('teaching_schedules')->insert(array_intersect_key($payload, array_flip($validCols)));
                $inserted++;
            }
        } else {
            // Fallback sederhana untuk file PDF bila parser teks tersedia atau catatan jadwal tunggal
            if (! $defaultTeacher) {
                return back()->with('error', 'Untuk import file PDF, pilih nama Pengajar terlebih dahulu.');
            }

            $payload = [
                'teacher_id' => $defaultTeacher->id,
                'teacher_name' => $defaultTeacher->name,
                'schedule_date' => now()->timezone('Asia/Jakarta')->format('Y-m-d'),
                'day_of_week' => now()->timezone('Asia/Jakarta')->dayOfWeek,
                'start_time' => '09:00:00',
                'end_time' => '10:30:00',
                'class_name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'topic' => 'Jadwal Import PDF',
                'book_title' => '-',
                'student_count' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            DB::table('teaching_schedules')->insert(array_intersect_key($payload, array_flip($validCols)));
            $inserted++;
        }

        return back()->with('success', "Berhasil mengimpor {$inserted} jadwal mengajar.");
    }

    public function clearTeacher(int $teacherId)
    {
        if (Schema::hasTable('teaching_schedules')) {
            DB::table('teaching_schedules')
                ->where('teacher_id', $teacherId)
                ->delete();
        }

        return back()->with('success', 'Seluruh jadwal pengajar tersebut berhasil dihapus.');
    }

    public function clearAll()
    {
        if (Schema::hasTable('teaching_schedules')) {
            DB::table('teaching_schedules')->truncate();
        }

        return back()->with('success', 'Semua jadwal mengajar berhasil dikosongkan.');
    }

    public function destroy(int $id)
    {
        if (Schema::hasTable('teaching_schedules')) {
            DB::table('teaching_schedules')
                ->where('id', $id)
                ->delete();
        }

        return back()->with('success', 'Jadwal berhasil dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | PENGAJAR: KALENDER MINGGUAN & KELOLA JADWAL MENGAJAR
    |--------------------------------------------------------------------------
    */

    public function teacherIndex(Request $request)
    {
        $teacher = $request->user();
        abort_unless($teacher && strtolower((string) $teacher->role) === 'pengajar', 403);

        $weekStart = $this->resolveWeekStart($request->query('week'));
        $todayDateWib = now()->timezone('Asia/Jakarta')->format('Y-m-d');

        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->copy()->addDays($i);
            $weekDays[] = [
                'date' => $day->format('Y-m-d'),
                'day_short' => strtoupper($day->locale('en')->isoFormat('ddd')),
                'day_num' => (int) $day->format('j'),
                'day_of_week' => (int) $day->dayOfWeek,
                'is_today' => $day->format('Y-m-d') === $todayDateWib,
            ];
        }

        $assignedBooks = app(BookAssignmentAccess::class)
            ->books($teacher)
            ->orderBy('title')
            ->get(['id', 'title']);

        $assignedStudents = method_exists($teacher, 'assignedStudents')
            ? $teacher->assignedStudents()->where('users.role', 'murid')->orderBy('users.name')->get(['users.id', 'users.name'])
            : collect();

        $events = $this->loadTeacherSchedules($teacher);

        return view('pengajar.schedules.index', [
            'teacher' => $teacher,
            'weekStart' => $weekStart,
            'prevWeekParam' => $weekStart->copy()->subWeek()->format('Y-m-d'),
            'nextWeekParam' => $weekStart->copy()->addWeek()->format('Y-m-d'),
            'todayWeekParam' => now()->timezone('Asia/Jakarta')->startOfWeek(Carbon::SUNDAY)->format('Y-m-d'),
            'monthTitle' => $weekStart->copy()->locale('en')->isoFormat('MMMM YYYY'),
            'weekDays' => $weekDays,
            'hours' => range(7, 20),
            'events' => $events,
            'assignedBooks' => $assignedBooks,
            'assignedStudents' => $assignedStudents,
            'nowMinutesWib' => $this->currentMinutesWib(),
            'todayDateWib' => $todayDateWib,
        ]);
    }

    public function teacherStore(Request $request)
    {
        $teacher = $request->user();
        abort_unless($teacher && strtolower((string) $teacher->role) === 'pengajar', 403);

        $data = $request->validate([
            'schedule_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'class_name' => 'required|string|max:120',
            'topic' => 'nullable|string|max:160',
            'book_title' => 'nullable|string|max:160',
            'student_count' => 'nullable|integer|min:1|max:200',
            'color_theme' => 'nullable|in:blue,emerald,amber,rose,indigo',
        ], [
            'schedule_date.required' => 'Pilih tanggal jadwal terlebih dahulu.',
            'start_time.required' => 'Jam mulai wajib diisi.',
            'end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'class_name.required' => 'Nama kelas atau sesi wajib diisi.',
        ]);

        $dateStr = Carbon::parse($data['schedule_date'])->format('Y-m-d');
        $newItem = [
            'id' => uniqid('sch_', true),
            'schedule_date' => $dateStr,
            'start_time' => $data['start_time'].':00',
            'end_time' => $data['end_time'].':00',
            'class_name' => trim($data['class_name']),
            'topic' => trim((string) ($data['topic'] ?? '-')) ?: '-',
            'book_title' => trim((string) ($data['book_title'] ?? '-')) ?: '-',
            'student_count' => (int) ($data['student_count'] ?? 1),
            'color_theme' => $data['color_theme'] ?? 'blue',
        ];

        if (Schema::hasTable('teaching_schedules')) {
            $insert = [
                'teacher_id' => $teacher->id,
                'teacher_name' => $teacher->name,
                'schedule_date' => $dateStr,
                'day_of_week' => Carbon::parse($dateStr)->dayOfWeek,
                'start_time' => $newItem['start_time'],
                'end_time' => $newItem['end_time'],
                'class_name' => $newItem['class_name'],
                'topic' => $newItem['topic'],
                'book_title' => $newItem['book_title'],
                'student_count' => $newItem['student_count'],
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $validCols = Schema::getColumnListing('teaching_schedules');
            $filtered = array_intersect_key($insert, array_flip($validCols));
            DB::table('teaching_schedules')->insert($filtered);
        } else {
            $key = 'pengajar_schedules_'.$teacher->id;
            $list = session($key, []);
            $list[] = $newItem;
            session([$key => $list]);
        }

        return redirect()
            ->route('pengajar.schedules.index', [
                'week' => Carbon::parse($dateStr)->startOfWeek(Carbon::SUNDAY)->format('Y-m-d'),
            ])
            ->with('success', 'Jadwal mengajar berhasil ditambahkan.');

    }

    public function teacherDestroy(Request $request, string $scheduleId)
    {
        $teacher = $request->user();
        abort_unless($teacher && strtolower((string) $teacher->role) === 'pengajar', 403);

        if (Schema::hasTable('teaching_schedules') && is_numeric($scheduleId)) {
            DB::table('teaching_schedules')
                ->where('id', (int) $scheduleId)
                ->where('teacher_id', $teacher->id)
                ->delete();
        } else {
            $key = 'pengajar_schedules_'.$teacher->id;
            $list = array_values(array_filter(
                session($key, []),
                fn ($item) => (string) ($item['id'] ?? '') !== (string) $scheduleId
            ));
            session([$key => $list]);
        }

        return back()->with('success', 'Jadwal mengajar dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | INTERNAL HELPERS
    |--------------------------------------------------------------------------
    */

    private function resolveWeekStart(?string $weekParam): Carbon
    {
        $tz = 'Asia/Jakarta';
        if (! empty($weekParam)) {
            try {
                return Carbon::parse($weekParam, $tz)->startOfWeek(Carbon::SUNDAY);
            } catch (\Throwable $e) {
                // fallback ke minggu ini
            }
        }

        return now()->timezone($tz)->startOfWeek(Carbon::SUNDAY);
    }

    private function currentMinutesWib(): int
    {
        $now = now()->timezone('Asia/Jakarta');

        return ((int) $now->format('H')) * 60 + ((int) $now->format('i'));
    }

    private function loadTeacherSchedules($teacher): array
    {
        $events = [];

        if (Schema::hasTable('teaching_schedules')) {
            $rows = DB::table('teaching_schedules')
                ->where(function ($q) use ($teacher) {
                    $q->where('teacher_id', $teacher->id)
                        ->orWhere('teacher_name', 'like', '%'.$teacher->name.'%');
                })
                ->orderBy('start_time')
                ->get();

            foreach ($rows as $r) {
                $startHm = substr((string) ($r->start_time ?? '08:00:00'), 0, 5);
                $endHm = substr((string) ($r->end_time ?? '09:30:00'), 0, 5);
                $events[] = [
                    'id' => (string) $r->id,
                    'schedule_date' => ! empty($r->schedule_date) ? Carbon::parse($r->schedule_date)->format('Y-m-d') : null,
                    'day_of_week' => isset($r->day_of_week) ? (int) $r->day_of_week : null,
                    'start_time' => $startHm,
                    'end_time' => $endHm,
                    'start_minutes' => $this->timeToMinutes($startHm),
                    'end_minutes' => max($this->timeToMinutes($startHm) + 30, $this->timeToMinutes($endHm)),
                    'class_name' => (string) ($r->class_name ?? 'Sesi Kelas'),
                    'topic' => (string) ($r->topic ?? '-'),
                    'book_title' => (string) ($r->book_title ?? '-'),
                    'student_count' => (int) ($r->student_count ?? 1),
                    'color_theme' => 'blue',
                ];
            }
        }

        $sessionList = session('pengajar_schedules_'.$teacher->id, []);
        foreach ($sessionList as $s) {
            $startHm = substr((string) ($s['start_time'] ?? '09:00'), 0, 5);
            $endHm = substr((string) ($s['end_time'] ?? '10:00'), 0, 5);
            $events[] = [
                'id' => (string) ($s['id'] ?? ''),
                'schedule_date' => $s['schedule_date'] ?? null,
                'day_of_week' => isset($s['schedule_date']) ? Carbon::parse($s['schedule_date'])->dayOfWeek : null,
                'start_time' => $startHm,
                'end_time' => $endHm,
                'start_minutes' => $this->timeToMinutes($startHm),
                'end_minutes' => max($this->timeToMinutes($startHm) + 30, $this->timeToMinutes($endHm)),
                'class_name' => (string) ($s['class_name'] ?? 'Sesi Kelas'),
                'topic' => (string) ($s['topic'] ?? '-'),
                'book_title' => (string) ($s['book_title'] ?? '-'),
                'student_count' => (int) ($s['student_count'] ?? 1),
                'color_theme' => (string) ($s['color_theme'] ?? 'blue'),
            ];
        }

        return $events;
    }

    private function timeToMinutes(string $hm): int
    {
        $parts = explode(':', $hm);
        $h = isset($parts[0]) ? (int) $parts[0] : 8;
        $m = isset($parts[1]) ? (int) $parts[1] : 0;

        return ($h * 60) + $m;
    }

    private function parseDateOrDay($raw): array
    {
        if (is_numeric($raw)) {
            $dt = Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw));

            return [$dt->format('Y-m-d'), $dt->dayOfWeek];
        }

        $str = trim((string) ($raw ?? ''));
        if ($str === '') {
            return [null, null];
        }

        $dayMap = [
            'minggu' => 0, 'sunday' => 0, 'sun' => 0,
            'senin' => 1, 'monday' => 1, 'mon' => 1,
            'selasa' => 2, 'tuesday' => 2, 'tue' => 2,
            'rabu' => 3, 'wednesday' => 3, 'wed' => 3,
            'kamis' => 4, 'thursday' => 4, 'thu' => 4,
            'jumat' => 5, 'friday' => 5, 'fri' => 5,
            'sabtu' => 6, 'saturday' => 6, 'sat' => 6,
        ];

        $lower = strtolower($str);
        if (isset($dayMap[$lower])) {
            return [null, $dayMap[$lower]];
        }

        try {
            $dt = Carbon::parse($str);

            return [$dt->format('Y-m-d'), $dt->dayOfWeek];
        } catch (\Throwable $e) {
            return [null, null];
        }
    }

    private function parseTimeRange(string $raw): array
    {
        $clean = str_replace('.', ':', trim($raw));
        if (preg_match('/(\d{1,2}:\d{2})\s*[-–to]+\s*(\d{1,2}:\d{2})/i', $clean, $m)) {
            return [
                Carbon::parse($m[1])->format('H:i:s'),
                Carbon::parse($m[2])->format('H:i:s'),
            ];
        }

        if (preg_match('/(\d{1,2}:\d{2})/', $clean, $m)) {
            return [Carbon::parse($m[1])->format('H:i:s'), null];
        }

        return [null, null];
    }

    private function addMinutesToTime(string $hms, int $minutes): string
    {
        return Carbon::parse($hms)->addMinutes($minutes)->format('H:i:s');
    }
}

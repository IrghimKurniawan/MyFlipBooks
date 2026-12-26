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
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TeachingScheduleController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | WRM & AA: MANAJEMEN, FILTER BULAN & BAHASA, EDIT, IMPORT & HARI LIBUR
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $languages = config('quiz.languages', []);

        $userCols = ['id', 'name', 'email'];
        $hasLanguageCol = Schema::hasColumn('users', 'language');
        if ($hasLanguageCol) {
            $userCols[] = 'language';
        }

        $selectedLanguage = trim((string) $request->query('language', ''));
        $selectedMonth = trim((string) $request->query('month', now()->timezone('Asia/Jakarta')->format('Y-m')));
        if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = now()->timezone('Asia/Jakarta')->format('Y-m');
        }

        $allTeachers = User::query()
            ->whereRaw('LOWER(role) = ?', ['pengajar'])
            ->orderBy('name')
            ->get($userCols);

        $teachersQuery = User::query()
            ->whereRaw('LOWER(role) = ?', ['pengajar'])
            ->orderBy('name');

        if ($hasLanguageCol && $selectedLanguage !== '') {
            $teachersQuery->where('language', $selectedLanguage);
        }

        $teachers = $teachersQuery->get($userCols);

        $availableLanguages = $hasLanguageCol
            ? User::query()
                ->whereRaw('LOWER(role) = ?', ['pengajar'])
                ->whereNotNull('language')
                ->where('language', '!=', '')
                ->distinct()
                ->orderBy('language')
                ->pluck('language')
                ->all()
            : [];

        $allSchedules = Schema::hasTable('teaching_schedules')
            ? DB::table('teaching_schedules')
                ->orderBy('schedule_date')
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
            : collect();

        $holidays = Schema::hasTable('academic_holidays')
            ? DB::table('academic_holidays')
                ->orderBy('holiday_date')
                ->get()
            : collect();

        $schedules = $allSchedules->filter(function ($s) use ($selectedMonth) {
            if (empty($s->schedule_date)) {
                return true;
            }

            return str_starts_with((string) $s->schedule_date, $selectedMonth);
        })->values();

        $availableMonths = collect([
            now()->timezone('Asia/Jakarta')->format('Y-m'),
            now()->timezone('Asia/Jakarta')->addMonth()->format('Y-m'),
            $selectedMonth,
        ]);
        foreach ($allSchedules as $s) {
            if (!empty($s->schedule_date)) {
                $availableMonths->push(substr((string) $s->schedule_date, 0, 7));
            }
        }
        $availableMonths = $availableMonths->filter()->unique()->sort()->values()->all();

        $teacherStats = [];
        foreach ($schedules as $s) {
            $tid = (int) ($s->teacher_id ?? 0);
            if (!$tid) {
                continue;
            }

            $sParts = explode(':', substr((string) ($s->start_time ?? '00:00'), 0, 5));
            $eParts = explode(':', substr((string) ($s->end_time ?? '00:00'), 0, 5));
            $sMin = ((int) ($sParts[0] ?? 0)) * 60 + ((int) ($sParts[1] ?? 0));
            $eMin = ((int) ($eParts[0] ?? 0)) * 60 + ((int) ($eParts[1] ?? 0));
            $durMin = max(0, $eMin - $sMin);

            if (!isset($teacherStats[$tid])) {
                $teacherStats[$tid] = ['count' => 0, 'minutes' => 0];
            }
            $teacherStats[$tid]['count']++;
            $teacherStats[$tid]['minutes'] += $durMin;
        }

        return view('schedules.index', [
            'teachers' => $teachers,
            'allTeachers' => $allTeachers,
            'schedules' => $schedules,
            'allSchedules' => $allSchedules,
            'holidays' => $holidays,
            'selectedLanguage' => $selectedLanguage,
            'selectedMonth' => $selectedMonth,
            'availableMonths' => $availableMonths,
            'languages' => $languages,
            'availableLanguages' => $availableLanguages,
            'teacherStats' => $teacherStats,
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'schedule_file' => 'required|file|mimes:xlsx,xls,csv,pdf|max:10240',
            'teacher_id' => 'required|integer|exists:users,id',
            'target_month' => 'required|date_format:Y-m',
        ], [
            'schedule_file.required' => 'File jadwal wajib dipilih.',
            'schedule_file.mimes' => 'Format file harus Excel (.xlsx, .xls, .csv) atau PDF.',
            'teacher_id.required' => 'Pengajar wajib ditentukan.',
            'target_month.required' => 'Bulan jadwal wajib dipilih.',
        ]);

        if (!Schema::hasTable('teaching_schedules')) {
            return back()->with('error', 'Tabel teaching_schedules belum tersedia di database.');
        }

        $file = $request->file('schedule_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $defaultTeacher = User::query()->findOrFail((int) $request->teacher_id);
        $targetMonthStr = $request->target_month;
        [$targetYear, $targetMonth] = array_map('intval', explode('-', $targetMonthStr));

        $teachersByName = User::query()
            ->whereRaw('LOWER(role) = ?', ['pengajar'])
            ->get(['id', 'name'])
            ->keyBy(fn($u) => strtolower(trim((string) $u->name)));

        $validCols = Schema::getColumnListing('teaching_schedules');
        $holidayDates = $this->getHolidayDateList();
        $inserted = 0;

        if (in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getSheetByName('Jadwal_Desember_2026')
                ?? $spreadsheet->getActiveSheet();

            $row2 = $sheet->rangeToArray('A2:K2', null, true, true, false)[0] ?? [];
            $row2Text = strtolower(implode(' ', array_map('strval', $row2)));
            $isMatrixFormat = str_contains($row2Text, 'senin') && str_contains($row2Text, 'jam');

            if ($isMatrixFormat) {
                $inserted = $this->importMatrixSheet($sheet, $defaultTeacher, $teachersByName, $validCols, $targetYear, $targetMonth, $holidayDates);
            } else {
                $rows = $sheet->toArray(null, true, true, false);
                foreach ($rows as $idx => $row) {
                    if ($idx === 0) {
                        continue;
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

                    [$scheduleDate, $dayOfWeek] = $this->parseDateOrDay($row[1] ?? null);
                    [$startTime, $endTime] = $this->parseTimeRange($col2);

                    if (!$startTime) {
                        continue;
                    }

                    $className = $col3 !== '' ? $col3 : 'Kelas Pembelajaran';
                    $category = $this->detectClassCategory($className);
                    $baseTopic = $col4 !== '' ? $col4 : 'Sesi Kelas';
                    $topicLabel = str_contains($baseTopic, $category)
                        ? $baseTopic
                        : trim("{$baseTopic} · {$category}");

                    $datesToInsert = $scheduleDate
                        ? [$scheduleDate]
                        : ($dayOfWeek !== null
                            ? $this->getDatesForWeekdayInMonth($targetYear, $targetMonth, $dayOfWeek)
                            : [$targetMonthStr . '-01']);

                    foreach ($datesToInsert as $dStr) {
                        if (in_array($dStr, $holidayDates, true)) {
                            continue;
                        }

                        $payload = [
                            'teacher_id' => $defaultTeacher->id,
                            'teacher_name' => $defaultTeacher->name,
                            'schedule_date' => $dStr,
                            'day_of_week' => $dayOfWeek ?? Carbon::parse($dStr)->dayOfWeek,
                            'start_time' => $startTime,
                            'end_time' => $endTime ?? $this->addMinutesToTime($startTime, 90),
                            'class_name' => $className,
                            'topic' => $topicLabel,
                            'book_title' => $col5 !== '' ? $col5 : '-',
                            'student_count' => is_numeric($col6) ? max(1, (int) $col6) : 1,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];

                        DB::table('teaching_schedules')->insert(array_intersect_key($payload, array_flip($validCols)));
                        $inserted++;
                    }
                }
            }
        } else {
            $firstDate = $targetMonthStr . '-01';
            if (!in_array($firstDate, $holidayDates, true)) {
                $payload = [
                    'teacher_id' => $defaultTeacher->id,
                    'teacher_name' => $defaultTeacher->name,
                    'schedule_date' => $firstDate,
                    'day_of_week' => Carbon::parse($firstDate)->dayOfWeek,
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
        }

        $monthLabel = Carbon::create($targetYear, $targetMonth, 1)->locale('id')->isoFormat('MMMM YYYY');

        return redirect()
            ->route('schedules.index', [
                'month' => $targetMonthStr,
                'language' => $request->input('redirect_language') ?: null,
            ])
            ->with('success', "Berhasil mengimpor {$inserted} jadwal mengajar untuk {$defaultTeacher->name} pada bulan {$monthLabel}. Tanggal libur nasional otomatis dilewati.");
    }

    public function update(Request $request, int $id)
    {
        if (!Schema::hasTable('teaching_schedules')) {
            return back()->with('error', 'Tabel teaching_schedules belum tersedia di database.');
        }

        $data = $request->validate([
            'schedule_date' => 'nullable|date',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'class_name' => 'required|string|max:120',
            'topic' => 'nullable|string|max:160',
            'book_title' => 'nullable|string|max:160',
            'student_count' => 'nullable|integer|min:1|max:200',
        ]);

        $payload = [
            'schedule_date' => !empty($data['schedule_date']) ? Carbon::parse($data['schedule_date'])->format('Y-m-d') : null,
            'day_of_week' => isset($data['day_of_week']) && $data['day_of_week'] !== '' ? (int) $data['day_of_week'] : null,
            'start_time' => $data['start_time'] . ':00',
            'end_time' => $data['end_time'] . ':00',
            'class_name' => trim($data['class_name']),
            'topic' => trim((string) ($data['topic'] ?? '-')) ?: '-',
            'book_title' => trim((string) ($data['book_title'] ?? '-')) ?: '-',
            'student_count' => (int) ($data['student_count'] ?? 1),
            'updated_at' => now(),
        ];

        $validCols = Schema::getColumnListing('teaching_schedules');
        DB::table('teaching_schedules')
            ->where('id', $id)
            ->update(array_intersect_key($payload, array_flip($validCols)));

        return back()->with('success', 'Jadwal mengajar berhasil diperbarui.');
    }

    public function clearTeacher(Request $request, int $teacherId)
    {
        if (Schema::hasTable('teaching_schedules')) {
            $q = DB::table('teaching_schedules')->where('teacher_id', $teacherId);
            $month = trim((string) $request->input('month', ''));
            if (preg_match('/^\d{4}-\d{2}$/', $month)) {
                $q->where(function ($sub) use ($month) {
                    $sub->where('schedule_date', 'like', $month . '%')
                        ->orWhereNull('schedule_date');
                });
            }
            $q->delete();
        }

        return back()->with('success', 'Jadwal pengajar pada bulan tersebut berhasil dihapus.');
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
    | KALENDER AKADEMIK / HARI LIBUR NASIONAL (KHUSUS WRM / ADMIN)
    |--------------------------------------------------------------------------
    */

    public function importHolidays(Request $request)
    {
        abort_unless(in_array(strtolower((string) auth()->user()->role), ['wrm', 'admin'], true), 403, 'Hanya WRM yang dapat mengelola Kalender Akademik.');

        $request->validate([
            'holiday_file' => 'nullable|file|mimes:pdf,xlsx,xls,csv|max:10240',
            'preset_year' => 'nullable|in:2026,2027',
        ]);

        if (!Schema::hasTable('academic_holidays')) {
            return back()->with('error', 'Tabel academic_holidays belum tersedia. Jalankan php artisan migrate terlebih dahulu.');
        }

        $parsed = [];

        if ($request->filled('preset_year')) {
            $parsed = $request->input('preset_year') === '2026'
                ? $this->presetPesertaHolidays2026()
                : $this->presetPesertaHolidays2027();
        } elseif ($request->hasFile('holiday_file')) {
            $file = $request->file('holiday_file');
            $ext = strtolower($file->getClientOriginalExtension());
            $originalName = strtoupper($file->getClientOriginalName());

            if (in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
                $spreadsheet = IOFactory::load($file->getRealPath());
                $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
                foreach ($rows as $idx => $row) {
                    if ($idx === 0) {
                        continue;
                    }
                    $rawDate = $row[0] ?? null;
                    $title = trim((string) ($row[1] ?? 'Hari Libur Nasional'));
                    [$dStr] = $this->parseDateOrDay($rawDate);
                    if ($dStr) {
                        $parsed[$dStr] = $title !== '' ? $title : 'Hari Libur Nasional';
                    }
                }
            } elseif ($ext === 'pdf') {
                $pdfText = '';
                if (class_exists(\Smalot\PdfParser\Parser::class)) {
                    $parser = new \Smalot\PdfParser\Parser;
                    $pdfText = strtoupper($parser->parseFile($file->getRealPath())->getText());
                }

                if (str_contains($pdfText, '2026') || str_contains($originalName, '2026')) {
                    $parsed = $this->presetPesertaHolidays2026();
                } elseif (str_contains($pdfText, '2027') || str_contains($originalName, '2027')) {
                    $parsed = $this->presetPesertaHolidays2027();
                }
            }
        }

        if (empty($parsed)) {
            return back()->with('error', 'Tidak ada tanggal libur yang terbaca. Gunakan file PDF 2026/2027, Excel, atau tombol preset.');
        }

        $saved = 0;
        foreach ($parsed as $dateStr => $title) {
            DB::table('academic_holidays')->updateOrInsert(
                ['holiday_date' => $dateStr],
                [
                    'title' => $title,
                    'year' => substr($dateStr, 0, 4),
                    'target_group' => 'peserta',
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
            $saved++;
        }

        $removedSchedules = 0;
        if (Schema::hasTable('teaching_schedules')) {
            $removedSchedules = DB::table('teaching_schedules')
                ->whereIn('schedule_date', array_keys($parsed))
                ->delete();
        }

        return back()->with('success', "Berhasil menyimpan {$saved} hari libur peserta. {$removedSchedules} jadwal kelas yang bertepatan dengan tanggal libur otomatis dihapus.");
    }

    public function storeHoliday(Request $request)
    {
        abort_unless(in_array(strtolower((string) auth()->user()->role), ['wrm', 'admin'], true), 403, 'Hanya WRM yang dapat mengelola Kalender Akademik.');

        if (!Schema::hasTable('academic_holidays')) {
            return back()->with('error', 'Tabel academic_holidays belum tersedia. Jalankan php artisan migrate terlebih dahulu.');
        }

        $data = $request->validate([
            'holiday_date' => 'required|date',
            'title' => 'required|string|max:180',
        ]);

        $dateStr = Carbon::parse($data['holiday_date'])->format('Y-m-d');

        DB::table('academic_holidays')->updateOrInsert(
            ['holiday_date' => $dateStr],
            [
                'title' => trim($data['title']),
                'year' => substr($dateStr, 0, 4),
                'target_group' => 'peserta',
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        $removedSchedules = 0;
        if (Schema::hasTable('teaching_schedules')) {
            $removedSchedules = DB::table('teaching_schedules')
                ->where('schedule_date', $dateStr)
                ->delete();
        }

        return back()->with('success', "Hari libur {$dateStr} ditambahkan. {$removedSchedules} jadwal pada tanggal tersebut otomatis dihapus.");
    }

    public function updateHoliday(Request $request, int $id)
    {
        abort_unless(in_array(strtolower((string) auth()->user()->role), ['wrm', 'admin'], true), 403, 'Hanya WRM yang dapat mengelola Kalender Akademik.');

        if (!Schema::hasTable('academic_holidays')) {
            return back()->with('error', 'Tabel academic_holidays belum tersedia.');
        }

        $data = $request->validate([
            'holiday_date' => 'required|date',
            'title' => 'required|string|max:180',
        ]);

        $exists = DB::table('academic_holidays')->where('id', $id)->first();
        if (!$exists) {
            return back()->with('error', 'Data hari libur tidak ditemukan.');
        }

        $dateStr = Carbon::parse($data['holiday_date'])->format('Y-m-d');

        $duplicate = DB::table('academic_holidays')
            ->where('holiday_date', $dateStr)
            ->where('id', '!=', $id)
            ->exists();

        if ($duplicate) {
            return back()->with('error', 'Tanggal tersebut sudah terdaftar sebagai hari libur lain.');
        }

        DB::table('academic_holidays')
            ->where('id', $id)
            ->update([
                'holiday_date' => $dateStr,
                'title' => trim($data['title']),
                'year' => substr($dateStr, 0, 4),
                'updated_at' => now(),
            ]);

        $removedSchedules = 0;
        if (Schema::hasTable('teaching_schedules')) {
            $removedSchedules = DB::table('teaching_schedules')
                ->where('schedule_date', $dateStr)
                ->delete();
        }

        return back()->with('success', "Tanggal hari libur berhasil diperbarui ke {$dateStr}. {$removedSchedules} jadwal kelas pada tanggal tersebut otomatis dihapus.");
    }

    public function destroyHoliday(int $id)
    {
        abort_unless(in_array(strtolower((string) auth()->user()->role), ['wrm', 'admin'], true), 403, 'Hanya WRM yang dapat mengelola Kalender Akademik.');

        if (Schema::hasTable('academic_holidays')) {
            DB::table('academic_holidays')->where('id', $id)->delete();
        }

        return back()->with('success', 'Hari libur berhasil dihapus.');
    }

    /*
    |--------------------------------------------------------------------------
    | PENGAJAR: KALENDER VIEW-ONLY + ISI / UPDATE MATERI AJAR
    |--------------------------------------------------------------------------
    */

    public function teacherIndex(Request $request)
    {
        $teacher = $request->user();
        abort_unless($teacher && strtolower((string) $teacher->role) === 'pengajar', 403);

        $weekStart = $this->resolveWeekStart($request->query('week'));
        $todayDateWib = now()->timezone('Asia/Jakarta')->format('Y-m-d');

        $holidayMap = [];
        if (Schema::hasTable('academic_holidays')) {
            $holidayMap = DB::table('academic_holidays')
                ->pluck('title', 'holiday_date')
                ->mapWithKeys(fn($title, $date) => [substr((string) $date, 0, 10) => (string) $title])
                ->all();
        }

        if (empty($holidayMap)) {
            $yearInt = (int) $weekStart->format('Y');
            $holidayMap = $yearInt === 2027
                ? $this->presetPesertaHolidays2027()
                : $this->presetPesertaHolidays2026();
        }

        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->copy()->addDays($i);
            $dateStr = $day->format('Y-m-d');
            $weekDays[] = [
                'date' => $dateStr,
                'day_short' => strtoupper($day->locale('en')->isoFormat('ddd')),
                'day_num' => (int) $day->format('j'),
                'day_of_week' => (int) $day->dayOfWeek,
                'is_today' => $dateStr === $todayDateWib,
                'is_holiday' => isset($holidayMap[$dateStr]),
                'holiday_title' => $holidayMap[$dateStr] ?? null,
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

        $totalMinutesAll = 0;
        $totalMinutesWeek = 0;
        $weekDatesSet = array_column($weekDays, 'date');
        $weekDowSet = array_column($weekDays, 'day_of_week');

        foreach ($events as $ev) {
            $dur = max(0, (int) ($ev['duration_minutes'] ?? 0));
            $totalMinutesAll += $dur;

            $inThisWeek = (!empty($ev['schedule_date']) && in_array($ev['schedule_date'], $weekDatesSet, true))
                || (empty($ev['schedule_date']) && isset($ev['day_of_week']) && in_array((int) $ev['day_of_week'], $weekDowSet, true));

            if ($inThisWeek) {
                $totalMinutesWeek += $dur;
            }
        }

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
            'totalSessionsAll' => round($totalMinutesAll / 60, 2),
            'totalSessionsWeek' => round($totalMinutesWeek / 60, 2),
            'holidayMap' => $holidayMap,
        ]);
    }

    /**
     * Pengajar hanya boleh mengisi/mengupdate materi (topic & book_title) pada jadwal miliknya.
     */
    public function teacherUpdate(Request $request, int $scheduleId)
    {
        $teacher = $request->user();
        abort_unless($teacher && strtolower((string) $teacher->role) === 'pengajar', 403);

        if (!Schema::hasTable('teaching_schedules')) {
            return back()->with('error', 'Tabel teaching_schedules belum tersedia di database.');
        }

        $validated = $request->validate([
            'book_title' => 'nullable|string|max:255',
            'topic' => 'required|string|max:1000',
        ], [
            'topic.required' => 'Materi / topik mengajar wajib diisi.',
        ]);

        $schedule = DB::table('teaching_schedules')
            ->where('id', $scheduleId)
            ->where(function ($q) use ($teacher) {
                $q->where('teacher_id', $teacher->id)
                    ->orWhere('teacher_name', 'like', '%' . $teacher->name . '%');
            })
            ->first();

        if (!$schedule) {
            return back()->with('error', 'Jadwal tidak ditemukan atau bukan milik Anda.');
        }

        $payload = [
            'book_title' => trim((string) ($validated['book_title'] ?? '')) ?: '-',
            'topic' => trim($validated['topic']),
            'updated_at' => now(),
        ];

        $validCols = Schema::getColumnListing('teaching_schedules');
        DB::table('teaching_schedules')
            ->where('id', $scheduleId)
            ->update(array_intersect_key($payload, array_flip($validCols)));

        return back()->with('success', 'Materi mengajar berhasil disimpan.');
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
        ]);

        $dateStr = Carbon::parse($data['schedule_date'])->format('Y-m-d');
        $newItem = [
            'id' => uniqid('sch_', true),
            'schedule_date' => $dateStr,
            'day_of_week' => Carbon::parse($dateStr)->dayOfWeek,
            'start_time' => $data['start_time'] . ':00',
            'end_time' => $data['end_time'] . ':00',
            'class_name' => trim($data['class_name']),
            'topic' => trim((string) ($data['topic'] ?? '-')) ?: '-',
            'book_title' => trim((string) ($data['book_title'] ?? '-')) ?: '-',
            'student_count' => (int) ($data['student_count'] ?? 1),
            'color_theme' => $data['color_theme'] ?? 'blue',
        ];

        $this->persistTeacherScheduleItem($teacher, $newItem);

        return redirect()
            ->route('pengajar.schedules.index', [
                'week' => Carbon::parse($dateStr)->startOfWeek(Carbon::SUNDAY)->format('Y-m-d'),
            ])
            ->with('success', 'Jadwal mengajar berhasil ditambahkan.');
    }

    public function teacherImport(Request $request)
    {
        $teacher = $request->user();
        abort_unless($teacher && strtolower((string) $teacher->role) === 'pengajar', 403);

        $request->validate([
            'schedule_excel' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        $file = $request->file('schedule_excel');
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getSheetByName('Jadwal_Desember_2026')
            ?? $spreadsheet->getActiveSheet();

        $row2 = $sheet->rangeToArray('A2:K2', null, true, true, false)[0] ?? [];
        $row2Text = strtolower(implode(' ', array_map('strval', $row2)));
        $isMatrixFormat = str_contains($row2Text, 'senin') && str_contains($row2Text, 'jam');
        $holidayDates = $this->getHolidayDateList();

        if ($isMatrixFormat) {
            $validCols = Schema::hasTable('teaching_schedules')
                ? Schema::getColumnListing('teaching_schedules')
                : [];
            $teachersByName = collect([strtolower(trim($teacher->name)) => $teacher]);
            $inserted = $this->importMatrixSheet($sheet, $teacher, $teachersByName, $validCols, null, null, $holidayDates);

            return redirect()
                ->route('pengajar.schedules.index')
                ->with('success', "Berhasil mengimpor {$inserted} jadwal mengajar dari matriks Excel.");
        }

        $rows = $sheet->toArray(null, true, true, false);
        $inserted = 0;
        $firstImportedDate = null;

        foreach ($rows as $idx => $row) {
            if ($idx === 0) {
                continue;
            }

            $rawDate = $row[0] ?? null;
            $rawStart = $row[1] ?? null;
            $rawEnd = $row[2] ?? null;
            $className = trim((string) ($row[3] ?? ''));
            $topic = trim((string) ($row[4] ?? ''));
            $bookTitle = trim((string) ($row[5] ?? ''));
            $studentCount = $row[6] ?? 1;

            if ($className === '' || str_starts_with(strtolower($className), 'contoh')) {
                continue;
            }

            [$scheduleDate, $dayOfWeek] = $this->parseDateOrDay($rawDate);
            if ($scheduleDate && in_array($scheduleDate, $holidayDates, true)) {
                continue;
            }

            $startTime = $this->parseSingleTime($rawStart);
            $endTime = $this->parseSingleTime($rawEnd);

            if (!$startTime && is_string($rawStart)) {
                [$startTime, $parsedEnd] = $this->parseTimeRange($rawStart);
                if ($parsedEnd) {
                    $endTime = $parsedEnd;
                }
            }

            if (!$startTime) {
                continue;
            }

            if (!$endTime || $endTime <= $startTime) {
                $endTime = $this->addMinutesToTime($startTime, 30);
            }

            $dateStr = $scheduleDate ?: now()->timezone('Asia/Jakarta')->format('Y-m-d');
            if (!$firstImportedDate) {
                $firstImportedDate = $dateStr;
            }

            $category = $this->detectClassCategory($className);
            $topicLabel = $topic !== '' ? "{$topic} · {$category}" : $category;

            $newItem = [
                'id' => uniqid('sch_', true),
                'schedule_date' => $scheduleDate,
                'day_of_week' => $dayOfWeek ?? Carbon::parse($dateStr)->dayOfWeek,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'class_name' => $className,
                'topic' => $topicLabel,
                'book_title' => $bookTitle !== '' ? $bookTitle : 'Modul Pembelajaran',
                'student_count' => is_numeric($studentCount) ? max(1, (int) $studentCount) : 1,
                'color_theme' => match ($category) {
                    'KOL' => 'blue',
                    'PR' => 'rose',
                    default => 'emerald',
                },
            ];

            $this->persistTeacherScheduleItem($teacher, $newItem);
            $inserted++;
        }

        $targetWeek = $firstImportedDate
            ? Carbon::parse($firstImportedDate)->startOfWeek(Carbon::SUNDAY)->format('Y-m-d')
            : now()->timezone('Asia/Jakarta')->startOfWeek(Carbon::SUNDAY)->format('Y-m-d');

        return redirect()
            ->route('pengajar.schedules.index', ['week' => $targetWeek])
            ->with('success', "Berhasil mengimpor {$inserted} jadwal mengajar dari file Excel.");
    }

    public function teacherTemplate(Request $request)
    {
        $teacher = $request->user();
        abort_unless($teacher && strtolower((string) $teacher->role) === 'pengajar', 403);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Jadwal Mengajar');

        $headers = [
            'Tanggal (YYYY-MM-DD)',
            'Jam_Mulai (HH:MM)',
            'Jam_Selesai (HH:MM)',
            'Nama_Kelas',
            'Topik_Materi',
            'Buku_Materi',
            'Jumlah_Murid',
        ];

        $sheet->fromArray($headers, null, 'A1');

        $sampleRows = [
            ['2026-12-01', '10:00', '10:30', 'HAPPY (OFF/PS)', 'Sesi 1', 'Modul Pembelajaran 1', 1],
            ['2026-12-01', '11:00', '11:30', 'HAPPY (OFF/PS)', 'Sesi 2', 'Modul Pembelajaran 1', 1],
            ['2026-12-01', '13:00', '13:30', 'TAG JP JR REG', 'Sesi Siang', 'Modul Pembelajaran 1', 1],
        ];

        $sheet->fromArray($sampleRows, null, 'A2');

        $sheet->getStyle('A1:G1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '120D54'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        foreach (range('A', 'G') as $colLetter) {
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'Template_Jadwal_Mengajar.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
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
            $key = 'pengajar_schedules_' . $teacher->id;
            $list = array_values(array_filter(
                session($key, []),
                fn($item) => (string) ($item['id'] ?? '') !== (string) $scheduleId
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

    private function getHolidayDateList(): array
    {
        if (!Schema::hasTable('academic_holidays')) {
            return [];
        }

        return DB::table('academic_holidays')
            ->pluck('holiday_date')
            ->map(fn($d) => substr((string) $d, 0, 10))
            ->all();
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

    private function extractMonthYearFromTitle(string $title): array
    {
        $monthMap = [
            'januari' => 1,
            'january' => 1,
            'februari' => 2,
            'february' => 2,
            'maret' => 3,
            'march' => 3,
            'april' => 4,
            'mei' => 5,
            'may' => 5,
            'juni' => 6,
            'june' => 6,
            'juli' => 7,
            'july' => 7,
            'agustus' => 8,
            'august' => 8,
            'september' => 9,
            'oktober' => 10,
            'october' => 10,
            'november' => 11,
            'desember' => 12,
            'december' => 12,
        ];

        $lower = strtolower($title);
        $now = now()->timezone('Asia/Jakarta');
        $year = $now->year;
        $month = $now->month;

        if (preg_match('/\b(20\d{2})\b/', $lower, $ym)) {
            $year = (int) $ym[1];
        }

        foreach ($monthMap as $name => $num) {
            if (str_contains($lower, $name)) {
                $month = $num;
                break;
            }
        }

        return [$year, $month];
    }

    private function getDatesForWeekdayInMonth(int $year, int $month, int $dayOfWeek): array
    {
        $dates = [];
        $cursor = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta');
        $endOfMonth = $cursor->copy()->endOfMonth();

        while ($cursor->lte($endOfMonth)) {
            if ((int) $cursor->dayOfWeek === $dayOfWeek) {
                $dates[] = $cursor->format('Y-m-d');
            }
            $cursor->addDay();
        }

        return $dates;
    }

    private function detectClassCategory(string $className, ?string $fillRgb = null): string
    {
        $upper = strtoupper($className);

        if (preg_match('/\bKOL\b/', $upper)) {
            return 'KOL';
        }
        if (preg_match('/\bPR\b|PREMIERE/', $upper)) {
            return 'PR';
        }
        if (preg_match('/\b(JR|AD|REG|REGULER)\b/', $upper)) {
            return 'Reguler';
        }

        $fillHex = strtoupper(substr((string) $fillRgb, -6));

        return match ($fillHex) {
            '9FC5E8' => 'KOL',
            'F4CCCC' => 'PR',
            'B6D7A8' => 'Reguler',
            default => 'Reguler',
        };
    }

    private function importMatrixSheet($sheet, $defaultTeacher, $teachersByName, array $validCols, ?int $overrideYear = null, ?int $overrideMonth = null, array $holidayDates = []): int
    {
        if ($overrideYear && $overrideMonth) {
            $targetYear = $overrideYear;
            $targetMonth = $overrideMonth;
        } else {
            $titleCell = trim((string) $sheet->getCell('A1')->getFormattedValue());
            [$targetYear, $targetMonth] = $this->extractMonthYearFromTitle($titleCell);
        }

        $dayColMap = [
            'E' => ['dow' => 1, 'label' => 'Senin'],
            'F' => ['dow' => 2, 'label' => 'Selasa'],
            'G' => ['dow' => 3, 'label' => 'Rabu'],
            'H' => ['dow' => 4, 'label' => 'Kamis'],
            'I' => ['dow' => 5, 'label' => 'Jumat'],
            'J' => ['dow' => 6, 'label' => 'Sabtu'],
            'K' => ['dow' => 0, 'label' => 'Minggu'],
        ];

        $mergeMap = [];
        $skipCoords = [];
        foreach ($sheet->getMergeCells() as $range) {
            if (!preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $range, $m)) {
                continue;
            }
            $startCol = $m[1];
            $startRow = (int) $m[2];
            $endCol = $m[3];
            $endRow = (int) $m[4];

            if ($startCol === $endCol && isset($dayColMap[$startCol]) && $startRow >= 4) {
                $mergeMap[$startCol . $startRow] = $endRow;
                for ($r = $startRow + 1; $r <= $endRow; $r++) {
                    $skipCoords[$startCol . $r] = true;
                }
            }
        }

        $highestRow = $sheet->getHighestDataRow();
        $currentLanguage = '';
        $inserted = 0;

        for ($row = 4; $row <= $highestRow; $row++) {
            $langCell = trim((string) $sheet->getCell('C' . $row)->getFormattedValue());
            $jamCell = trim((string) $sheet->getCell('D' . $row)->getFormattedValue());

            if ($langCell !== '') {
                $currentLanguage = $langCell;
            }

            [$slotStart, $slotEnd] = $this->parseTimeRange($jamCell);
            if (!$slotStart) {
                continue;
            }

            foreach ($dayColMap as $colLetter => $dayInfo) {
                $coord = $colLetter . $row;
                if (isset($skipCoords[$coord])) {
                    continue;
                }

                $val = trim((string) $sheet->getCell($coord)->getFormattedValue());
                if ($val === '' || strtoupper($val) === 'OFF') {
                    continue;
                }

                $endRow = $mergeMap[$coord] ?? $row;
                $endTime = $slotEnd;
                if ($endRow > $row) {
                    $endJamCell = trim((string) $sheet->getCell('D' . $endRow)->getFormattedValue());
                    [, $mergedEnd] = $this->parseTimeRange($endJamCell);
                    if ($mergedEnd) {
                        $endTime = $mergedEnd;
                    }
                }
                if (!$endTime) {
                    $rowSpan = ($endRow - $row) + 1;
                    $endTime = $this->addMinutesToTime($slotStart, $rowSpan * 30);
                }

                $fillRgb = (string) $sheet->getStyle($coord)->getFill()->getStartColor()->getRGB();
                $category = $this->detectClassCategory($val, $fillRgb);

                $studentPart = trim(explode('(', $val)[0] ?? $val);
                $studentCount = max(1, count(array_filter(array_map('trim', explode(',', $studentPart)))));
                $isPrediksi = str_contains(strtoupper($val), '[PREDIKSI]');

                $topicLabel = trim(($currentLanguage !== '' ? "Sesi {$currentLanguage}" : 'Sesi Kelas') . " ({$dayInfo['label']}) · {$category}" . ($isPrediksi ? ' [PREDIKSI]' : ''));

                $monthDates = $this->getDatesForWeekdayInMonth($targetYear, $targetMonth, $dayInfo['dow']);

                foreach ($monthDates as $dateStr) {
                    if (in_array($dateStr, $holidayDates, true)) {
                        continue;
                    }

                    $payload = [
                        'teacher_id' => $defaultTeacher->id,
                        'teacher_name' => $defaultTeacher->name,
                        'schedule_date' => $dateStr,
                        'day_of_week' => $dayInfo['dow'],
                        'start_time' => $slotStart,
                        'end_time' => $endTime,
                        'class_name' => $val,
                        'topic' => $topicLabel,
                        'book_title' => $currentLanguage !== '' ? "Modul {$currentLanguage}" : '-',
                        'student_count' => $studentCount,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    if (Schema::hasTable('teaching_schedules') && !empty($validCols)) {
                        DB::table('teaching_schedules')->insert(array_intersect_key($payload, array_flip($validCols)));
                    }
                    $inserted++;
                }
            }
        }

        return $inserted;
    }

    private function persistTeacherScheduleItem($teacher, array $newItem): void
    {
        if (Schema::hasTable('teaching_schedules')) {
            $dateStr = $newItem['schedule_date'] ?: now()->timezone('Asia/Jakarta')->format('Y-m-d');
            $insert = [
                'teacher_id' => $teacher->id,
                'teacher_name' => $teacher->name,
                'schedule_date' => $newItem['schedule_date'],
                'day_of_week' => $newItem['day_of_week'] ?? Carbon::parse($dateStr)->dayOfWeek,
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
            $key = 'pengajar_schedules_' . $teacher->id;
            $list = session($key, []);
            $list[] = $newItem;
            session([$key => $list]);
        }
    }

    private function resolveWeekStart(?string $weekParam): Carbon
    {
        $tz = 'Asia/Jakarta';
        if (!empty($weekParam)) {
            try {
                return Carbon::parse($weekParam, $tz)->startOfWeek(Carbon::SUNDAY);
            } catch (\Throwable $e) {
                // fallback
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
                        ->orWhere('teacher_name', 'like', '%' . $teacher->name . '%');
                })
                ->orderBy('start_time')
                ->get();

            foreach ($rows as $r) {
                $startHm = substr((string) ($r->start_time ?? '08:00:00'), 0, 5);
                $endHm = substr((string) ($r->end_time ?? '09:30:00'), 0, 5);
                $startMins = $this->timeToMinutes($startHm);
                $rawEndMins = $this->timeToMinutes($endHm);
                $durationMins = max(0, $rawEndMins - $startMins);

                $cat = $this->detectClassCategory((string) ($r->class_name ?? '') . ' ' . (string) ($r->topic ?? ''));
                $theme = match ($cat) {
                    'KOL' => 'blue',
                    'PR' => 'rose',
                    default => 'emerald',
                };

                $events[] = [
                    'id' => (string) $r->id,
                    'schedule_date' => !empty($r->schedule_date) ? Carbon::parse($r->schedule_date)->format('Y-m-d') : null,
                    'day_of_week' => isset($r->day_of_week) ? (int) $r->day_of_week : null,
                    'start_time' => $startHm,
                    'end_time' => $endHm,
                    'start_minutes' => $startMins,
                    'end_minutes' => max($startMins + 30, $rawEndMins),
                    'duration_minutes' => $durationMins,
                    'session_units' => round($durationMins / 60, 2),
                    'class_name' => (string) ($r->class_name ?? 'Sesi Kelas'),
                    'topic' => (string) ($r->topic ?? '-'),
                    'book_title' => (string) ($r->book_title ?? '-'),
                    'student_count' => (int) ($r->student_count ?? 1),
                    'color_theme' => $theme,
                ];
            }
        }

        $sessionList = session('pengajar_schedules_' . $teacher->id, []);
        foreach ($sessionList as $s) {
            $startHm = substr((string) ($s['start_time'] ?? '09:00'), 0, 5);
            $endHm = substr((string) ($s['end_time'] ?? '10:00'), 0, 5);
            $startMins = $this->timeToMinutes($startHm);
            $rawEndMins = $this->timeToMinutes($endHm);
            $durationMins = max(0, $rawEndMins - $startMins);

            $events[] = [
                'id' => (string) ($s['id'] ?? ''),
                'schedule_date' => $s['schedule_date'] ?? null,
                'day_of_week' => isset($s['schedule_date']) ? Carbon::parse($s['schedule_date'])->dayOfWeek : null,
                'start_time' => $startHm,
                'end_time' => $endHm,
                'start_minutes' => $startMins,
                'end_minutes' => max($startMins + 30, $rawEndMins),
                'duration_minutes' => $durationMins,
                'session_units' => round($durationMins / 60, 2),
                'class_name' => (string) ($s['class_name'] ?? 'Sesi Kelas'),
                'topic' => (string) ($s['topic'] ?? '-'),
                'book_title' => (string) ($s['book_title'] ?? '-'),
                'student_count' => (int) ($s['student_count'] ?? 1),
                'color_theme' => (string) ($s['color_theme'] ?? 'emerald'),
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
            'minggu' => 0,
            'sunday' => 0,
            'sun' => 0,
            'senin' => 1,
            'monday' => 1,
            'mon' => 1,
            'selasa' => 2,
            'tuesday' => 2,
            'tue' => 2,
            'rabu' => 3,
            'wednesday' => 3,
            'wed' => 3,
            'kamis' => 4,
            'thursday' => 4,
            'thu' => 4,
            'jumat' => 5,
            'friday' => 5,
            'fri' => 5,
            'sabtu' => 6,
            'saturday' => 6,
            'sat' => 6,
        ];

        $lower = strtolower($str);
        if (isset($dayMap[$lower])) {
            return [null, $dayMap[$lower]];
        }

        try {
            if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $str)) {
                $dt = Carbon::createFromFormat('d/m/Y', $str);
            } else {
                $dt = Carbon::parse($str);
            }

            return [$dt->format('Y-m-d'), $dt->dayOfWeek];
        } catch (\Throwable $e) {
            return [null, null];
        }
    }

    private function parseSingleTime($raw): ?string
    {
        if (is_numeric($raw) && (float) $raw > 0 && (float) $raw < 1) {
            $dt = Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw));

            return $dt->format('H:i:s');
        }

        $clean = str_replace('.', ':', trim((string) ($raw ?? '')));
        if (preg_match('/^(\d{1,2}:\d{2})(?::\d{2})?$/', $clean, $m)) {
            try {
                return Carbon::parse($m[1])->format('H:i:s');
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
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
    public function downloadTemplate(Request $request)
    {
        abort_unless(
            in_array($request->user()->role, ['wrm', 'aa'], true),
            403
        );

        $request->validate([
            'month' => 'nullable|date_format:Y-m',
        ]);

        $month = $request->input('month')
            ?? now('Asia/Jakarta')->format('Y-m');

        $date = Carbon::createFromFormat('!Y-m', $month);

        $monthLabel = strtoupper(
            $date->locale('id')->isoFormat('MMMM YYYY')
        );

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle('Jadwal_' . $date->format('Y_m'));

        // JUDUL
        $sheet->mergeCells('A1:O1');

        $sheet->setCellValue(
            'A1',
            'JADWAL PENGAJAR FULLTIME - ' . $monthLabel
        );

        $sheet->getStyle('A1:O1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '30618D'],
            ],
        ]);

        // HEADER MATRIKS
        $sheet->fromArray([
            'No',
            'Nama Pengajar',
            'Bahasa',
            'Jam',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu',
            'Minggu',
        ], null, 'A2');

        foreach (range('A', 'D') as $column) {

            $sheet->mergeCells(
                $column . '2:' . $column . '3'
            );

        }

        // MASA AKTIF PESERTA
        $sheet->mergeCells('M2:N2');
        $sheet->setCellValue('M2', 'Masa Aktif');

        $sheet->setCellValue('M3', 'Peserta');
        $sheet->setCellValue('N3', 'Akhir');

        $sheet->mergeCells('O2:O3');
        $sheet->setCellValue('O2', 'Peserta Tambahan');

        // WARNA HEADER
        foreach (['A2:K3', 'M2:O3'] as $range) {

            $sheet->getStyle($range)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFD966'],
                ],
            ]);

        }

        // SLOT WAKTU: 08.00 - 21.30
        $row = 4;

        for ($minute = 480; $minute < 1290; $minute += 30) {

            $end = $minute + 30;

            $startTime = sprintf(
                '%02d.%02d',
                intdiv($minute, 60),
                $minute % 60
            );

            $endTime = sprintf(
                '%02d.%02d',
                intdiv($end, 60),
                $end % 60
            );

            $sheet->setCellValue(
                'D' . $row,
                $startTime . ' - ' . $endTime
            );

            $sheet->getRowDimension($row)
                ->setRowHeight(22);

            $row++;
        }

        // MERGE IDENTITAS PENGAJAR
        $sheet->mergeCells('A4:A30');
        $sheet->mergeCells('B4:B30');
        $sheet->mergeCells('C4:C30');

        $sheet->setCellValue('A4', 1);

        // REKAP SESI BULANAN
        $summaryLabels = [
            31 => 'Sesi',
            32 => 'Minggu',
            33 => 'Sesi Bulanan',
        ];

        foreach ($summaryLabels as $r => $label) {

            $sheet->mergeCells("A{$r}:D{$r}");

            $sheet->setCellValue(
                "A{$r}",
                $label
            );

        }

        $sheet->mergeCells('M31:N31');
        $sheet->setCellValue('M31', 'Total Sesi Bulanan');

        // BORDER TABEL
        foreach (['A2:K33', 'M2:O30', 'M31:O31'] as $range) {

            $sheet->getStyle($range)
                ->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' =>
                                \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['rgb' => 'A6A6A6'],
                        ],
                    ],
                ]);

        }

        // ALIGNMENT
        $sheet->getStyle('A1:O33')
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);

        // LEBAR KOLOM
        $widths = [
            'A' => 6,
            'B' => 20,
            'C' => 10,
            'D' => 18,
            'E' => 23,
            'F' => 23,
            'G' => 23,
            'H' => 23,
            'I' => 23,
            'J' => 23,
            'K' => 23,
            'L' => 4,
            'M' => 25,
            'N' => 15,
            'O' => 25,
        ];

        foreach ($widths as $column => $width) {

            $sheet->getColumnDimension($column)
                ->setWidth($width);

        }

        $sheet->getRowDimension(1)->setRowHeight(28);
        $sheet->freezePane('E4');

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            function () use ($writer) {
                $writer->save('php://output');
            },
            'Format_Matriks_Jadwal_' . $month . '.xlsx',
            [
                'Content-Type' =>
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]
        );
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\CppGroup;
use App\Models\Grade;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use App\Models\CppGroupOption;
use App\Models\HomeworkSubmission;
use Illuminate\Support\Facades\DB;

class GradeController extends Controller
{
    private const QUALITY_STATUSES = [
        'Kualitas Baik',
        'Kualitas Kurang (Perlu Penguatan)',
    ];

    private const QUALITY_CATEGORIES = [
        'Kualitas Baik',
        'Review Materi',
        'Pendampingan Ritme Belajar Bertahap',
        'Absensi Peserta',
        'Penguatan Motivasi & Konsistensi Belajar',
        'Penyesuaian Level & Usia',
        'Masa Transisi Pengajar',
    ];

    // ==========================
    // LIST NILAI
    // ==========================

    public function index(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'search' => 'nullable|string|max:255',
            'type' => 'nullable|in:tugas',
            'student_id' => 'nullable|integer|min:1',
        ]);

        $query = Grade::with([
            'student',
            'teacher',
        ])->where('type', 'tugas');

        // Pembatasan berdasarkan role
        switch ($user->role) {

            case 'wrm':
            case 'aa':
                // Bisa melihat seluruh nilai
                break;

            case 'pengajar':
                $query->where(
                    'teacher_id',
                    $user->id
                );
                break;

            case 'murid':
            case 'manager_marketing':
            case 'marketing_so':
            case 'marketing_sc':
            case 'marketing_sosmed':

                $query->where(
                    'student_id',
                    $user->id
                )->whereNotNull('score');
                break;

            default:
                abort(403);
        }

        if ($request->filled('student_id') && !in_array($user->role, ['murid', 'manager_marketing', 'marketing_so', 'marketing_sc', 'marketing_sosmed'], true)) {
            $query->where('student_id', $request->input('student_id'));
        }

        // Search judul atau nama peserta
        if ($request->filled('search')) {

            $search = $request->input('search');

            $query->where(function ($q) use ($search) {

                $q->where(
                    'title',
                    'like',
                    '%' . $search . '%'
                )->orWhereHas(
                        'student',
                        function ($student) use ($search) {

                            $student->where(
                                'name',
                                'like',
                                '%' . $search . '%'
                            );
                        }
                    );
            });
        }

        // Filter jenis penilaian
        if ($request->filled('type')) {

            $query->where(
                'type',
                $request->input('type')
            );
        }

        // Statistik berdasarkan hak akses dan filter
        $totalGrades = (clone $query)->count();

        $gradedCount = (clone $query)
            ->whereNotNull('score')
            ->count();

        $averageScore = (clone $query)
            ->avg('score');

        // Pagination
        $homeworkQuery = $this->homeworkReportQuery(
            $user,
            (string) $request->input('search', '')
        );

        if (
            $request->filled('student_id') &&
            in_array($user->role, ['wrm', 'aa', 'pengajar'], true)
        ) {
            $homeworkQuery->where(
                'student_id',
                $request->input('student_id')
            );
        }

        // Statistik nilai tugas
        $homeworkCount = (clone $homeworkQuery)->count();

        $homeworkAverage = (clone $homeworkQuery)->avg('score');

        // Gabungkan daftar ID peserta dari kedua sumber
        $participantQuery = (clone $query)
            ->select('student_id')
            ->toBase();

        $participantQuery->union(
            (clone $homeworkQuery)
                ->select('student_id')
                ->toBase()
        );

        // Pagination berdasarkan peserta
        $participants = DB::query()
            ->fromSub($participantQuery, 'report_participants')
            ->orderBy('student_id')
            ->paginate(10)
            ->withQueryString();

        $participantIds = $participants
            ->getCollection()
            ->pluck('student_id');

        // Data nilai akademik
        $grades = (clone $query)
            ->whereIn('student_id', $participantIds)
            ->latest()
            ->get();

        // Data nilai tugas
        $homeworkGrades = (clone $homeworkQuery)
            ->whereIn('student_id', $participantIds)
            ->orderByDesc('reviewed_at')
            ->get();

        $students = collect();
        $teachers = collect();

        if (in_array($user->role, ['wrm', 'aa'], true)) {

            $students = User::where('role', 'murid')
                ->orderBy('name')
                ->get(['id', 'name']);

            $teachers = User::where('role', 'pengajar')
                ->orderBy('name')
                ->get(['id', 'name']);

        } elseif ($user->role === 'pengajar') {

            $students = $user->assignedStudents()
                ->where('users.role', 'murid')
                ->orderBy('users.name')
                ->get(['users.id', 'users.name']);

        }

        $skills = Grade::SKILLS;
        $qualityStatuses = self::QUALITY_STATUSES;
        $qualityCategories = self::QUALITY_CATEGORIES;
        $branchOptions = CppGroupOption::where('category', 'branch')
            ->orderBy('name')
            ->pluck('name');

        return view('grades.index', compact(
            'grades',
            'totalGrades',
            'gradedCount',
            'averageScore',
            'students',
            'teachers',
            'skills',
            'qualityStatuses',
            'branchOptions',
            'qualityCategories',
            'participants',
            'homeworkGrades',
            'homeworkCount',
            'homeworkAverage'
        ));
    }

    // ==========================
    // NILAI QUIZ (TERPISAH DARI RAPOR)
    // ==========================

    public function quizIndex(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'search' => 'nullable|string|max:255',
        ]);

        $query = Grade::query()
            ->with(['student', 'teacher'])
            ->where('type', 'quiz');

        switch ($user->role) {
            case 'wrm':
            case 'aa':
                break;
            case 'pengajar':
                $query->where('teacher_id', $user->id);
                break;
            case 'murid':
            case 'manager_marketing':
            case 'marketing_so':
            case 'marketing_sc':
            case 'marketing_sosmed':
                $query->where('student_id', $user->id)
                    ->whereNotNull('score');
                break;
            default:
                abort(403);
        }

        if ($request->filled('search')) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($student) use ($search) {
                        $student->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $totalResults = (clone $query)->whereNotNull('score')->count();
        $averageScore = (clone $query)->avg('score');
        $highestScore = (clone $query)->max('score');
        $grades = $query->latest()->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('grades.quiz', compact(
            'grades',
            'totalResults',
            'averageScore',
            'highestScore'
        ));
    }

    // ==========================
    // TAMBAH NILAI AKADEMIK
    // ==========================

    public function store(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['wrm', 'aa'], true), 403);

        $validated = $request->validate(array_merge([
            'student_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'murid')->whereNull('deleted_at'),
            ],
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'pengajar')->whereNull('deleted_at'),
            ],
            'title' => 'required|string|max:255',
            'type' => 'required|in:tugas',
        ], $this->scoreRules()));

        Grade::create($this->normalizeScores($validated));

        return redirect()->route('grades.index')
            ->with('success', 'Data penilaian berhasil ditambahkan.');
    }

    // ==========================
    // UPDATE NILAI AKADEMIK
    // ==========================

    public function update(Request $request, Grade $grade)
    {
        $user = $request->user();

        $isAdmin = in_array($user->role, ['wrm', 'aa'], true);
        $isAssignedTeacher = $user->role === 'pengajar'
            && (int) $grade->teacher_id === (int) $user->id;

        abort_unless($isAdmin || $isAssignedTeacher, 403);

        abort_if(
            $grade->type !== 'tugas' || $grade->quiz_attempt_id !== null,
            422,
            'Nilai Quiz tidak dapat diubah melalui Rekapitulasi Nilai.'
        );

        $validated = $request->validate($this->scoreRules());
        $values = $this->normalizeScores($validated, $grade);

        if ($values['score'] === null) {
            throw ValidationException::withMessages([
                'score' => 'Isi nilai umum atau keempat nilai aspek bahasa.',
            ]);
        }

        $grade->update($values);

        return redirect()->route('grades.index')
            ->with('success', 'Nilai berhasil diperbarui.');
    }

    private function scoreRules(): array
    {
        $number = ['nullable', 'numeric', 'between:0,100', 'decimal:0,2'];

        $rules = [
            'score' => $number,
            'evaluation_date' => ['nullable', 'date_format:Y-m-d'],
        ];

        foreach (array_keys(Grade::SKILLS) as $field) {
            $rules[$field] = $number;
        }

        return $rules;
    }

    // Nilai lama tetap memakai score. Jika empat aspek diisi,
    // score dihitung ulang oleh backend, bukan dipercaya dari browser.
    private function normalizeScores(array $data, ?Grade $grade = null): array
    {
        $scores = [];

        foreach (array_keys(Grade::SKILLS) as $field) {
            $value = array_key_exists($field, $data)
                ? $data[$field]
                : $grade?->{$field};

            $scores[$field] = $value === '' ? null : $value;
        }

        $filled = count(array_filter($scores, fn($value) => $value !== null));

        if ($filled !== 0 && $filled !== count(Grade::SKILLS)) {
            throw ValidationException::withMessages([
                'score_listening' => 'Isi keempat nilai aspek bahasa, atau kosongkan semuanya untuk memakai nilai umum.',
            ]);
        }

        if ($filled === count(Grade::SKILLS)) {
            $data['score'] = round(array_sum($scores) / count($scores), 2);
        } else {
            $data['score'] = array_key_exists('score', $data)
                ? $data['score']
                : $grade?->score;
        }

        return array_merge($data, $scores);
    }

    // ==========================
    // RAPOR INDIVIDUAL PDF
    // ==========================

    public function exportPdf(Request $request)
    {
        $user = $request->user();
        $isStudent = $user->role === 'murid';

        abort_unless(
            in_array($user->role, ['wrm', 'aa', 'pengajar', 'murid'], true),
            403
        );

        // Data naratif hanya diterima dari staf melalui POST ber-CSRF.
        // GET (termasuk milik murid) hanya mencetak data akademik yang tersedia.
        $canProvideReportDetails = !$isStudent && $request->isMethod('post');

        $rules = [
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(['tugas'])],
            'student_id' => [
                Rule::requiredIf(!$isStudent),
                'nullable',
                'integer',
                'min:1',
            ],
        ];

        if ($canProvideReportDetails) {
            $rules = array_merge($rules, [
                'cabang' => [
                    'nullable',
                    'string',
                    'max:80',
                    Rule::exists('cpp_group_options', 'name')
                        ->where('category', 'branch'),
                ],
                'level' => ['nullable', 'string', 'max:100'],
                'buku' => ['nullable', 'string', 'max:150'],
                'paket_jp' => ['nullable', 'string', 'max:100'],
                'quality_status' => ['nullable', Rule::in(self::QUALITY_STATUSES)],
                'quality_category' => ['nullable', Rule::in(self::QUALITY_CATEGORIES)],
                'quality_reason' => ['nullable', 'string', 'max:1500'],
                'karakter_belajar' => ['nullable', 'string', 'max:1500'],
                'rekomendasi_pengajar' => ['nullable', 'string', 'max:1500'],
                'nama_administrasi' => ['nullable', 'string', 'max:100'],
                'nama_supervisor' => [
                    'nullable',
                    'string',
                    Rule::in(config('raport.supervisors', [])),
                ],
            ]);

            foreach (Grade::SKILLS as $skill) {
                $rules[$skill['note']] = ['nullable', 'string', 'max:1000'];
            }
        }

        $validated = $request->validate($rules);

        if ($isStudent && isset($validated['student_id'])) {
            abort_unless((int) $validated['student_id'] === (int) $user->id, 403);
        }

        $studentId = $isStudent ? $user->id : $validated['student_id'];

        $query = Grade::with(['student', 'teacher'])
            ->where('type', 'tugas')
            ->where('student_id', $studentId);

        if ($isStudent) {
            $query->whereNotNull('score');
        } elseif ($user->role === 'pengajar') {
            $query->where('teacher_id', $user->id);
        }

        $search = (string) ($validated['search'] ?? '');

        if ($search !== '') {

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($student) use ($search) {
                        $student->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Ambil nilai akademik
        $grades = $query->orderByRaw(
            'COALESCE(evaluation_date, DATE(created_at)) ASC'
        )
            ->orderBy('id')
            ->get();

        // Ambil nilai tugas
        $homeworkGrades = $this->homeworkReportQuery(
            $user,
            $search
        )
            ->where('student_id', $studentId)
            ->orderBy('reviewed_at')
            ->orderBy('id')
            ->get();

        // Batalkan jika kedua sumber nilai kosong
        abort_if(
            $grades->isEmpty() && $homeworkGrades->isEmpty(),
            404,
            'Tidak ada nilai peserta yang dapat dicetak.'
        );

        // Ambil identitas peserta
        $student = $grades->first()?->student
            ?? $homeworkGrades->first()?->student;
        $languages = config('folder.languages', []);
        $languageCode = $student?->language;
        $languageName = $languages[$languageCode] ?? $languageCode ?? '-';

        // Jangan menebak cabang jika peserta berada di lebih dari satu cabang.
        $branches = CppGroup::where('student_id', $studentId)
            ->whereNotNull('branch')
            ->where('branch', '!=', '')
            ->distinct()
            ->pluck('branch');

        $branch = $validated['cabang']
            ?? ($branches->count() === 1 ? $branches->first() : '-');

        $teacherNames = $grades
            ->map(fn($grade) => $grade->teacher?->name)
            ->concat(
                $homeworkGrades->map(
                    fn($homework) => $homework->teacher?->name
                )
            )
            ->filter()
            ->unique()
            ->values()
            ->implode(', ');

        // Gunakan bulan evaluasi yang benar. Data lama memakai tanggal pencatatan.
        $periodDates = $grades->map(function ($grade) {
            return $grade->evaluation_date?->copy()
                ?? $grade->created_at?->copy()->timezone('Asia/Jakarta');
        })->filter()->sortBy(fn($date) => $date->timestamp)->values();

        $firstMonth = $periodDates->first()?->locale('id')->translatedFormat('F Y');
        $lastMonth = $periodDates->last()?->locale('id')->translatedFormat('F Y');

        $period = $firstMonth === $lastMonth
            ? ($firstMonth ?? '-')
            : $firstMonth . ' – ' . $lastMonth;

        $skills = Grade::SKILLS;
        $skillAverages = [];
        foreach (array_keys($skills) as $field) {
            // Collection::avg mengabaikan NULL, tetapi tetap menghitung skor 0.
            $skillAverages[$field] = $grades->avg($field);
        }

        $averageScore = $grades->avg('score');
        $homeworkAverage = $homeworkGrades->avg('score');
        $now = now('Asia/Jakarta');

        $report = [
            'student' => $student?->name ?? '-',
            'branch' => $branch,
            'language' => $languageName,
            'level' => $validated['level'] ?? '-',
            'period' => $period,
            'book' => $validated['buku'] ?? '-',
            'teacher' => $teacherNames ?: '-',
            'package' => $validated['paket_jp'] ?? '-',
            'quality_status' => $validated['quality_status'] ?? '-',
            'quality_category' => $validated['quality_category'] ?? '-',
            'quality_reason' => $validated['quality_reason'] ?? '-',
            'attitude' => $validated['karakter_belajar'] ?? '-',
            'recommendation' => $validated['rekomendasi_pengajar'] ?? '-',
            'administration' => $validated['nama_administrasi'] ?? '-',
            'supervisor' => $validated['nama_supervisor'] ?? '-',
            'issued' => $now->copy()->locale('id')->translatedFormat('d F Y'),
            'student_copy' => $isStudent,
            'has_details' => $canProvideReportDetails,
        ];

        foreach ($skills as $skill) {
            $report[$skill['note']] = $validated[$skill['note']] ?? '-';
        }
        $pdf = Pdf::loadView('grades.pdf', compact(
            'grades',
            'homeworkGrades',
            'homeworkAverage',
            'skills',
            'skillAverages',
            'averageScore',
            'report'
        ))->setPaper('a4', 'portrait');

        $studentSlug = Str::slug($student?->name ?? 'peserta', '_') ?: 'peserta';
        $filename = 'Raport_' . $studentSlug . '_' . $now->format('Y-m-d') . '.pdf';

        return $pdf->download($filename)->header('Cache-Control', 'private, no-store');
    }
    public function homeworkReportQuery(User $user, string $search = '')
    {
        $query = HomeworkSubmission::with([
            'student',
            'teacher',
        ])
            ->where('status', 'reviewed')
            ->whereNotNull('score');
        switch ($user->role) {
            case 'wrm':
            case 'aa':
                break;
            case 'pengajar':
                $query->where('teacher_id', $user->id);
                break;
            case 'murid':
                $query->where('student_id', $user->id);
                break;
            default:
                $query->whereRaw('1=0'); // Tidak ada akses untuk role lain
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {

                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($student) use ($search) {

                        $student->where('name', 'like', "%{$search}%");

                    });
            });
        }
        return $query;
    }
}

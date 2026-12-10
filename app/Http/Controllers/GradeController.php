<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GradeController extends Controller
{
    // ==========================
    // LIST NILAI
    // ==========================

    public function index(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'search' => 'nullable|string|max:255',
            'type' => 'nullable|in:quiz,tugas',
        ]);

        $query = Grade::with([
            'student',
            'teacher',
        ]);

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
                $query->where(
                    'student_id',
                    $user->id
                )->whereNotNull('score');
                break;

            default:
                abort(403);
        }

        // Search judul atau nama peserta
        if ($request->filled('search')) {

            $search = $request->input('search');

            $query->where(function ($q) use ($search) {

                $q->where(
                    'title',
                    'like',
                    '%'.$search.'%'
                )->orWhereHas(
                    'student',
                    function ($student) use ($search) {

                        $student->where(
                            'name',
                            'like',
                            '%'.$search.'%'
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
        $grades = $query->latest()
            ->paginate(10)
            ->withQueryString();

        $students = collect();
        $teachers = collect();

        // Data dropdown hanya untuk WRM dan AA
        if (in_array($user->role, ['wrm', 'aa'], true)) {

            $students = User::where('role', 'murid')
                ->orderBy('name')
                ->get(['id', 'name']);

            $teachers = User::where('role', 'pengajar')
                ->orderBy('name')
                ->get(['id', 'name']);
        }

        return view('grades.index', compact(
            'grades',
            'totalGrades',
            'gradedCount',
            'averageScore',
            'students',
            'teachers'
        ));
    }

    // ==========================
    // TAMBAH DATA PENILAIAN
    // ==========================

    public function store(Request $request)
    {
        abort_unless(
            in_array(
                $request->user()->role,
                ['wrm', 'aa'],
                true
            ),
            403
        );

        $validated = $request->validate([

            'student_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'murid')
                    ->whereNull('deleted_at'),
            ],

            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'pengajar')
                    ->whereNull('deleted_at'),
            ],

            'title' => 'required|string|max:255',

            'type' => 'required|in:quiz,tugas',

            'score' => [
                'nullable',
                'numeric',
                'between:0,100',
                'decimal:0,2',
            ],

        ]);

        Grade::create($validated);

        return redirect()
            ->route('grades.index')
            ->with(
                'success',
                'Data penilaian berhasil ditambahkan.'
            );
    }

    // ==========================
    // UPDATE NILAI
    // ==========================

    public function update(
        Request $request,
        Grade $grade
    ) {
        $user = $request->user();

        $isAdmin = in_array(
            $user->role,
            ['wrm', 'aa'],
            true
        );

        $isAssignedTeacher =
            $user->role === 'pengajar'
            && (int) $grade->teacher_id === (int) $user->id;

        abort_unless(
            $isAdmin || $isAssignedTeacher,
            403
        );
        abort_if(
            $grade->quiz_attempt_id !== null,
            422,
            'Nilai Quiz otomatis tidak dapat diubah secara manual.'
        );

        $validated = $request->validate([

            'score' => [
                'required',
                'numeric',
                'between:0,100',
                'decimal:0,2',
            ],

        ]);

        $grade->update([
            'score' => $validated['score'],
        ]);

        return redirect()
            ->route('grades.index')
            ->with(
                'success',
                'Nilai berhasil diperbarui.'
            );
    }

    public function exportPdf(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'search' => 'nullable|string|max:255',
            'type' => 'nullable|in:quiz,tugas',
            'student_id' => 'nullable|integer',
            'cabang' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|string|max:100',
            'program_bahasa' => 'nullable|string|max:100',
            'buku' => 'nullable|string|max:150',
            'level' => 'nullable|string|max:100',
            'periode_rekap' => 'nullable|string|max:100',
            'pengajar' => 'nullable|string|max:100',
            'score_listening' => 'nullable|numeric|min:0|max:100',
            'score_reading' => 'nullable|numeric|min:0|max:100',
            'score_writing' => 'nullable|numeric|min:0|max:100',
            'score_speaking' => 'nullable|numeric|min:0|max:100',
            'karakter_belajar' => 'nullable|string|max:2000',
            'rekomendasi_pengajar' => 'nullable|string|max:2000',
            'tanggal_terbit' => 'nullable|string|max:100',
            'koordinator' => 'nullable|string|max:100',
        ]);

        $query = Grade::with([
            'student',
            'teacher',
        ]);

        // ==========================
        // ROLE ACCESS
        // ==========================
        switch ($user->role) {
            case 'wrm':
            case 'aa':
                // Bisa melihat seluruh nilai
                break;

            case 'pengajar':
                $query->where('teacher_id', $user->id);
                break;

            case 'murid':
                $query->where('student_id', $user->id)
                    ->whereNotNull('score');
                break;

            default:
                abort(403);
        }

        // ==========================
        // FILTER PER MURID (RAPORT INDIVIDUAL)
        // ==========================
        if ($request->filled('student_id') && $user->role !== 'murid') {
            $query->where('student_id', $request->input('student_id'));
        }

        // ==========================
        // SEARCH
        // ==========================
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($student) use ($search) {
                        $student->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // ==========================
        // FILTER TYPE
        // ==========================
        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        // ==========================
        // GET DATA
        // ==========================
        $grades = $query->oldest()->get();

        $totalGrades = $grades->count();

        $gradedCount = $grades
            ->whereNotNull('score')
            ->count();

        $averageScore = $grades->avg('score');

        // ==========================
        // PDF INFORMATION
        // ==========================
        $printedBy = $user->name;

        $printedAt = now('Asia/Jakarta')
            ->format('d/m/Y H:i').' WIB';

        $filterType = match ($request->input('type')) {
            'quiz' => 'Quiz',
            'tugas' => 'Tugas',
            default => 'Semua Jenis',
        };

        $searchKeyword = $request->input('search');

        // ==========================
        // GENERATE PDF (A4 PORTRAIT RAPORT INDIVIDUAL)
        // ==========================
        $pdf = Pdf::loadView('grades.pdf', compact(
            'grades',
            'totalGrades',
            'gradedCount',
            'averageScore',
            'printedBy',
            'printedAt',
            'filterType',
            'searchKeyword'
        ));

        $pdf->setPaper('a4', 'portrait');

        $studentSlug = $grades->isNotEmpty()
            ? \Illuminate\Support\Str::slug($grades->first()->student->name ?? 'peserta', '_')
            : 'rekapitulasi';

        $filename = 'Raport_'
            .$studentSlug.'_'
            .now('Asia/Jakarta')->format('Y-m-d')
            .'.pdf';

        return $pdf->download($filename)
            ->header('Cache-Control', 'private, no-store');
    }
}

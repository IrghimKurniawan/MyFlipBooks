<?php

namespace App\Http\Controllers;

use App\Models\HomeworkSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HomeworkController extends Controller
{
    // ========================================
    // HALAMAN TUGAS MURID
    // ========================================

    public function studentIndex(Request $request)
    {
        $student = $request->user();

        abort_unless($student->role === 'murid', 403);

        // Pengajar pembimbing yang masih aktif
        $teachers = $student->assignedTeachers()

            ->where('users.role', 'pengajar')

            ->where('users.is_active', true)

            ->where(function ($query) {

                $query->whereNull('users.access_expires_at')

                    ->orWhere(
                        'users.access_expires_at',
                        '>',
                        now()
                    );

            })

            ->orderBy('users.name')

            ->get();


        // Riwayat pengumpulan tugas murid
        $submissions = HomeworkSubmission::query()

            ->where('student_id', $student->id)

            ->with('teacher')

            ->latest()

            ->paginate(10);


        return view('homework.student', compact(
            'teachers',
            'submissions'
        ));
    }


    // ========================================
    // UPLOAD TUGAS MURID
    // ========================================

    public function store(Request $request)
    {
        $student = $request->user();

        abort_unless($student->role === 'murid', 403);

        $validated = $request->validate([

            'teacher_id' => 'required|integer|min:1',

            'title' => 'required|string|max:255',

            'description' => 'nullable|string|max:2000',

            'file' => [
                'required',
                'file',
                'mimes:pdf,docx,jpg,jpeg,png',
                'max:20480',
            ],

        ], [

            'teacher_id.required' =>
                'Silakan pilih pengajar pembimbing.',

            'title.required' =>
                'Judul tugas wajib diisi.',

            'file.required' =>
                'Silakan pilih file tugas.',

            'file.mimes' =>
                'Format file harus PDF, DOCX, JPG, atau PNG.',

            'file.max' =>
                'Ukuran file maksimal 20 MB.',

        ]);


        // Pastikan pengajar merupakan pembimbing murid
        $teacher = $student->assignedTeachers()

            ->where('users.role', 'pengajar')

            ->where('users.id', $validated['teacher_id'])

            ->first();


        if (!$teacher || !$teacher->hasActiveAccess()) {

            throw ValidationException::withMessages([

                'teacher_id' =>
                    'Pengajar tidak aktif atau bukan pembimbing kamu.',

            ]);

        }


        // ========================================
        // SIMPAN FILE PRIVATE
        // ========================================

        $file = $request->file('file');

        $extension = $file->extension();

        $filename = Str::uuid() . '.' . $extension;

        $originalFilename = basename(
            str_replace(
                '\\',
                '/',
                $file->getClientOriginalName()
            )
        );

        $originalFilename = Str::limit(
            $originalFilename,
            255,
            ''
        );

        $path = $file->storeAs(

            'private/homework/' . $student->id,

            $filename,

            'local'

        );


        abort_unless(
            $path,
            500,
            'File tugas gagal disimpan.'
        );


        // ========================================
        // SIMPAN DATA TUGAS
        // ========================================

        try {

            HomeworkSubmission::create([

                'student_id' => $student->id,

                'teacher_id' => $teacher->id,

                'title' => $validated['title'],

                'description' =>
                    $validated['description'] ?? null,

                'file_path' => $path,

                'original_filename' => $originalFilename,

                'status' => 'submitted',

            ]);

        } catch (\Throwable $error) {

            Storage::disk('local')->delete($path);

            throw $error;

        }


        return redirect()

            ->route('homework.student.index')

            ->with(
                'success',
                'Tugas berhasil dikumpulkan kepada pengajar.'
            );
    }


    // ========================================
    // HALAMAN PEMERIKSAAN PENGAJAR
    // ========================================

    public function teacherIndex(Request $request)
    {
        $teacher = $request->user();

        abort_unless($teacher->role === 'pengajar', 403);


        // Query tugas yang ditujukan kepada pengajar
        $query = HomeworkSubmission::query()

            ->where('teacher_id', $teacher->id);


        // Statistik pemeriksaan
        $totalSubmissions = (clone $query)->count();

        $pendingSubmissions = (clone $query)

            ->where('status', 'submitted')

            ->count();

        $reviewedSubmissions = (clone $query)

            ->where('status', 'reviewed')

            ->count();


        // Daftar tugas
        $submissions = (clone $query)

            ->with('student')

            ->latest()

            ->paginate(15);


        return view('homework.teacher', compact(

            'submissions',

            'totalSubmissions',

            'pendingSubmissions',

            'reviewedSubmissions'

        ));
    }


    // ========================================
    // DETAIL TUGAS
    // ========================================

    public function show(
        Request $request,
        HomeworkSubmission $submission
    ) {

        $teacher = $request->user();

        abort_unless(

            $teacher->role === 'pengajar'

            && (int) $submission->teacher_id
            === (int) $teacher->id,

            403,

            'Kamu tidak memiliki akses ke tugas ini.'

        );


        $submission->load('student', 'teacher');


        return view('homework.review', compact(
            'submission'
        ));
    }


    // ========================================
    // DOWNLOAD FILE TUGAS
    // ========================================

    public function download(
        Request $request,
        HomeworkSubmission $submission
    ) {

        $user = $request->user();

        $isStudent =

            $user->role === 'murid'

            && (int) $submission->student_id
            === (int) $user->id;


        $isTeacher =

            $user->role === 'pengajar'

            && (int) $submission->teacher_id
            === (int) $user->id;


        abort_unless(

            $isStudent || $isTeacher,

            403,

            'Kamu tidak memiliki akses ke file ini.'

        );


        $disk = Storage::disk('local');


        abort_unless(

            str_starts_with(

                $submission->file_path,

                'private/homework/'
                . $submission->student_id . '/'

            )

            && $disk->exists($submission->file_path),

            404,

            'File tugas tidak ditemukan.'

        );


        $downloadName = preg_replace(
            '/[\x00-\x1F\x7F\/\\\\%]/',
            '_',
            $submission->original_filename
        );

        return $disk->download(

            $submission->file_path,

            $downloadName ?: 'tugas-' . $submission->id,

            [
                'Cache-Control' => 'private, no-store',

                'X-Content-Type-Options' => 'nosniff',
            ]

        );
    }


    // ========================================
    // SIMPAN HASIL PEMERIKSAAN
    // ========================================

    public function review(
        Request $request,
        HomeworkSubmission $submission
    ) {

        $teacher = $request->user();


        abort_unless(

            $teacher->role === 'pengajar'

            && (int) $submission->teacher_id
            === (int) $teacher->id,

            403,

            'Kamu tidak memiliki akses ke tugas ini.'

        );


        $validated = $request->validate([

            'feedback' => 'required|string|max:5000',
            'score' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],

        ], [

            'feedback.required' =>
                'Silakan isi catatan pemeriksaan tugas.',

        ]);


        // Mencegah tugas diperiksa dua kali
        $updated = HomeworkSubmission::query()

            ->whereKey($submission->id)

            ->where('teacher_id', $teacher->id)

            ->where('status', 'submitted')

            ->update([

                'feedback' => $validated['feedback'],
                'score' => $validated['score'],

                'status' => 'reviewed',

                'reviewed_at' => now(),

                'updated_at' => now(),

            ]);


        if (!$updated) {

            return back()->withErrors([

                'feedback' =>
                    'Tugas ini sudah diperiksa sebelumnya.',

            ]);

        }


        return redirect()

            ->route('homework.teacher.index')

            ->with(
                'success',
                'Hasil pemeriksaan tugas berhasil disimpan.'
            );
    }

    // ========================================
    // NILAI TUGAS (TERPISAH DARI REKAP AKADEMIK DAN QUIZ)
    // ========================================
    public function gradesIndex(Request $request)
    {
        $user = $request->user();

        abort_unless(in_array($user->role, ['wrm', 'aa', 'pengajar', 'murid'], true), 403);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:graded,ungraded'],
        ]);

        // Hanya tugas yang sudah diperiksa. Tugas lama tanpa skor tetap terlihat.
        $query = HomeworkSubmission::query()
            ->with(['student', 'teacher'])
            ->where('status', 'reviewed');

        if ($user->role === 'pengajar') {
            $query->where('teacher_id', $user->id);
        } elseif ($user->role === 'murid') {
            $query->where('student_id', $user->id);
        }

        $search = trim((string) ($validated['search'] ?? ''));
        $status = $validated['status'] ?? '';

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhereHas('student', fn($student) => $student->where('name', 'like', '%' . $search . '%'))
                    ->orWhereHas('teacher', fn($teacher) => $teacher->where('name', 'like', '%' . $search . '%'));
            });
        }

        // Statistik mengikuti pencarian dan pembatasan role, bukan pagination.
        $reviewedCount = (clone $query)->count();
        $gradedCount = (clone $query)->whereNotNull('score')->count();
        $averageScore = (clone $query)->avg('score');

        if ($status === 'graded') {
            $query->whereNotNull('score');
        } elseif ($status === 'ungraded') {
            $query->whereNull('score');
        }

        $submissions = $query->orderByDesc('reviewed_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $canGrade = $user->role === 'pengajar';
        $isStudent = $user->role === 'murid';

        return view('homework.grades', compact(
            'submissions',
            'reviewedCount',
            'gradedCount',
            'averageScore',
            'search',
            'status',
            'canGrade',
            'isStudent'
        ));
    }

    // Nilai tugas lama yang sudah diperiksa, atau koreksi skor.
    // Tidak mengubah feedback, status, atau tanggal pemeriksaan sebelumnya.
    public function gradeReviewed(Request $request, HomeworkSubmission $submission)
    {
        $teacher = $request->user();

        abort_unless(
            $teacher->role === 'pengajar'
            && (int) $submission->teacher_id === (int) $teacher->id,
            403,
            'Kamu tidak memiliki akses ke tugas ini.'
        );

        abort_unless($submission->isReviewed(), 422, 'Periksa tugas terlebih dahulu.');

        $validated = $request->validate([
            'score' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ]);

        HomeworkSubmission::query()
            ->whereKey($submission->id)
            ->where('teacher_id', $teacher->id)
            ->where('status', 'reviewed')
            ->update([
                'score' => $validated['score'],
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Nilai tugas berhasil disimpan.');
    }
}

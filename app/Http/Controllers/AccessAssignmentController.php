<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\BookAssignmentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccessAssignmentController extends Controller
{
    // Role yang dapat menerima assignment pengajar.
    private const STUDENT_ROLES = [
        'murid',
        'manager_marketing',
        'marketing_so',
        'marketing_sc',
        'marketing_sosmed',
    ];

    public function __construct(
        private BookAssignmentAccess $access
    ) {
    }

    // ASSIGN PENGAJAR
    public function teachers(Request $request)
    {
        return $this->indexForRole($request, 'pengajar');
    }

    // ASSIGN PESERTA (MURID DAN ROLE MARKETING YANG DIIZINKAN)
    public function students(Request $request)
    {
        // Role 'murid' dipertahankan sebagai penanda tab di Blade.
        return $this->indexForRole($request, 'murid');
    }

    // DATA HALAMAN ASSIGN
    private function indexForRole(Request $request, string $role)
    {
        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'search' => 'nullable|string|max:255',
            'user_id' => 'nullable|integer|min:1',
        ]);

        $languages = config('quiz.languages', []);

        $allowedRoles = $role === 'pengajar'
            ? ['pengajar']
            : self::STUDENT_ROLES;

        $accounts = User::query()
            ->whereIn('role', $allowedRoles)
            ->when($request->filled('search'), function ($query) use ($validated) {
                $search = $validated['search'];

                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        // Akun terpilih harus berada dalam kelompok role tab yang sama.
        $selectedAccount = $request->filled('user_id')
            ? User::whereIn('role', $allowedRoles)->findOrFail($validated['user_id'])
            : $accounts->getCollection()->first();

        $books = $this->access
            ->books($request->user())
            ->orderBy('title')
            ->get(['id', 'title']);

        $teachers = $this->access
            ->activeRecipients(['pengajar'])
            ->orderBy('name')
            ->get(['id', 'name', 'language']);

        $assignments = collect();
        $relatedUsers = collect();
        $activeAssignmentIds = collect();

        if ($selectedAccount) {
            $assignments = DB::table('book_assignments as a')
                ->join('books as b', 'b.id', '=', 'a.book_id')
                ->join('users as g', 'g.id', '=', 'a.assigned_by')
                ->where('a.recipient_id', $selectedAccount->id)
                ->select(
                    'a.id',
                    'a.book_id',
                    'a.parent_id',
                    'a.expires_at',
                    'a.created_at',
                    'b.title',
                    'g.name as grantor_name'
                )
                ->orderByDesc('a.id')
                ->get();

            if ($selectedAccount->hasActiveAccess()) {
                $activeAssignmentIds = $this->access
                    ->grants($selectedAccount)
                    ->pluck('a.id');
            }

            // Relasi pengajar dan peserta tetap memakai pivot teacher_students.
            $relatedUsers = $role === 'pengajar'
                ? $selectedAccount->assignedStudents()
                    ->whereIn('users.role', self::STUDENT_ROLES)
                    ->orderBy('users.name')
                    ->get()
                : $selectedAccount->assignedTeachers()
                    ->where('users.role', 'pengajar')
                    ->orderBy('users.name')
                    ->get();
        }

        return view('access-assignments.index', compact(
            'role',
            'languages',
            'accounts',
            'selectedAccount',
            'books',
            'teachers',
            'assignments',
            'activeAssignmentIds',
            'relatedUsers'
        ));
    }

    // UPDATE PROGRAM BAHASA
    public function updateLanguage(Request $request, User $account)
    {
        $this->authorizeAdmin($request);

        abort_unless(
            in_array($account->role, array_merge(['pengajar'], self::STUDENT_ROLES), true),
            403
        );

        $validated = $request->validate([
            'language' => [
                'nullable',
                'string',
                'max:100',
                Rule::in(array_keys(config('quiz.languages', []))),
            ],
        ]);

        $account->language = $validated['language'] ?? null;
        $account->save();

        return back()->with('success', 'Program bahasa berhasil diperbarui.');
    }

    // ASSIGN PENGAJAR KE PESERTA
    public function assignTeacher(Request $request, User $account)
    {
        $this->authorizeAdmin($request);

        abort_unless(in_array($account->role, self::STUDENT_ROLES, true), 403);

        abort_unless(
            $account->hasActiveAccess(),
            422,
            'Akun peserta tidak aktif.'
        );

        $validated = $request->validate([
            'teacher_id' => 'required|integer|min:1',
        ]);

        $teacher = $this->access
            ->activeRecipients(['pengajar'])
            ->whereKey($validated['teacher_id'])
            ->first();

        if (!$teacher) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Pengajar tidak ditemukan atau tidak aktif.',
            ]);
        }

        $inserted = DB::table('teacher_students')->insertOrIgnore([
            'teacher_id' => $teacher->id,
            'student_id' => $account->id,
            'assigned_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with(
            'success',
            $inserted
            ? 'Pengajar berhasil di-assign kepada peserta.'
            : 'Pengajar sudah terhubung dengan peserta ini.'
        );
    }

    // CABUT RELASI PENGAJAR
    public function removeTeacher(Request $request, User $account, int $teacherId)
    {
        $this->authorizeAdmin($request);

        abort_unless(in_array($account->role, self::STUDENT_ROLES, true), 403);

        DB::table('teacher_students')
            ->where('student_id', $account->id)
            ->where('teacher_id', $teacherId)
            ->delete();

        return back()->with('success', 'Relasi pengajar dan peserta berhasil dicabut.');
    }

    // AUTHORIZATION
    private function authorizeAdmin(Request $request): void
    {
        abort_unless(
            $this->access->isAdmin($request->user())
            && $request->user()->hasActiveAccess(),
            403,
            'Kamu tidak memiliki akses ke halaman ini.'
        );
    }
}

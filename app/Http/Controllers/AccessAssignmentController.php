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
    public function __construct(
        private BookAssignmentAccess $access
    ) {
    }


    // ============================
    // ASSIGN PENGAJAR
    // ============================

    public function teachers(Request $request)
    {
        return $this->indexForRole($request, 'pengajar');
    }


    // ============================
    // ASSIGN murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed
    // ============================

    public function students(Request $request)
    {
        return $this->indexForRole($request, 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed');
    }


    // ============================
    // DATA HALAMAN ASSIGN
    // ============================

    private function indexForRole(
        Request $request,
        string $role
    ) {

        $this->authorizeAdmin($request);

        $validated = $request->validate([
            'search' => 'nullable|string|max:255',
            'user_id' => 'nullable|integer|min:1',
        ]);

        $languages = config('quiz.languages', []);

        $accounts = User::query()
            ->where('role', $role)

            ->when(
                $request->filled('search'),
                function ($query) use ($validated) {

                    $search = $validated['search'];

                    $query->where(function ($q) use ($search) {

                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");

                    });

                }
            )

            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();


        // ============================
        // SELECTED ACCOUNT
        // ============================

        $selectedAccount = $request->filled('user_id')

            ? User::where('role', $role)
                ->findOrFail($validated['user_id'])

            : $accounts->getCollection()->first();


        // ============================
        // AVAILABLE BOOKS
        // ============================

        $books = $this->access
            ->books($request->user())
            ->orderBy('title')
            ->get(['id', 'title']);


        // ============================
        // AVAILABLE TEACHERS
        // ============================

        $teachers = $this->access
            ->activeRecipients(['pengajar'])
            ->orderBy('name')
            ->get(['id', 'name', 'language']);


        $assignments = collect();

        $relatedUsers = collect();

        $activeAssignmentIds = collect();


        if ($selectedAccount) {

            // ============================
            // BOOK ASSIGNMENTS
            // ============================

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


            // Gunakan service lama untuk cek akses buku

            if ($selectedAccount->hasActiveAccess()) {

                $activeAssignmentIds = $this->access
                    ->grants($selectedAccount)
                    ->pluck('a.id');

            }


            // ============================
            // TEACHER / STUDENT RELATION
            // ============================

            $relatedUsers = $role === 'pengajar'

                ? $selectedAccount->assignedStudents()
                    ->where('users.role', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed')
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


    // ============================
    // UPDATE PROGRAM BAHASA
    // ============================

    public function updateLanguage(
        Request $request,
        User $account
    ) {

        $this->authorizeAdmin($request);

        abort_unless(
            in_array(
                $account->role,
                ['pengajar', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed'],
                true
            ),
            403
        );

        $validated = $request->validate([

            'language' => [
                'nullable',
                'string',
                'max:100',
                Rule::in(
                    array_keys(config('quiz.languages', []))
                ),
            ],

        ]);

        $account->language = $validated['language'] ?? null;

        $account->save();

        return back()->with(
            'success',
            'Program bahasa berhasil diperbarui.'
        );
    }


    // ============================
    // ASSIGN PENGAJAR KE murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed
    // ============================

    public function assignTeacher(
        Request $request,
        User $account
    ) {

        $this->authorizeAdmin($request);

        abort_unless($account->role === 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed', 403);

        abort_unless(
            $account->hasActiveAccess(),
            422,
            'Akun murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed tidak aktif.'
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
                'teacher_id' =>
                    'Pengajar tidak ditemukan atau tidak aktif.',
            ]);

        }

        $inserted = DB::table('teacher_students')
            ->insertOrIgnore([

                'teacher_id' => $teacher->id,

                'student_id' => $account->id,

                'assigned_by' => $request->user()->id,

                'created_at' => now(),

                'updated_at' => now(),

            ]);

        return back()->with(

            'success',

            $inserted
            ? 'Pengajar berhasil di-assign kepada murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed.'
            : 'Pengajar sudah terhubung dengan murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed ini.'

        );
    }


    // ============================
    // CABUT RELASI PENGAJAR
    // ============================

    public function removeTeacher(
        Request $request,
        User $account,
        int $teacherId
    ) {

        $this->authorizeAdmin($request);

        abort_unless($account->role === 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed', 403);

        DB::table('teacher_students')
            ->where('student_id', $account->id)
            ->where('teacher_id', $teacherId)
            ->delete();

        return back()->with(
            'success',
            'Relasi pengajar dan murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed berhasil dicabut.'
        );
    }


    // ============================
    // AUTHORIZATION
    // ============================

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

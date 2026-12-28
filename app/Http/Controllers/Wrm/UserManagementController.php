<?php

namespace App\Http\Controllers\Wrm;

use App\Http\Controllers\Controller;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserManagementController extends Controller
{
    private const ROLES = [
        'wrm',
        'aa',
        'princecpp',
        'spv',
        'pengajar',
        'murid',
        'manager_marketing',
        'marketing_so',
        'marketing_sc',
        'marketing_sosmed',
    ];

    private const LANGUAGES = [
        'Jerman',
        'Korea',
        'Spanyol',
        'Indonesia/BIPA',
        'Rusia',
        'Mandarin',
        'Arab',
        'Prancis',
        'Italia',
        'Belanda',
        'Inggris',
        'Jepang',
    ];

    // Kode bahasa lama dari Assign Akses; nama bahasa tetap mengikuti Kelola Akses.
    private const LANGUAGE_CODES = [
        'de' => 'Jerman',
        'ko' => 'Korea',
        'es' => 'Spanyol',
        'id' => 'Indonesia/BIPA',
        'ru' => 'Rusia',
        'zh' => 'Mandarin',
        'ar' => 'Arab',
        'fr' => 'Prancis',
        'it' => 'Italia',
        'nl' => 'Belanda',
        'en' => 'Inggris',
        'ja' => 'Jepang',
    ];

    private function allowedRoles(User $actor): array
    {
        abort_unless($actor->hasActiveAccess()
            && in_array($actor->role, ['wrm', 'aa'], true), 403);

        return $actor->role === 'wrm'
            ? self::ROLES
            : ['pengajar', 'murid'];
    }

    private function authorizeTarget(User $actor, User $target): void
    {
        abort_unless(in_array($target->role, $this->allowedRoles($actor), true), 403);
    }

    // ==========================
    // LIST USERS
    // ==========================

    public function index(Request $request)
    {
        $allowedRoles = $this->allowedRoles($request->user());
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'role' => [
                'nullable',
                Rule::in($allowedRoles),
            ],
            'language' => [
                'nullable',
                Rule::in(self::LANGUAGES),
            ],
            'status' => 'nullable|in:active,inactive',
        ]);

        $base = User::query()->whereIn('role', $allowedRoles);
        $users = (clone $base)
            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query->where(
                            'name',
                            'like',
                            '%' . $search . '%'
                        )->orWhere(
                                'email',
                                'like',
                                '%' . $search . '%'
                            );
                    });
                }
            )
            ->when(
                $filters['role'] ?? null,
                function ($query, $role) {
                    $query->where('role', $role);
                }
            )
            ->when(
                $filters['language'] ?? null,
                function ($query, $language) {
                    $aliases = array_keys(self::LANGUAGE_CODES, $language, true);
                    $query->whereIn('language', array_merge([$language], $aliases));
                }
            )
            ->when(
                $filters['status'] ?? null,
                function ($query, $status) {
                    if ($status === 'active') {
                        $query->where('is_active', true)
                            ->where(function ($query) {
                                $query->whereNull('access_expires_at')
                                    ->orWhere('access_expires_at', '>', now());
                            });
                    } else {
                        $query->where(function ($query) {
                            $query->where('is_active', false)
                                ->orWhere(function ($query) {
                                    $query->where('is_active', true)
                                        ->whereNotNull('access_expires_at')
                                        ->where('access_expires_at', '<=', now());
                                });
                        });
                    }
                }
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $totalUsers = (clone $base)->count();

        $activeUsers = (clone $base)->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('access_expires_at')
                    ->orWhere('access_expires_at', '>', now());
            })->count();

        $inactiveUsers = $totalUsers - $activeUsers;

        return view('wrm.users.index', [
            'users' => $users,
            'totalUsers' => $totalUsers,
            'activeUsers' => $activeUsers,
            'inactiveUsers' => $inactiveUsers,
            'allowedRoles' => $allowedRoles,
            'languageCodes' => self::LANGUAGE_CODES,
            'languages' => self::LANGUAGES,
        ]);
    }

    // ==========================
    // CREATE FORM
    // ==========================

    public function create(Request $request)
    {
        return view('wrm.users.form', [
            'account' => null,
            'languages' => self::LANGUAGES,
            'allowedRoles' => $this->allowedRoles($request->user()),
            'languageCodes' => self::LANGUAGE_CODES,
        ]);
    }

    // ==========================
    // STORE USER
    // ==========================

    public function store(Request $request)
    {
        $allowedRoles = $this->allowedRoles($request->user());
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|max:72|confirmed',
            'role' => [
                'required',
                Rule::in($allowedRoles),
            ],
            'language' => [
                Rule::excludeIf(
                    !in_array($request->input('role'), ['pengajar', 'murid'], true)
                ),
                'required',
                'string',
                Rule::in(self::LANGUAGES),
            ],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $actor = User::query()
                ->lockForUpdate()
                ->find($request->user()->id);

            abort_unless($actor, 403);
            abort_unless(in_array($validated['role'], $this->allowedRoles($actor), true), 403);

            $account = new User();

            $account->name = $validated['name'];
            $account->email = $validated['email'];
            $account->password = Hash::make($validated['password']);
            $account->role = $validated['role'];
            $account->language = in_array($account->role, ['pengajar', 'murid'], true)
                ? $validated['language']
                : null;

            $account->is_active = $account->role === 'wrm';
            $account->access_expires_at = null;

            $account->save();
        }, 3);

        return redirect()
            ->route('wrm.users.index')
            ->with('success', 'Akun berhasil dibuat.');
    }

    // ==========================
    // EDIT FORM
    // ==========================

    public function edit(Request $request, User $account)
    {
        $this->authorizeTarget($request->user(), $account);
        $relatedUsers = collect();
        $teachers = collect();

        if ($account->role === 'murid') {
            $relatedUsers = $account->assignedTeachers()
                ->where('users.role', 'pengajar')->orderBy('users.name')->get();
            $teachers = User::where('role', 'pengajar')->where('is_active', true)
                ->where(function ($query) {
                    $query->whereNull('access_expires_at')
                        ->orWhere('access_expires_at', '>', now());
                })->whereNotIn('id', $relatedUsers->pluck('id'))
                ->orderBy('name')->get(['id', 'name', 'language']);
        } elseif ($account->role === 'pengajar') {
            $relatedUsers = $account->assignedStudents()
                ->where('users.role', 'murid')->orderBy('users.name')->get();
        }

        return view('wrm.users.form', [
            'account' => $account,
            'languages' => self::LANGUAGES,
            'allowedRoles' => $this->allowedRoles($request->user()),
            'languageCodes' => self::LANGUAGE_CODES,
            'relatedUsers' => $relatedUsers,
            'teachers' => $teachers,
        ]);
    }

    // ==========================
    // UPDATE USER
    // ==========================

    public function update(
        Request $request,
        User $account
    ) {
        $this->authorizeTarget($request->user(), $account);
        $allowedRoles = $this->allowedRoles($request->user());
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($account->id),
            ],
            'password' => 'nullable|string|min:8|max:72|confirmed',
            'role' => [
                'required',
                Rule::in($allowedRoles),
            ],
            'language' => [
                Rule::excludeIf(
                    !in_array($request->input('role'), ['pengajar', 'murid'], true)
                ),
                'required',
                'string',
                Rule::in(self::LANGUAGES),
            ],
            'access_action' => 'required|in:keep,grant,revoke',
            'access_expiry_date' => [
                Rule::requiredIf(
                    $request->input('access_action') === 'grant'
                    && $request->input('role') !== 'wrm'
                ),
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:' . now('Asia/Jakarta')->toDateString(),
                'before_or_equal:' . now('Asia/Jakarta')
                    ->addDays(364)
                    ->toDateString(),
            ],
        ]);

        $this->modifyAccount(
            $request,
            $account,
            function ($actor, $target) use ($validated) {
                abort_unless(in_array($validated['role'], $this->allowedRoles($actor), true), 403);
                $isSelf = $actor->is($target);
                $action = $validated['access_action'];

                // Lindungi akun administrator sendiri
                abort_if(
                    $isSelf && (
                        $validated['role'] !== 'wrm'
                        || $action !== 'keep'
                    ),
                    403,
                    'Anda tidak dapat mengubah hak akses sendiri.'
                );

                // Perubahan role non-WRM harus disertai
                // keputusan pemberian atau pencabutan akses
                if (
                    $target->role !== $validated['role']
                    && $validated['role'] !== 'wrm'
                    && $action === 'keep'
                ) {
                    throw ValidationException::withMessages([
                        'access_action' =>
                            'Tentukan hak akses untuk role baru.',
                    ]);
                }

                $target->name = $validated['name'];
                $target->email = $validated['email'];
                $target->role = $validated['role'];
                $target->language = in_array($target->role, ['pengajar', 'murid'], true)
                    ? $validated['language']
                    : null;

                // Update password jika diisi
                if (!empty($validated['password'])) {
                    $target->password = Hash::make($validated['password']);
                    $target->setRememberToken(null);
                }

                // Berikan akses baru
                if ($action === 'grant') {
                    $target->is_active = true;

                    if ($target->role === 'wrm') {
                        // WRM memiliki akses permanen
                        $target->access_expires_at = null;
                    } else {
                        // Akses berlaku sampai akhir tanggal yang dipilih
                        $target->access_expires_at = Carbon::createFromFormat(
                            '!Y-m-d',
                            $validated['access_expiry_date'],
                            'Asia/Jakarta'
                        )
                            ->addDay()
                            ->startOfDay()
                            ->setTimezone(config('app.timezone', 'UTC'));
                    }
                }

                // Cabut akses
                if ($action === 'revoke') {
                    $target->is_active = false;
                    $target->setRememberToken(null);
                }

                // Role WRM aktif tidak memiliki masa kedaluwarsa
                if (
                    $target->role === 'wrm'
                    && $target->is_active
                ) {
                    $target->access_expires_at = null;
                }

                $target->save();
            }
        );

        return redirect()
            ->route('wrm.users.index')
            ->with('success', 'Data dan hak akses berhasil diperbarui.');
    }

    // ==========================
    // UPDATE ACCESS
    // ==========================

    public function updateAccess(
        Request $request,
        User $account
    ) {
        $this->authorizeTarget($request->user(), $account);
        $request->validate([
            'is_active' => 'required|boolean',
        ]);

        abort_if(
            (int) $request->user()->id === (int) $account->id,
            403,
            'Anda tidak dapat mengubah akses sendiri.'
        );

        // Pemberian akses harus melalui halaman Edit
        if ($request->boolean('is_active')) {
            return redirect()->route(
                'wrm.users.edit',
                $account
            );
        }

        // Pencabutan akses dapat langsung dilakukan
        $this->modifyAccount(
            $request,
            $account,
            function ($actor, $target) {
                $target->is_active = false;
                $target->setRememberToken(null);
                $target->save();
            }
        );

        return redirect()
            ->route('wrm.users.index')
            ->with('success', 'Hak akses berhasil dicabut.');
    }

    // ==========================
    // DELETE USER (SOFT DELETE)
    // ==========================

    public function destroy(
        Request $request,
        User $account
    ) {
        $this->modifyAccount(
            $request,
            $account,
            function ($actor, $target) {
                abort_if(
                    $actor->is($target),
                    403,
                    'Anda tidak dapat menghapus akun sendiri.'
                );

                $target->is_active = false;
                $target->setRememberToken(null);
                $target->save();
                $target->delete();
            }
        );

        return redirect()
            ->route('wrm.users.index')
            ->with('success', 'Akun berhasil diarsipkan.');
    }

    // Relasi pembimbing dipindahkan dari Assign Akses ke Edit Akun.
    public function assignTeacher(Request $request, User $account)
    {
        $this->authorizeTarget($request->user(), $account);
        $validated = $request->validate(['teacher_id' => 'required|integer|min:1']);

        $this->modifyAccount($request, $account, function ($actor, $target) use ($validated) {
            abort_unless(
                $target->role === 'murid',
                'manager_marketing',
                'marketing_so',
                'marketing_sc',
                'marketing_sosmed',
                403
            );
            abort_unless($target->hasActiveAccess(), 422, 'Akun murid tidak aktif.');

            $teacher = User::query()->where('role', 'pengajar')
                ->lockForUpdate()->find($validated['teacher_id']);
            if (!$teacher || !$teacher->hasActiveAccess()) {
                throw ValidationException::withMessages([
                    'teacher_id' => 'Pengajar tidak ditemukan atau tidak aktif.',
                ]);
            }

            DB::table('teacher_students')->insertOrIgnore([
                'teacher_id' => $teacher->id,
                'student_id' => $target->id,
                'assigned_by' => $actor->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('wrm.users.edit', $account)
            ->with('success', 'Relasi pengajar pembimbing berhasil disimpan.');
    }

    public function removeTeacher(Request $request, User $account, int $teacherId)
    {
        $this->modifyAccount($request, $account, function ($actor, $target) use ($teacherId) {
            abort_unless(
                $target->role === 'murid',
                'manager_marketing',
                'marketing_so',
                'marketing_sc',
                'marketing_sosmed',
                403
            );
            DB::table('teacher_students')->where('student_id', $target->id)
                ->where('teacher_id', $teacherId)->delete();
        });

        return redirect()->route('wrm.users.edit', $account)
            ->with('success', 'Relasi pengajar pembimbing berhasil dicabut.');
    }

    // ==========================
    // SECURE ACCOUNT MUTATION
    // ==========================

    private function modifyAccount(
        Request $request,
        User $account,
        Closure $callback
    ): void {
        DB::transaction(function () use ($request, $account, $callback) {
            $actorId = $request->user()->id;

            $accounts = User::query()
                ->whereIn('id', [
                    $actorId,
                    $account->id,
                ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $actor = $accounts->get($actorId);
            $target = $accounts->get($account->id);

            abort_unless($actor, 403);
            abort_unless($target, 404);
            $this->authorizeTarget($actor, $target);

            $callback($actor, $target);
        }, 3);
    }
}


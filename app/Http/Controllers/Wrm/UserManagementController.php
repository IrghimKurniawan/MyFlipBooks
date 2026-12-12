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
        'pengajar',
        'murid',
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

    // ==========================
    // LIST USERS
    // ==========================

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'role' => [
                'nullable',
                Rule::in(self::ROLES),
            ],
            'language' => [
                'nullable',
                Rule::in(self::LANGUAGES),
            ],
            'status' => 'nullable|in:active,inactive',
        ]);

        $users = User::query()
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
                    $query->where('language', $language);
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

        $totalUsers = User::count();

        $activeUsers = User::where('is_active', true)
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
            'languages' => self::LANGUAGES,
        ]);
    }

    // ==========================
    // CREATE FORM
    // ==========================

    public function create()
    {
        return view('wrm.users.form', [
            'account' => null,
            'languages' => self::LANGUAGES,
        ]);
    }

    // ==========================
    // STORE USER
    // ==========================

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|max:72|confirmed',
            'role' => [
                'required',
                Rule::in(self::ROLES),
            ],
            'language' => [
                Rule::requiredIf(
                    in_array($request->input('role'), ['pengajar', 'murid'], true)
                ),
                'nullable',
                'string',
                Rule::in(self::LANGUAGES),
            ],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $actor = User::query()
                ->lockForUpdate()
                ->find($request->user()->id);

            abort_unless(
                $actor && $actor->is_active
                && $actor->role === 'wrm',
                403
            );

            $account = new User();

            $account->name = $validated['name'];
            $account->email = $validated['email'];
            $account->password = Hash::make($validated['password']);
            $account->role = $validated['role'];
            $account->language = $validated['language'] ?? null;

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

    public function edit(User $account)
    {
        return view('wrm.users.form', [
            'account' => $account,
            'languages' => self::LANGUAGES,
        ]);
    }

    // ==========================
    // UPDATE USER
    // ==========================

    public function update(
        Request $request,
        User $account
    ) {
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
                Rule::in(self::ROLES),
            ],
            'language' => [
                Rule::requiredIf(
                    in_array($request->input('role'), ['pengajar', 'murid'], true)
                ),
                'nullable',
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
                $target->language = $validated['language'] ?? null;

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

            abort_unless(
                $actor && $actor->is_active
                && $actor->role === 'wrm',
                403,
                'Anda tidak memiliki hak akses.'
            );

            abort_unless($target, 404);

            $callback($actor, $target);
        }, 3);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ActiveUserMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $user = $request->user();

        if ($user && !$user->hasActiveAccess()) {

            $message = $user->accessStatus() === 'expired'
                ? 'Masa akses Anda telah habis.'
                : 'Hak akses Anda telah dinonaktifkan.';

            Auth::logout();

            $request->session()->invalidate();

            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors([
                    'email' => $message,
                ]);
        }

        return $next($request);
    }

    public function archive(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:255',
        ]);

        $users = User::onlyTrashed()

            ->when(
                $validated['search'] ?? null,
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

            ->orderByDesc('deleted_at')
            ->paginate(10)
            ->withQueryString();

        $totalArchived = User::onlyTrashed()->count();

        return view('wrm.users.archive', compact(
            'users',
            'totalArchived'
        ));
    }

    public function restore(Request $request, int $account)
    {
        DB::transaction(function () use ($request, $account) {

            $actorId = $request->user()->id;

            $accounts = User::withTrashed()

                ->whereIn('id', [
                    $actorId,
                    $account
                ])

                ->orderBy('id')

                ->lockForUpdate()

                ->get()

                ->keyBy('id');

            $actor = $accounts->get($actorId);

            $target = $accounts->get($account);

            // Pastikan administrator masih memiliki akses

            abort_unless(
                $actor
                && !$actor->trashed()
                && $actor->role === 'wrm'
                && $actor->hasActiveAccess(),
                403,
                'Anda tidak memiliki hak akses.'
            );

            // Pastikan akun berada di dalam arsip

            abort_unless(
                $target && $target->trashed(),
                404,
                'Akun tidak ditemukan di arsip.'
            );

            // Reset status dan masa berlaku akses

            $target->is_active = false;

            $target->access_expires_at = null;

            $target->setRememberToken(null);

            // Pulihkan akun

            $target->restore();

        }, 3);

        return redirect()
            ->route('wrm.users.archive')
            ->with(
                'success',
                'Akun berhasil dipulihkan. Silakan berikan kembali hak akses pengguna.'
            );
    }


}
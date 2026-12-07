<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentQuizController extends Controller
{
    public function index(Request $request)
    {
        $sessions = DB::table('quiz_session_participants as p')

            ->join(
                'quiz_sessions as s',
                's.id',
                '=',
                'p.session_id'
            )

            ->join(
                'users as u',
                'u.id',
                '=',
                's.host_id'
            )

            ->where('p.student_id', $request->user()->id)

            ->whereIn('s.status', [
                'waiting',
                'running',
                'finished'
            ])

            ->select(
                's.id',
                's.title',
                's.join_code',
                's.status',
                'u.name as host_name',
                'p.joined_at'
            )

            ->orderByDesc('s.created_at')
            ->get();

        return view(
            'quizzes.student',
            compact('sessions')
        );
    }

    public function join(Request $request)
    {
        $validated = $request->validate([
            'join_code' => 'required|digits:6',
        ]);

        DB::transaction(function () use ($request, $validated) {

            $session = DB::table('quiz_sessions')
                ->where('join_code', $validated['join_code'])
                ->lockForUpdate()
                ->first();

            if (!$session || $session->status !== 'waiting') {

                throw ValidationException::withMessages([
                    'join_code' =>
                        'Kode tidak valid atau sesi sudah ditutup.',
                ]);
            }

            $participant = DB::table('quiz_session_participants')

                ->where('session_id', $session->id)

                ->where('student_id', $request->user()->id)

                ->lockForUpdate()
                ->first();

            if (!$participant) {

                throw ValidationException::withMessages([
                    'join_code' =>
                        'Kamu tidak memiliki akses ke sesi Quiz ini.',
                ]);
            }

            if (!$participant->joined_at) {

                DB::table('quiz_session_participants')

                    ->where('id', $participant->id)

                    ->update([
                        'joined_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

        });

        return redirect()
            ->route('murid.quizzes.index')
            ->with(
                'success',
                'Berhasil bergabung. Tunggu pengajar memulai Quiz.'
            );
    }
}

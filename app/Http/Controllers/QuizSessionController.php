<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuizSessionController extends Controller
{
    public function store(Request $request, Quiz $quiz)
    {
        $user = $request->user();

        $isAdmin = in_array(
            $user->role,
            ['wrm', 'aa'],
            true
        );

        $validated = $request->validate([
            'student_ids' => 'required|array|min:1',

            'student_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')
                    ->where('role', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed')
                    ->where('is_active', true)
                    ->whereNull('deleted_at')
                    ->where(function ($query) {
                        $query->whereNull('access_expires_at')
                            ->orWhere('access_expires_at', '>', now());
                    }),
            ],
        ]);

        $sessionId = DB::transaction(function () use ($quiz, $user, $isAdmin, $validated) {

            $quiz = Quiz::query()
                ->lockForUpdate()
                ->findOrFail($quiz->id);

            abort_unless(
                $isAdmin ||
                (
                    $user->role === 'pengajar'
                    && (
                        (int) $quiz->created_by === (int) $user->id
                        || $quiz->is_shared
                    )
                ),
                403
            );

            abort_unless(
                $quiz->status === 'published',
                422,
                'Quiz belum dipublikasikan.'
            );

            $quiz->load('questions.options');

            abort_if(
                $quiz->questions->isEmpty(),
                422,
                'Quiz belum memiliki soal.'
            );

            // Salinan soal untuk menjaga riwayat Quiz

            // ==========================
// QUIZ SNAPSHOT
// ==========================

            $snapshot = $quiz->questions->map(function ($question) {

                $type = $question->type ?? 'multiple_choice';

                return [

                    'question' => $question->question,

                    'type' => $type,

                    'points' => (int) $question->points,

                    'time_limit' => (int) $question->time_limit,

                    // Pedoman penilaian khusus Essay
                    'answer_guide' => $type === 'essay'
                        ? $question->answer_guide
                        : null,

                    // Pilihan jawaban khusus Multiple Choice
                    'options' => $type === 'multiple_choice'
                        ? $question->options->map(function ($option) {

                            return [

                                'text' => $option->option_text,

                                'is_correct' => (bool) $option->is_correct,

                            ];

                        })->values()->all()
                        : [],

                ];

            })->values()->all();

            // Generate kode 6 digit

            do {
                $code = (string) random_int(100000, 999999);

                $sessionId = DB::table('quiz_sessions')
                    ->insertOrIgnore([
                        'quiz_id' => $quiz->id,
                        'host_id' => $user->id,
                        'title' => $quiz->title,
                        'join_code' => $code,
                        'quiz_snapshot' => json_encode(
                            $snapshot,
                            JSON_THROW_ON_ERROR
                        ),
                        'status' => 'waiting',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

            } while (!$sessionId);

            $sessionId = DB::table('quiz_sessions')
                ->where('join_code', $code)
                ->value('id');

            // Assign peserta ke sesi Quiz

            foreach ($validated['student_ids'] as $studentId) {

                DB::table('quiz_session_participants')->insert([
                    'session_id' => $sessionId,
                    'student_id' => $studentId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $sessionId;

        });

        return redirect()
            ->route('quiz-sessions.show', [
                'sessionId' => $sessionId,
            ])
            ->with('success', 'Sesi Quiz berhasil dibuat.');
    }

    public function show(Request $request, int $sessionId)
    {
        $session = $this->getHostSession(
            $request,
            $sessionId
        );

        $participants = DB::table('quiz_session_participants as p')

            ->join('users as u', 'u.id', '=', 'p.student_id')

            ->leftJoin('quiz_attempts as a', function ($join) {

                $join->on('a.session_id', '=', 'p.session_id')

                    ->on('a.student_id', '=', 'p.student_id');

            })

            ->where('p.session_id', $sessionId)

            ->select(

                'u.name',

                'p.student_id',

                'p.joined_at',

                'a.id as attempt_id',

                'a.earned_points',

                'a.score',

                'a.submitted_at'

            )

            ->orderBy('u.name')

            ->get();


        // ==========================
        // PARTICIPANT STATISTICS
        // ==========================

        $pendingReviewCount = $participants->filter(
            function ($participant) {

                return $participant->submitted_at !== null

                    && $participant->score === null;

            }
        )->count();


        $gradedCount = $participants->filter(
            function ($participant) {

                return $participant->submitted_at !== null

                    && $participant->score !== null;

            }
        )->count();


        return view('quizzes.host', compact(

            'session',

            'participants',

            'pendingReviewCount',

            'gradedCount'

        ));
    }


    public function start(Request $request, int $sessionId)
    {
        DB::transaction(function () use ($request, $sessionId) {

            $session = $this->getHostSession(
                $request,
                $sessionId,
                true
            );

            abort_unless(
                $session->status === 'waiting',
                422,
                'Sesi sudah dimulai atau ditutup.'
            );

            $joined = DB::table('quiz_session_participants')
                ->where('session_id', $sessionId)
                ->whereNotNull('joined_at')
                ->count();

            if ($joined === 0) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'session' => 'Belum ada peserta yang bergabung.',
                ]);
            }

            DB::table('quiz_sessions')
                ->where('id', $sessionId)
                ->update([
                    'status' => 'running',
                    'updated_at' => now(),
                ]);

        });

        return redirect()
            ->route('quiz-sessions.show', [
                'sessionId' => $sessionId,
            ])
            ->with('success', 'Quiz telah dimulai.');
    }


    private function getHostSession(
        Request $request,
        int $sessionId,
        bool $lock = false
    ) {
        $user = $request->user();

        $query = DB::table('quiz_sessions')
            ->select(
                'id',
                'quiz_id',
                'host_id',
                'title',
                'join_code',
                'status'
            )
            ->where('id', $sessionId);

        if ($lock) {
            $query->lockForUpdate();
        }

        $session = $query->first();

        abort_unless($session, 404);

        $isAdmin = in_array(
            $user->role,
            ['wrm', 'aa'],
            true
        );

        abort_unless(
            $isAdmin ||
            (
                $user->role === 'pengajar'
                && (int) $session->host_id === (int) $user->id
            ),
            403
        );

        return $session;
    }

}


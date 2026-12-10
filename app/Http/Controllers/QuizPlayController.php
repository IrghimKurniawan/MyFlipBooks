<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class QuizPlayController extends Controller
{
    // ==========================
    // HALAMAN PENGERJAAN QUIZ
    // ==========================

    public function show(Request $request, int $sessionId)
    {
        return DB::transaction(function () use ($request, $sessionId) {

            $session = $this->getSession($request, $sessionId);

            $studentId = $request->user()->id;

            $snapshot = json_decode(
                $session->quiz_snapshot,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $total = count($snapshot);

            abort_if(
                $total === 0,
                422,
                'Quiz tidak memiliki soal.'
            );

            $maxPoints = array_sum(
                array_column($snapshot, 'points')
            );


            // ==========================
            // GET QUIZ ATTEMPT
            // ==========================

            $attempt = DB::table('quiz_attempts')
                ->where('session_id', $sessionId)
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->first();


            // ==========================
            // RESULT / PENDING REVIEW
            // ==========================

            if ($attempt && $attempt->submitted_at) {

                return view('quizzes.play', [

                    'sessionId' => $sessionId,

                    'title' => $session->title,

                    'total' => $total,

                    'score' => $attempt->score,

                    'earnedPoints' => $attempt->earned_points,

                    'maxPoints' => $maxPoints,

                    'isSubmitted' => true,

                    'pendingReview' => $attempt->score === null,

                ]);

            }


            // ==========================
            // VALIDASI STATUS SESI
            // ==========================

            abort_unless(
                $session->status === 'running',
                403,
                'Quiz belum dimulai atau sudah ditutup.'
            );


            // ==========================
            // CREATE FIRST ATTEMPT
            // ==========================

            if (!$attempt) {

                $attemptId = DB::table('quiz_attempts')
                    ->insertGetId([

                        'session_id' => $sessionId,

                        'student_id' => $studentId,

                        'current_question' => 0,

                        'question_started_at' => now(),

                        'earned_points' => 0,

                        'answers' => json_encode(
                            [],
                            JSON_THROW_ON_ERROR
                        ),

                        'created_at' => now(),

                        'updated_at' => now(),

                    ]);

                $attempt = DB::table('quiz_attempts')
                    ->where('id', $attemptId)
                    ->first();

            }

            abort_unless(
                $attempt,
                404,
                'Data pengerjaan quiz tidak ditemukan.'
            );


            // ==========================
            // CURRENT QUESTION
            // ==========================

            $index = (int) $attempt->current_question;

            abort_unless(
                isset($snapshot[$index]),
                422,
                'Pertanyaan tidak ditemukan.'
            );

            $question = $snapshot[$index];


            // ==========================
            // SERVER TIMER
            // ==========================

            $deadline = Carbon::parse(
                $attempt->question_started_at
            )->addSeconds(
                    (int) $question['time_limit']
                );

            $remaining = max(
                0,
                $deadline->timestamp - now()->timestamp
            );


            // ==========================
            // SAFE QUESTION
            // ==========================

            $type = $question['type'] ?? 'multiple_choice';

            // Jangan kirim kunci jawaban dan answer guide

            $safeQuestion = [

                'type' => $type,

                'text' => $question['question'],

                'points' => $question['points'],

                'options' => $type === 'multiple_choice'
                    ? array_values(
                        array_column(
                            $question['options'] ?? [],
                            'text'
                        )
                    )
                    : [],

            ];


            // ==========================
            // RENDER QUIZ PLAYER
            // ==========================

            return view('quizzes.play', [

                'sessionId' => $sessionId,

                'title' => $session->title,

                'total' => $total,

                'index' => $index,

                'question' => $safeQuestion,

                'remaining' => $remaining,

                'score' => null,

                'earnedPoints' => $attempt->earned_points,

                'maxPoints' => $maxPoints,

                'isSubmitted' => false,

                'pendingReview' => false,

            ]);

        });
    }


    // ==========================
    // SIMPAN JAWABAN
    // ==========================

    public function answer(Request $request, int $sessionId)
    {
        $validated = $request->validate([

            'question_index' => 'required|integer|min:0',

            'option_index' => 'nullable|integer|between:0,3',

            'essay_answer' => 'nullable|string|max:5000',

            'skip' => 'nullable|boolean',

        ]);

        DB::transaction(function () use ($request, $sessionId, $validated) {

            $session = $this->getSession(
                $request,
                $sessionId
            );

            $studentId = $request->user()->id;


            // ==========================
            // GET ATTEMPT
            // ==========================

            $attempt = DB::table('quiz_attempts')
                ->where('session_id', $sessionId)
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $attempt,
                403,
                'Data pengerjaan quiz tidak ditemukan.'
            );


            // ==========================
            // PREVENT DOUBLE SUBMIT
            // ==========================

            if ($attempt->submitted_at) {

                return;

            }

            abort_unless(
                $session->status === 'running',
                403,
                'Quiz sudah ditutup atau belum dimulai.'
            );

            $index = (int) $attempt->current_question;

            // Tolak jawaban dari halaman soal sebelumnya

            if ((int) $validated['question_index'] !== $index) {

                return;

            }


            // ==========================
            // GET QUESTION SNAPSHOT
            // ==========================

            $snapshot = json_decode(
                $session->quiz_snapshot,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            abort_unless(
                isset($snapshot[$index]),
                422,
                'Pertanyaan tidak ditemukan.'
            );

            $question = $snapshot[$index];


            // ==========================
            // VALIDASI TIMER
            // ==========================

            $deadline = Carbon::parse(
                $attempt->question_started_at
            )->addSeconds(
                    (int) $question['time_limit']
                );

            $now = now();

            $expired = $now->greaterThanOrEqualTo(
                $deadline
            );


            // ==========================
            // QUESTION TYPE
            // ==========================

            $type = $question['type'] ?? 'multiple_choice';

            $selected = null;

            $essayAnswer = null;

            $isCorrect = null;

            $points = 0;

            $skipped = (bool) ($validated['skip'] ?? false);


            // ==========================
            // MULTIPLE CHOICE
            // ==========================

            if ($type === 'multiple_choice') {

                $selected = isset($validated['option_index'])
                    ? (int) $validated['option_index']
                    : null;

                // Jawaban terlambat atau dilewati

                if ($expired || $skipped) {

                    $selected = null;

                }

                if ($selected !== null) {

                    abort_unless(
                        isset($question['options'][$selected]),
                        422,
                        'Pilihan jawaban tidak valid.'
                    );

                }

                $isCorrect = $selected !== null

                    && !empty(
                    $question['options'][$selected]['is_correct']
                );

                $points = $isCorrect

                    ? (int) $question['points']

                    : 0;

            }


            // ==========================
            // ESSAY
            // ==========================
            elseif ($type === 'essay') {

                $essayAnswer = trim(
                    (string) ($validated['essay_answer'] ?? '')
                );

                // Essay kosong, dilewati, atau waktu habis

                if (
                    $expired ||
                    $skipped ||
                    $essayAnswer === ''
                ) {

                    $essayAnswer = null;

                    $points = 0;

                } else {

                    // Null berarti menunggu koreksi Pengajar

                    $points = null;

                }

            } else {

                abort(422, 'Tipe soal tidak valid.');

            }


            // ==========================
            // SAVE ANSWER
            // ==========================

            $answers = json_decode(
                $attempt->answers ?? '[]',
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $answers[] = [

                'question_index' => $index,

                'type' => $type,

                'selected_option' => $selected,

                'essay_answer' => $essayAnswer,

                'is_correct' => $isCorrect,

                'points' => $points,

                'graded' => $points !== null,

                'feedback' => null,

                'expired' => $expired,

            ];


            // ==========================
            // CALCULATE EARNED POINTS
            // ==========================

            $earnedPoints = (int) $attempt->earned_points

                + ($points ?? 0);

            $nextIndex = $index + 1;

            $finished = $nextIndex >= count($snapshot);


            // ==========================
            // CHECK PENDING ESSAY
            // ==========================

            $pendingReview = collect($answers)->contains(
                function ($answer) {

                    return ($answer['type'] ?? 'multiple_choice')
                        === 'essay'

                        && ($answer['points'] ?? null) === null;

                }
            );


            // ==========================
            // UPDATE ATTEMPT DATA
            // ==========================

            $data = [

                'answers' => json_encode(
                    $answers,
                    JSON_THROW_ON_ERROR
                    | JSON_UNESCAPED_UNICODE
                ),

                'earned_points' => $earnedPoints,

                'current_question' => $nextIndex,

                'question_started_at' => $finished
                    ? null
                    : $now,

                'updated_at' => $now,

            ];


            // ==========================
            // FINAL SCORE
            // ==========================

            $score = null;

            if ($finished) {

                $data['submitted_at'] = $now;

                // Nilai hanya dihitung jika semua soal
                // sudah selesai dinilai

                if (!$pendingReview) {

                    $maxPoints = array_sum(
                        array_column($snapshot, 'points')
                    );

                    $score = $maxPoints > 0

                        ? round(
                            ($earnedPoints / $maxPoints) * 100,
                            2
                        )

                        : 0;

                }

                $data['score'] = $score;

            }


            DB::table('quiz_attempts')
                ->where('id', $attempt->id)
                ->update($data);


            // ==========================
            // QUIZ COMPLETED
            // ==========================

            if ($finished) {


                // ==========================
                // REKAPITULASI NILAI
                // ==========================

                // Jangan terbitkan nilai jika essay
                // masih menunggu koreksi

                if (!$pendingReview) {

                    DB::table('grades')->insert([

                        'quiz_attempt_id' => $attempt->id,

                        'student_id' => $studentId,

                        'teacher_id' => $session->host_id,

                        'title' => $session->title,

                        'type' => 'quiz',

                        'score' => $score,

                        'created_at' => $now,

                        'updated_at' => $now,

                    ]);

                }


                // ==========================
                // CHECK SESSION COMPLETION
                // ==========================

                $joinedCount = DB::table(
                    'quiz_session_participants'
                )
                    ->where('session_id', $sessionId)
                    ->whereNotNull('joined_at')
                    ->count();


                $finishedCount = DB::table(
                    'quiz_attempts'
                )
                    ->where('session_id', $sessionId)
                    ->whereNotNull('submitted_at')
                    ->count();


                // Sesi tetap selesai meskipun ada
                // essay yang belum dikoreksi

                if ($finishedCount >= $joinedCount) {

                    DB::table('quiz_sessions')
                        ->where('id', $sessionId)
                        ->update([

                            'status' => 'finished',

                            'updated_at' => $now,

                        ]);

                }

            }

        });


        // ==========================
        // NEXT QUESTION / RESULT
        // ==========================

        return redirect()->route(
            'murid.quizzes.play',
            [
                'sessionId' => $sessionId,
            ]
        );
    }


    // ==========================
    // VALIDASI AKSES PESERTA
    // ==========================

    private function getSession(
        Request $request,
        int $sessionId
    ) {

        abort_unless(
            $request->user()->role === 'murid',
            403,
            'Akses ditolak.'
        );

        $session = DB::table('quiz_sessions')
            ->where('id', $sessionId)
            ->lockForUpdate()
            ->first();

        abort_unless(
            $session,
            404,
            'Sesi quiz tidak ditemukan.'
        );


        // ==========================
        // CHECK PARTICIPANT
        // ==========================

        $participant = DB::table(
            'quiz_session_participants'
        )
            ->where('session_id', $sessionId)
            ->where('student_id', $request->user()->id)
            ->whereNotNull('joined_at')
            ->exists();

        abort_unless(
            $participant,
            403,
            'Kamu belum bergabung ke sesi Quiz ini.'
        );

        return $session;
    }
}
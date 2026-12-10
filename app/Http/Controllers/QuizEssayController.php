<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuizEssayController extends Controller
{
    // ==========================
    // HALAMAN KOREKSI ESSAY
    // ==========================

    public function show(
        Request $request,
        int $sessionId,
        int $attemptId
    ) {

        $session = $this->getHostSession(
            $request,
            $sessionId
        );

        $attempt = $this->getAttempt(
            $sessionId,
            $attemptId
        );

        $snapshot = json_decode(
            $session->quiz_snapshot,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $answers = json_decode(
            $attempt->answers ?? '[]',
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $essays = $this->getPendingEssays(
            $snapshot,
            $answers
        );

        abort_if(
            empty($essays),
            422,
            'Tidak ada essay yang perlu dikoreksi.'
        );

        $student = DB::table('users')
            ->where('id', $attempt->student_id)
            ->first();

        abort_unless($student, 404);

        $maxPoints = array_sum(
            array_column($snapshot, 'points')
        );

        return view('quizzes.essay-grading', compact(
            'session',
            'attempt',
            'student',
            'essays',
            'maxPoints'
        ));
    }


    // ==========================
    // SIMPAN HASIL KOREKSI
    // ==========================

    public function store(
        Request $request,
        int $sessionId,
        int $attemptId
    ) {

        DB::transaction(function () use ($request, $sessionId, $attemptId) {

            $session = $this->getHostSession(
                $request,
                $sessionId,
                true
            );

            $attempt = $this->getAttempt(
                $sessionId,
                $attemptId,
                true
            );

            $snapshot = json_decode(
                $session->quiz_snapshot,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $answers = json_decode(
                $attempt->answers ?? '[]',
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $essays = $this->getPendingEssays(
                $snapshot,
                $answers
            );

            abort_if(
                empty($essays),
                422,
                'Tidak ada essay yang perlu dikoreksi.'
            );


            // ==========================
            // VALIDASI POIN DAN FEEDBACK
            // ==========================

            $rules = [

                'reviews' => [
                    'required',
                    'array',
                    'size:' . count($essays),
                ],

            ];

            foreach ($essays as $essay) {

                $index = $essay['question_index'];

                $rules["reviews.$index.points"] = [

                    'required',

                    'integer',

                    'min:0',

                    'max:' . $essay['max_points'],

                ];

                $rules["reviews.$index.feedback"] = [

                    'nullable',

                    'string',

                    'max:5000',

                ];

            }

            $validated = $request->validate(
                $rules
            );


            // ==========================
            // UPDATE JAWABAN ESSAY
            // ==========================

            foreach ($answers as $key => $answer) {

                $index = (int) $answer['question_index'];

                $type = $answer['type']
                    ?? 'multiple_choice';

                if ($type !== 'essay') {
                    continue;
                }

                // Lewati essay yang sudah dinilai
                if (($answer['points'] ?? null) !== null) {
                    continue;
                }

                $review = $validated['reviews'][$index];

                $answers[$key]['points'] =
                    (int) $review['points'];

                $answers[$key]['feedback'] =
                    $review['feedback'] ?? null;

                $answers[$key]['graded'] = true;

                $answers[$key]['graded_by'] =
                    $request->user()->id;

                $answers[$key]['graded_at'] =
                    now()->toDateTimeString();

            }


            // ==========================
            // HITUNG TOTAL POIN
            // ==========================

            $earnedPoints = 0;

            foreach ($answers as $answer) {

                abort_if(
                    ($answer['points'] ?? null) === null,
                    422,
                    'Masih terdapat soal yang belum dinilai.'
                );

                $earnedPoints += (int) $answer['points'];

            }

            $maxPoints = array_sum(
                array_column($snapshot, 'points')
            );

            $score = $maxPoints > 0
                ? round(
                    ($earnedPoints / $maxPoints) * 100,
                    2
                )
                : 0;

            $now = now();


            // ==========================
            // UPDATE QUIZ ATTEMPT
            // ==========================

            DB::table('quiz_attempts')
                ->where('id', $attemptId)
                ->update([

                    'answers' => json_encode(
                        $answers,
                        JSON_THROW_ON_ERROR
                        | JSON_UNESCAPED_UNICODE
                    ),

                    'earned_points' => $earnedPoints,

                    'score' => $score,

                    'updated_at' => $now,

                ]);


            // ==========================
            // REKAPITULASI NILAI
            // ==========================

            DB::table('grades')->insert([

                'quiz_attempt_id' => $attempt->id,

                'student_id' => $attempt->student_id,

                'teacher_id' => $session->host_id,

                'title' => $session->title,

                'type' => 'quiz',

                'score' => $score,

                'created_at' => $now,

                'updated_at' => $now,

            ]);

        });

        return redirect()
            ->route('quiz-sessions.show', [
                'sessionId' => $sessionId,
            ])
            ->with(
                'success',
                'Koreksi essay berhasil disimpan dan nilai telah diterbitkan.'
            );
    }


    // ==========================
    // AMBIL ESSAY BELUM DIKOREKSI
    // ==========================

    private function getPendingEssays(
        array $snapshot,
        array $answers
    ): array {

        $essays = [];

        foreach ($answers as $answer) {

            $type = $answer['type']
                ?? 'multiple_choice';

            if ($type !== 'essay') {
                continue;
            }

            if (($answer['points'] ?? null) !== null) {
                continue;
            }

            $index = (int) $answer['question_index'];

            abort_unless(
                isset($snapshot[$index]),
                422,
                'Data pertanyaan tidak ditemukan.'
            );

            $question = $snapshot[$index];

            abort_unless(
                ($question['type'] ?? 'multiple_choice') === 'essay',
                422,
                'Tipe pertanyaan tidak valid.'
            );

            $essays[] = [

                'question_index' => $index,

                'question' => $question['question'],

                'answer_guide' =>
                    $question['answer_guide'] ?? null,

                'essay_answer' =>
                    $answer['essay_answer'] ?? '',

                'max_points' =>
                    (int) $question['points'],

            ];

        }

        return $essays;
    }


    // ==========================
    // VALIDASI QUIZ ATTEMPT
    // ==========================

    private function getAttempt(
        int $sessionId,
        int $attemptId,
        bool $lock = false
    ) {

        $query = DB::table('quiz_attempts')

            ->where('id', $attemptId)

            ->where('session_id', $sessionId);

        if ($lock) {

            $query->lockForUpdate();

        }

        $attempt = $query->first();

        abort_unless(
            $attempt,
            404,
            'Data pengerjaan quiz tidak ditemukan.'
        );

        abort_unless(
            $attempt->submitted_at,
            422,
            'Peserta belum menyelesaikan quiz.'
        );

        abort_if(
            $attempt->score !== null,
            422,
            'Quiz ini sudah selesai dinilai.'
        );

        return $attempt;
    }


    // ==========================
    // VALIDASI HAK AKSES HOST
    // ==========================

    private function getHostSession(
        Request $request,
        int $sessionId,
        bool $lock = false
    ) {

        $user = $request->user();

        $query = DB::table('quiz_sessions')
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

        $isHost = $user->role === 'pengajar'

            && (int) $session->host_id ===
            (int) $user->id;

        abort_unless(
            $isAdmin || $isHost,
            403,
            'Kamu tidak memiliki akses untuk mengoreksi quiz ini.'
        );

        return $session;
    }
}
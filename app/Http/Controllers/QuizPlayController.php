<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class QuizPlayController extends Controller
{
    // ==========================
    // HALAMAN PENGERJAAN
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

            abort_if($total === 0, 422, 'Quiz tidak memiliki soal.');

            $maxPoints = array_sum(
                array_column($snapshot, 'points')
            );

            $attempt = DB::table('quiz_attempts')
                ->where('session_id', $sessionId)
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->first();

            // Tampilkan hasil jika sudah selesai

            if ($attempt && $attempt->submitted_at) {

                return view('quizzes.play', [
                    'sessionId' => $sessionId,
                    'title' => $session->title,
                    'total' => $total,
                    'score' => $attempt->score,
                    'earnedPoints' => $attempt->earned_points,
                    'maxPoints' => $maxPoints,
                ]);
            }

            abort_unless(
                $session->status === 'running',
                403,
                'Quiz belum dimulai atau sudah ditutup.'
            );

            // Buat attempt pertama kali

            if (!$attempt) {

                $attemptId = DB::table('quiz_attempts')
                    ->insertGetId([
                        'session_id' => $sessionId,
                        'student_id' => $studentId,
                        'current_question' => 0,
                        'question_started_at' => now(),
                        'earned_points' => 0,
                        'answers' => json_encode([]),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                $attempt = DB::table('quiz_attempts')
                    ->where('id', $attemptId)
                    ->first();
            }

            $index = (int) $attempt->current_question;

            abort_unless(isset($snapshot[$index]), 422);

            $question = $snapshot[$index];

            // Timer dihitung menggunakan waktu server

            $deadline = Carbon::parse(
                $attempt->question_started_at
            )->addSeconds((int) $question['time_limit']);

            $remaining = max(
                0,
                $deadline->timestamp - now()->timestamp
            );

            // Jangan kirim kunci jawaban ke browser murid

            $safeQuestion = [
                'text' => $question['question'],
                'points' => $question['points'],
                'options' => array_values(
                    array_column($question['options'], 'text')
                ),
            ];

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
        ]);

        DB::transaction(function () use ($request, $sessionId, $validated) {

            $session = $this->getSession($request, $sessionId);

            $studentId = $request->user()->id;

            $attempt = DB::table('quiz_attempts')
                ->where('session_id', $sessionId)
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->first();

            abort_unless($attempt, 403);

            // Hindari submit ulang

            if ($attempt->submitted_at) {
                return;
            }

            abort_unless($session->status === 'running', 403);

            $index = (int) $attempt->current_question;

            // Tolak request soal lama dari refresh/double click

            if ((int) $validated['question_index'] !== $index) {
                return;
            }

            $snapshot = json_decode(
                $session->quiz_snapshot,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            abort_unless(isset($snapshot[$index]), 422);

            $question = $snapshot[$index];

            $deadline = Carbon::parse(
                $attempt->question_started_at
            )->addSeconds((int) $question['time_limit']);

            $now = now();

            $expired = $now->greaterThanOrEqualTo($deadline);

            $selected = isset($validated['option_index'])
                ? (int) $validated['option_index']
                : null;

            // Jawaban setelah batas waktu dianggap kosong

            if ($expired) {
                $selected = null;
            }

            if ($selected !== null) {
                abort_unless(
                    isset($question['options'][$selected]),
                    422
                );
            }

            $isCorrect = $selected !== null
                && !empty(
                $question['options'][$selected]['is_correct']
            );

            $points = $isCorrect
                ? (int) $question['points']
                : 0;

            $answers = json_decode(
                $attempt->answers ?? '[]',
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $answers[] = [
                'question_index' => $index,
                'selected_option' => $selected,
                'is_correct' => $isCorrect,
                'points' => $points,
                'expired' => $expired,
            ];

            $earnedPoints = (int) $attempt->earned_points
                + $points;

            $nextIndex = $index + 1;

            $finished = $nextIndex >= count($snapshot);

            $data = [
                'answers' => json_encode(
                    $answers,
                    JSON_THROW_ON_ERROR
                ),
                'earned_points' => $earnedPoints,
                'current_question' => $nextIndex,
                'question_started_at' => $finished ? null : $now,
                'updated_at' => $now,
            ];

            // Hitung nilai akhir

            if ($finished) {

                $maxPoints = array_sum(
                    array_column($snapshot, 'points')
                );

                $score = $maxPoints > 0
                    ? round(($earnedPoints / $maxPoints) * 100, 2)
                    : 0;

                $data['score'] = $score;
                $data['submitted_at'] = $now;
            }

            DB::table('quiz_attempts')
                ->where('id', $attempt->id)
                ->update($data);

            // Integrasi otomatis ke Rekapitulasi Nilai

            if ($finished) {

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

                $joinedCount = DB::table(
                    'quiz_session_participants'
                )
                    ->where('session_id', $sessionId)
                    ->whereNotNull('joined_at')
                    ->count();

                $finishedCount = DB::table('quiz_attempts')
                    ->where('session_id', $sessionId)
                    ->whereNotNull('submitted_at')
                    ->count();

                // Akhiri sesi jika seluruh peserta
                // yang bergabung sudah selesai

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

        return redirect()->route('murid.quizzes.play', [
            'sessionId' => $sessionId,
        ]);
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
            403
        );

        $session = DB::table('quiz_sessions')
            ->where('id', $sessionId)
            ->lockForUpdate()
            ->first();

        abort_unless($session, 404);

        $participant = DB::table('quiz_session_participants')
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

<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Services\BookAssignmentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MuridDashboardController extends Controller
{
    public function index(
        Request $request,
        BookAssignmentAccess $access
    ) {
        $user = $request->user();

        abort_unless($user->role === 'murid', 403);
            $user = $request->user();

        abort_unless($user->role === 'murid', 403);

        // GATE ONBOARDING: wajib lengkapi data profil dulu sebelum masuk dashboard
        $hasRecord = \App\Models\MarketingRecord::where('record_type', 'student_registration')
            ->where(function ($q) use ($user) {
                $q->where('email', $user->email)
                    ->orWhere('full_name', $user->name);
            })
            ->whereNotNull('national_id')
            ->whereNotNull('birth_date')
            ->whereNotNull('phone')
            ->exists();

        if (!$hasRecord) {
            return redirect()
                ->route('murid.profile')
                ->with('info', 'Silakan lengkapi data profil terlebih dahulu sebelum mengakses dashboard.');
        }

        // BUKU PEMBELAJARAN
        $bookQuery = $access->books($user);
    

        // BUKU PEMBELAJARAN

        $bookQuery = $access->books($user);

        $totalBooks = (clone $bookQuery)->count();

        $recentBooks = (clone $bookQuery)
            ->latest('books.created_at')
            ->limit(3)
            ->get();

        // QUIZ TERSEDIA

        $quizQuery = DB::table('quiz_session_participants as p')

            ->join(
                'quiz_sessions as s',
                's.id',
                '=',
                'p.session_id'
            )

            ->leftJoin('quiz_attempts as a', function ($join) {
                $join->on('a.session_id', '=', 'p.session_id')
                    ->on('a.student_id', '=', 'p.student_id');
            })

            ->where('p.student_id', $user->id)

            ->whereNull('a.submitted_at')

            ->where(function ($query) {

                $query->where('s.status', 'waiting')

                    ->orWhere(function ($running) {

                        $running->where('s.status', 'running')
                            ->whereNotNull('p.joined_at');

                    });

            });

        $totalQuizzes = (clone $quizQuery)->count();

        $availableQuizzes = (clone $quizQuery)

            ->select(
                's.id',
                's.title',
                's.status',
                'p.joined_at'
            )

            ->orderByDesc('s.created_at')

            ->limit(5)

            ->get();

        // REKAPITULASI NILAI

        $gradeQuery = Grade::query()
            ->where('type', 'tugas')
            ->where('student_id', $user->id)
            ->whereNotNull('score');

        $totalGrades = (clone $gradeQuery)->count();

        $averageScore = (clone $gradeQuery)->avg('score');

        $recentGrades = (clone $gradeQuery)
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboards.murid', compact(
            'totalBooks',
            'recentBooks',
            'totalQuizzes',
            'availableQuizzes',
            'totalGrades',
            'averageScore',
            'recentGrades'
        ));
    }

    public function history()
    {
        return view('murid.history', ['completedItems' => collect()]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function staff(Request $request)
    {
        $user = $request->user();

        // Daftar program bahasa di Kukche Languages
        $languages = [
            ['id' => 'Mandarin', 'name' => 'Mandarin', 'code' => 'ZH', 'badgeClass' => 'bg-primary-subtle text-primary border-primary-subtle'],
            ['id' => 'Inggris',  'name' => 'Inggris',  'code' => 'EN', 'badgeClass' => 'bg-info-subtle text-info-emphasis border-info-subtle'],
            ['id' => 'Jepang',   'name' => 'Jepang',   'code' => 'JA', 'badgeClass' => 'bg-success-subtle text-success border-success-subtle'],
            ['id' => 'Korea',    'name' => 'Korea',    'code' => 'KO', 'badgeClass' => 'bg-secondary-subtle text-secondary-emphasis border-secondary-subtle'],
            ['id' => 'Arab',     'name' => 'Arab',     'code' => 'AR', 'badgeClass' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle'],
            ['id' => 'Jerman',   'name' => 'Jerman',   'code' => 'DE', 'badgeClass' => 'bg-danger-subtle text-danger border-danger-subtle'],
        ];

        $hasUserLanguage = Schema::hasColumn('users', 'language');
        $hasQuizLanguage = Schema::hasColumn('quizzes', 'language');
        $hasMiniGames    = Schema::hasTable('mini_games');

        $languageDataset = [];

        foreach ($languages as $lang) {
            $langName = $lang['name'];

            // 1. Hitung Pengajar & murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed
            if ($hasUserLanguage) {
                $teachers = User::where('role', 'pengajar')->where('language', $langName)->count();
                $activeTeachers = User::where('role', 'pengajar')->where('language', $langName)->where('is_active', true)->count();

                $students = User::where('role', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed')->where('language', $langName)->count();
                $activeStudents = User::where('role', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed')->where('language', $langName)->where('is_active', true)->count();
            } else {
                // Jika tabel users belum memiliki kolom language, hitung total keseluruhan di baris pertama agar tidak error
                $teachers = 0;
                $activeTeachers = 0;
                $students = 0;
                $activeStudents = 0;
            }

            // 2. Hitung Total Quiz per Bahasa
            $quizzes = $hasQuizLanguage
                ? Quiz::where('language', $langName)->count()
                : 0;

            // 3. Hitung Total Mini Games per Bahasa (aman jika tabel belum dimigrasi)
            $miniGames = 0;
            $gameTypes = 0;
            if ($hasMiniGames) {
                $miniGames = Schema::hasColumn('mini_games', 'language')
                    ? DB::table('mini_games')->where('language', $langName)->count()
                    : 0;
                $gameTypes = Schema::hasColumn('mini_games', 'type')
                    ? DB::table('mini_games')->where('language', $langName)->distinct('type')->count('type')
                    : 0;
            }

            $languageDataset[] = [
                'id'             => $lang['id'],
                'name'           => $langName,
                'code'           => $lang['code'],
                'badgeClass'     => $lang['badgeClass'],
                'teachers'       => $teachers,
                'activeTeachers' => $activeTeachers,
                'students'       => $students,
                'activeStudents' => $activeStudents,
                'quizzes'        => $quizzes,
                'miniGames'      => $miniGames,
                'gameTypes'      => $gameTypes,
            ];
        }

        // Fallback total user jika kolom users.language belum ditambahkan di roadmap berikutnya
        $overallStats = [
            'totalTeachers'  => User::where('role', 'pengajar')->count(),
            'activeTeachers' => User::where('role', 'pengajar')->where('is_active', true)->count(),
            'totalStudents'  => User::where('role', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed')->count(),
            'activeStudents' => User::where('role', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed')->where('is_active', true)->count(),
            'totalQuizzes'   => Quiz::count(),
            'totalGames'     => $hasMiniGames ? DB::table('mini_games')->count() : 0,
            'hasUserLang'    => $hasUserLanguage,
        ];

        if (($user->role ?? null) === 'marketing_sc') {
            return redirect()->route('sc-marketing.dashboard');
        }

        return view('dashboards.staff', compact('user', 'languageDataset', 'overallStats'));
    }
}

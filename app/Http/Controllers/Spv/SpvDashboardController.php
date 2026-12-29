<?php

namespace App\Http\Controllers\Spv;

use App\Http\Controllers\Controller;
use App\Models\CppGroupOption;
use App\Models\MarketingRecord;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpvDashboardController extends Controller
{
    public function index(Request $request)
    {
        // MASTER CABANG CPP

        $branches = CppGroupOption::where('category', 'branch')
            ->orderBy('name')
            ->pluck('name');

        // FILTER CABANG

        $validated = $request->validate([
            'branch' => [
                'nullable',
                'string',
                Rule::in($branches->all()),
            ],
        ]);

        $selectedBranch = $validated['branch'] ?? null;

        // DATA PESERTA MARKETING

        $query = MarketingRecord::query()
            ->where('record_type', 'student_registration');

        if ($selectedBranch) {
            $query->where('registered_branch_1', $selectedBranch);
        } else {
            $query->whereRaw('1 = 0');
        }

        // DAFTAR PESERTA

        $students = (clone $query)
            ->with('teacher:id,name')
            ->orderBy('full_name')
            ->paginate(15, [
                'id',
                'full_name',
                'language_1',
                'program_1',
                'registered_branch_1',
                'level',
                'schedule',
                'teacher_id',
            ])
            ->withQueryString();

        // DAFTAR PENGAJAR

        $teachers = User::query()
            ->where('role', 'pengajar')
            ->whereIn(
                'id',
                (clone $query)
                    ->whereNotNull('teacher_id')
                    ->select('teacher_id')
            )
            ->orderBy('name')
            ->get(['id', 'name', 'language']);

        $totalStudents = $students->total();

        $totalTeachers = $teachers->count();

        return view('dashboards.spv', compact(
            'branches',
            'selectedBranch',
            'students',
            'teachers',
            'totalStudents',
            'totalTeachers'
        ));
    }
}
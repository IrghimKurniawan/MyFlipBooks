<?php

namespace App\Http\Controllers;

use App\Models\TeacherSurvey;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TeacherSurveyController extends Controller
{
    public function create(Request $request): View
    {
        $student = $request->user();

        $teachers = User::query()
            ->where('role', 'pengajar')
            ->when(method_exists($student, 'assignedTeachers'), function ($q) use ($student) {
                $assignedIds = $student->assignedTeachers()->pluck('users.id');
                if ($assignedIds->isNotEmpty()) {
                    $q->whereIn('id', $assignedIds);
                }
            })
            ->orderBy('name')
            ->get();

        if ($teachers->isEmpty()) {
            $teachers = User::query()->where('role', 'pengajar')->orderBy('name')->get();
        }

        $selectedTeacherId = (int) ($request->query('teacher') ?? ($teachers->first()->id ?? 0));

        $sessionOptions = [];
        if (Schema::hasTable('teaching_schedules')) {
            $rows = DB::table('teaching_schedules')
                ->when($selectedTeacherId > 0, function ($q) use ($selectedTeacherId) {
                    $q->where(function ($sub) use ($selectedTeacherId) {
                        $sub->where('teacher_id', $selectedTeacherId)
                            ->orWhere('user_id', $selectedTeacherId);
                    });
                })
                ->orderBy('id')
                ->limit(24)
                ->get();

            foreach ($rows as $idx => $row) {
                $num = (int) ($row->meeting_number ?? $row->session_number ?? ($idx + 1));
                $topic = $row->title ?? $row->topic ?? $row->subject ?? ('Pertemuan ' . $num);
                $date = $row->date ?? $row->schedule_date ?? $row->scheduled_at ?? now()->toDateString();
                $startTime = $row->start_time ?? null;
                $endTime = $row->end_time ?? null;
                $timeRange = ($startTime && $endTime)
                    ? (substr((string) $startTime, 0, 5) . ' - ' . substr((string) $endTime, 0, 5))
                    : ($startTime ? substr((string) $startTime, 0, 5) : 'Fleksibel / Mandiri');

                $sessionOptions[$num] = [
                    'meeting_number' => $num,
                    'schedule_id' => $row->id ?? null,
                    'label' => 'Pertemuan ' . $num . ' â€” ' . $topic,
                    'topic' => $topic,
                    'date' => $date,
                    'time_range' => $timeRange,
                ];
            }
        }

        for ($m = 1; $m <= 16; $m++) {
            if (!isset($sessionOptions[$m])) {
                $sessionOptions[$m] = [
                    'meeting_number' => $m,
                    'schedule_id' => null,
                    'label' => 'Pertemuan ' . $m . ' (Sesi ' . $m . ')',
                    'topic' => 'Pertemuan ' . $m,
                    'date' => now()->toDateString(),
                    'time_range' => 'Fleksibel / Mandiri',
                ];
            }
        }
        ksort($sessionOptions);

        $submittedMeetings = [];
        if ($selectedTeacherId > 0) {
            foreach ($sessionOptions as $m => $opt) {
                $schedKey = $opt['schedule_id'] ?? 0;
                $hash = hash('sha256', $student->id . '|' . $selectedTeacherId . '|' . $m . '|' . $schedKey . '|' . config('app.key'));
                $altHash = hash('sha256', $student->id . '|' . $selectedTeacherId . '|' . $m . '|0|' . config('app.key'));

                $exists = TeacherSurvey::query()
                    ->whereIn('respondent_hash', [$hash, $altHash])
                    ->exists();

                if ($exists) {
                    $submittedMeetings[$m] = true;
                }
            }
        }

        $selectedMeeting = (int) ($request->query('meeting') ?? 0);
        if ($selectedMeeting <= 0) {
            foreach ($sessionOptions as $m => $opt) {
                if (empty($submittedMeetings[$m])) {
                    $selectedMeeting = $m;
                    break;
                }
            }
            if ($selectedMeeting <= 0) {
                $selectedMeeting = 1;
            }
        }

        $branchName = data_get($student, 'branch.name')
            ?? data_get($student, 'branch_name')
            ?? data_get($student, 'cabang')
            ?? (is_string(data_get($student, 'branch')) ? data_get($student, 'branch') : null);

        return view('surveys.create', [
            'teachers' => $teachers,
            'selectedTeacherId' => $selectedTeacherId,
            'sessionOptions' => array_values($sessionOptions),
            'selectedMeeting' => $selectedMeeting,
            'submittedMeetings' => $submittedMeetings,
            'branchName' => $branchName,
            'languages' => config('quiz.languages', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $student = $request->user();

        $validated = $request->validate([
            'teacher_id' => ['required', 'integer', 'exists:users,id'],
            'schedule_id' => ['nullable', 'integer'],
            'meeting_number' => ['required', 'integer', 'min:1', 'max:200'],
            'meeting_title' => ['nullable', 'string', 'max:150'],
            'meeting_date' => ['nullable', 'date'],
            'session_time' => ['nullable', 'string', 'max:60'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $scheduleKey = $validated['schedule_id'] ?? 0;
        $respondentHash = hash('sha256', $student->id . '|' . $validated['teacher_id'] . '|' . $validated['meeting_number'] . '|' . $scheduleKey . '|' . config('app.key'));
        $fallbackHash = hash('sha256', $student->id . '|' . $validated['teacher_id'] . '|' . $validated['meeting_number'] . '|0|' . config('app.key'));

        $alreadySubmitted = TeacherSurvey::query()
            ->whereIn('respondent_hash', [$respondentHash, $fallbackHash])
            ->exists();

        if ($alreadySubmitted) {
            return back()
                ->withInput()
                ->with('info', 'Survei untuk Pertemuan ' . $validated['meeting_number'] . ' sudah pernah kamu kirim (1x per pertemuan). Silakan pilih pertemuan lain.');
        }

        $branchName = data_get($student, 'branch.name')
            ?? data_get($student, 'branch_name')
            ?? data_get($student, 'cabang')
            ?? (is_string(data_get($student, 'branch')) ? data_get($student, 'branch') : null);

        $star = (int) $validated['rating'];
        $notesText = trim((string) ($validated['notes'] ?? ''));
        if (!empty($validated['session_time'])) {
            $timeInfo = 'Jam Sesi: ' . $validated['session_time'];
            $notesText = $notesText !== '' ? ($timeInfo . ' | Catatan Kelas: ' . $notesText) : $timeInfo;
        }

        TeacherSurvey::create([
            'teacher_id' => (int) $validated['teacher_id'],
            'schedule_id' => $validated['schedule_id'] ?? null,
            'meeting_number' => (int) $validated['meeting_number'],
            'meeting_title' => $validated['meeting_title'] ?? ('Pertemuan ' . $validated['meeting_number']),
            'meeting_date' => $validated['meeting_date'] ?? now()->toDateString(),
            'branch_name' => $branchName,
            'language' => $student->language ?? null,
            'respondent_hash' => $respondentHash,
            'rating_clarity' => $star,
            'rating_interaction' => $star,
            'rating_punctuality' => $star,
            'average_score' => number_format($star, 2, '.', ''),
            'notes' => $notesText !== '' ? $notesText : null,
        ]);

        return redirect()
            ->route('murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed.dashboard')
            ->with('success', 'Survei kelas hari ini untuk Pertemuan ' . $validated['meeting_number'] . ' berhasil dikirim ke WRM & AA.');
    }

    public function index(Request $request): View
    {
        $role = strtolower((string) ($request->user()->role ?? ''));
        abort_unless(in_array($role, ['wrm', 'aa', 'admin', 'superadmin'], true), 403);

        $query = TeacherSurvey::query()
            ->with('teacher')
            ->latest();

        if ($request->filled('branch')) {
            $query->where('branch_name', $request->string('branch')->toString());
        }

        if ($request->filled('teacher_id')) {
            $query->where('teacher_id', (int) $request->input('teacher_id'));
        }

        if ($request->filled('meeting_number')) {
            $query->where('meeting_number', (int) $request->input('meeting_number'));
        }

        $surveys = $query->paginate(20)->withQueryString();

        $branches = TeacherSurvey::query()
            ->whereNotNull('branch_name')
            ->where('branch_name', '!=', '')
            ->distinct()
            ->orderBy('branch_name')
            ->pluck('branch_name');

        if ($branches->isEmpty() && Schema::hasTable('users')) {
            if (Schema::hasColumn('users', 'branch_name')) {
                $branches = User::query()->whereNotNull('branch_name')->where('branch_name', '!=', '')->distinct()->orderBy('branch_name')->pluck('branch_name');
            } elseif (Schema::hasColumn('users', 'cabang')) {
                $branches = User::query()->whereNotNull('cabang')->where('cabang', '!=', '')->distinct()->orderBy('cabang')->pluck('cabang');
            }
        }

        $teachers = User::query()->where('role', 'pengajar')->orderBy('name')->get();

        $summary = [
            'total_responses' => TeacherSurvey::count(),
            'avg_overall' => round((float) (TeacherSurvey::avg('average_score') ?? 0), 2),
        ];

        return view('surveys.index', [
            'surveys' => $surveys,
            'branches' => $branches,
            'teachers' => $teachers,
            'summary' => $summary,
            'languages' => config('quiz.languages', []),
        ]);
    }
}

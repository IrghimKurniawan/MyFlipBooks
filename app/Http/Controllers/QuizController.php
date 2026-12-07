<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuizController extends Controller
{
    // ==========================
    // DAFTAR QUIZ
    // ==========================

    public function index(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'search' => 'nullable|string|max:255',
            'filter' => 'nullable|in:mine,shared,draft',
        ]);

        $query = Quiz::with('creator')
            ->withCount('questions');

        // Pengajar hanya dapat melihat Quiz sendiri
        // dan Quiz published yang dibagikan.

        if (!$this->isAdmin($user)) {

            $query->where(function ($q) use ($user) {

                $q->where('created_by', $user->id)

                    ->orWhere(function ($shared) {

                        $shared->where('is_shared', true)
                            ->where('status', 'published');

                    });
            });
        }

        // Search

        if ($request->filled('search')) {

            $query->where(
                'title',
                'like',
                '%' . $request->input('search') . '%'
            );
        }

        // Filter Quiz

        if ($request->input('filter') === 'mine') {

            $query->where('created_by', $user->id);

        } elseif ($request->input('filter') === 'shared') {

            $query->where('is_shared', true)
                ->where('status', 'published');

        } elseif ($request->input('filter') === 'draft') {

            $query->where('status', 'draft');
        }

        $quizzes = $query->latest()
            ->paginate(9)
            ->withQueryString();

        return view('quizzes.index', compact('quizzes'));
    }


    // ==========================
    // CREATE QUIZ
    // ==========================

    public function create()
    {
        $quiz = new Quiz([
            'status' => 'draft',
            'is_shared' => false,
        ]);

        return view('quizzes.form', compact('quiz'));
    }


    // ==========================
    // STORE QUIZ
    // ==========================

    public function store(Request $request)
    {
        $validated = $this->validateQuiz($request);

        $user = $request->user();

        DB::transaction(function () use ($validated, $user) {

            $quiz = Quiz::create([

                'created_by' => $user->id,

                'title' => $validated['title'],

                'description' =>
                    $validated['description'] ?? null,

                'status' => $validated['status'],

                // Hanya WRM dan AA yang boleh
                // membagikan Quiz sebagai materi bersama.

                'is_shared' => $this->isAdmin($user)
                    ? (bool) ($validated['is_shared'] ?? false)
                    : false,

            ]);

            $this->saveQuestions(
                $quiz,
                $validated['questions']
            );

        });

        return redirect()
            ->route('quizzes.index')
            ->with('success', 'Quiz berhasil dibuat.');
    }


    // ==========================
    // DETAIL QUIZ
    // ==========================

    public function show(Request $request, Quiz $quiz)
    {
        $user = $request->user();

        abort_unless(
            $this->canManage($user, $quiz)
            || (
                $user->role === 'pengajar'
                && $quiz->is_shared
                && $quiz->status === 'published'
            ),
            403
        );

        $quiz->load([
            'creator',
            'questions.options',
        ]);
        $students = User::where('role', 'murid')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('access_expires_at')
                    ->orWhere('access_expires_at', '>', now());
            })
            ->orderBy('name')
            ->get();
        $quizSessions = DB::table('quiz_sessions')
            ->where('quiz_id', $quiz->id)
            ->when(!$this->isAdmin($user), function ($query) use ($user) {
                $query->where('host_id', $user->id);
            })
            ->latest('id')
            ->get([
                'id',
                'title',
                'join_code',
                'status',
            ]);

        return view('quizzes.show', compact(
            'quiz',
            'students',
            'quizSessions'
        ));
    }


    // ==========================
    // EDIT QUIZ
    // ==========================

    public function edit(Request $request, Quiz $quiz)
    {
        abort_unless(
            $this->canManage($request->user(), $quiz),
            403
        );

        $quiz->load('questions.options');

        return view('quizzes.form', compact('quiz'));
    }


    // ==========================
    // UPDATE QUIZ
    // ==========================

    public function update(Request $request, Quiz $quiz)
    {
        $user = $request->user();

        abort_unless(
            $this->canManage($user, $quiz),
            403
        );

        $validated = $this->validateQuiz($request);

        DB::transaction(function () use ($quiz, $validated, $user) {

            $quiz = Quiz::query()
                ->lockForUpdate()
                ->findOrFail($quiz->id);

            abort_unless(
                $this->canManage($user, $quiz),
                403
            );

            $quiz->title = $validated['title'];

            $quiz->description =
                $validated['description'] ?? null;

            $quiz->status = $validated['status'];

            if ($this->isAdmin($user)) {

                $quiz->is_shared =
                    (bool) ($validated['is_shared'] ?? false);
            }

            $quiz->save();

            // Sementara belum ada sesi pengerjaan.
            // Pertanyaan lama diganti dengan data editor terbaru.

            $quiz->questions()->delete();

            $this->saveQuestions(
                $quiz,
                $validated['questions']
            );

        });

        return redirect()
            ->route('quizzes.index')
            ->with('success', 'Quiz berhasil diperbarui.');
    }


    // ==========================
    // DELETE QUIZ
    // ==========================

    public function destroy(Request $request, Quiz $quiz)
    {
        abort_unless(
            $this->canManage($request->user(), $quiz),
            403
        );

        $quiz->delete();

        return redirect()
            ->route('quizzes.index')
            ->with('success', 'Quiz berhasil diarsipkan.');
    }


    // ==========================
    // VALIDATION
    // ==========================

    private function validateQuiz(Request $request): array
    {
        return $request->validate([

            'title' => 'required|string|max:255',

            'description' => 'nullable|string|max:5000',

            'status' => 'required|in:draft,published',

            'is_shared' => 'nullable|boolean',

            'questions' => 'required|array|min:1|max:100',

            'questions.*.question' =>
                'required|string|max:5000',

            'questions.*.points' =>
                'required|integer|min:1|max:100',

            'questions.*.time_limit' =>
                'required|integer|min:5|max:300',

            'questions.*.options' =>
                'required|array|size:4',

            'questions.*.options.*' =>
                'required|string|max:1000',

            'questions.*.correct_option' =>
                'required|integer|between:0,3',

        ]);
    }


    // ==========================
    // SAVE QUESTIONS & OPTIONS
    // ==========================

    private function saveQuestions(
        Quiz $quiz,
        array $questions
    ): void {

        foreach (array_values($questions) as $index => $data) {

            $question = $quiz->questions()->create([

                'question' => $data['question'],

                'points' => $data['points'],

                'time_limit' => $data['time_limit'],

                'position' => $index + 1,

            ]);

            foreach (
                array_values($data['options'])
                as $optionIndex => $option
            ) {

                $question->options()->create([

                    'option_text' => $option,

                    'is_correct' =>
                        $optionIndex ===
                        (int) $data['correct_option'],

                    'position' => $optionIndex + 1,

                ]);
            }
        }
    }


    // ==========================
    // AUTHORIZATION
    // ==========================

    private function isAdmin(User $user): bool
    {
        return in_array(
            $user->role,
            ['wrm', 'aa'],
            true
        );
    }

    private function canManage(User $user, Quiz $quiz): bool
    {
        return $this->isAdmin($user)

            || (
                $user->role === 'pengajar'
                && (int) $quiz->created_by === (int) $user->id
            );
    }
}

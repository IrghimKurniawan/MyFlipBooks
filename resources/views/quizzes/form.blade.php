@extends('layouts.lms')

@section('title', $quiz->exists ? 'Edit Quiz' : 'Create Quiz')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/quizzes.css') }}">
@endpush

@section('content')

    @php

        $isEdit = $quiz->exists;

        $isAdmin = in_array(auth()->user()->role, ['wrm', 'aa'], true);

        $initialQuestions = old(
            'questions',
            $isEdit
                ? $quiz->questions
                    ->map(function ($question) {
                        return [
                            'question' => $question->question,

                            'type' => $question->type ?? 'multiple_choice',

                            'answer_guide' => $question->answer_guide,

                            'points' => $question->points,

                            'time_limit' => $question->time_limit,

                            'options' => $question->options->pluck('option_text')->values()->all(),

                            'correct_option' => $question->isEssay()
                                ? null
                                : (int) $question->options->values()->search(fn($option) => $option->is_correct),
                        ];
                    })
                    ->values()
                    ->all()
                : [],
        );

    @endphp

    <div class="quiz-page">

        <div class="quiz-page-header">

            <div>

                <a href="{{ route('quizzes.index', [], false) }}" class="text-decoration-none text-muted">

                    <i class="bi bi-arrow-left"></i>
                    Kembali ke Bank Quiz

                </a>

                <h3 class="mt-2">

                    {{ $isEdit ? 'Edit Quiz' : 'Create Quiz' }}

                </h3>

                <p>
                    Atur informasi Quiz dan buat pertanyaan.
                </p>

            </div>

        </div>


        {{-- VALIDATION --}}

        @if ($errors->any())

            <div class="alert alert-danger">

                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach

            </div>

        @endif


        <form action="{{ $isEdit ? route('quizzes.update', $quiz, false) : route('quizzes.store', [], false) }}"
            method="POST" id="quizForm">

            @csrf

            @if ($isEdit)
                @method('PUT')
            @endif


            {{-- QUIZ INFORMATION --}}

            <div class="quiz-editor-card mb-4">

                <h5 class="mb-4">

                    <i class="bi bi-info-circle me-2"></i>
                    Informasi Quiz

                </h5>

                <div class="mb-3">

                    <label class="form-label">
                        Judul Quiz
                    </label>

                    <input type="text" name="title" class="form-control" value="{{ old('title', $quiz->title) }}"
                        maxlength="255" placeholder="Masukkan judul Quiz" required>

                </div>

                {{-- QUIZ LANGUAGE --}}

                <div class="mb-3">

                    <label for="language" class="form-label">

                        <i class="bi bi-translate me-1"></i>

                        Quiz ini untuk bahasa apa?

                        <span class="text-danger">*</span>

                    </label>

                    <select name="language" id="language" class="form-select @error('language') is-invalid @enderror"
                        required>

                        <option value="">
                            -- Pilih Bahasa --
                        </option>

                        @foreach (config('quiz.languages', []) as $code => $name)
                            <option value="{{ $code }}" @selected(old('language', $quiz->language) === $code)>

                                {{ $name }}

                            </option>
                        @endforeach

                    </select>

                    @error('language')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <small class="text-muted">

                        Bahasa ini digunakan untuk mengelompokkan
                        dan memfilter Quiz pembelajaran.

                    </small>

                </div>


                <div class="mb-3">

                    <label class="form-label">
                        Deskripsi
                    </label>

                    <textarea name="description" class="form-control" rows="3" maxlength="5000">{{ old('description', $quiz->description) }}</textarea>

                </div>

                <div class="mb-3">

                    <label class="form-label">
                        Status Quiz
                    </label>

                    <select name="status" class="form-select">

                        <option value="draft" @selected(old('status', $quiz->status) === 'draft')>

                            Draft

                        </option>

                        <option value="published" @selected(old('status', $quiz->status) === 'published')>

                            Published

                        </option>

                    </select>

                </div>


                {{-- SHARE QUIZ - WRM & AA --}}

                @if ($isAdmin)
                    <input type="hidden" name="is_shared" value="0">

                    <div class="form-check form-switch">

                        <input type="checkbox" name="is_shared" id="isShared" class="form-check-input" value="1"
                            @checked(old('is_shared', $quiz->is_shared))>

                        <label for="isShared" class="form-check-label">

                            Sediakan Quiz untuk Pengajar

                        </label>

                    </div>

                    <small class="text-muted">

                        Quiz dapat dilihat pengajar lain jika
                        status Published dan pilihan ini aktif.

                    </small>
                @endif

            </div>

             @include('partials.virtual-keyboard')
             
            {{-- QUESTIONS HEADER --}}

            <div class="d-flex justify-content-between
                        align-items-center flex-wrap gap-2 mb-3">

                <h5 class="mb-0">

                    <i class="bi bi-list-check me-2"></i>
                    Daftar Pertanyaan

                </h5>

                <button type="button" class="btn btn-outline-primary" id="addQuestion">

                    <i class="bi bi-plus-lg"></i>
                    Tambah Soal

                </button>

            </div>


            {{-- DYNAMIC QUESTIONS --}}

            <div id="questionContainer"></div>


            {{-- TOTAL --}}

            <div class="quiz-editor-card mt-4">

                <div class="d-flex justify-content-between
                            align-items-center flex-wrap gap-3">

                    <div>

                        <strong id="totalQuestions">
                            0 Soal
                        </strong>

                        <div class="text-muted" id="totalPoints">
                            0 Poin
                        </div>

                    </div>

                    <div class="d-flex gap-2">

                        <a href="{{ route('quizzes.index', [], false) }}" class="btn btn-outline-secondary">

                            Batal

                        </a>

                        <button type="submit" class="btn btn-primary">

                            <i class="bi bi-save me-1"></i>

                            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Quiz' }}

                        </button>

                    </div>

                </div>

            </div>

        </form>

    </div>


    {{-- QUESTION TEMPLATE --}}

    <template id="questionTemplate">

        <div class="quiz-editor-card question-card mb-3">

            <div class="d-flex justify-content-between
                        align-items-center mb-3">

                <h5 class="question-number mb-0">
                    Pertanyaan
                </h5>

                <button type="button" class="btn btn-outline-danger btn-sm remove-question">

                    <i class="bi bi-trash"></i>

                </button>

            </div>


            {{-- QUESTION TEXT --}}

            <div class="mb-3">

                <label class="form-label">
                    Pertanyaan
                </label>

                <textarea data-field="question" class="form-control" placeholder="Masukkan pertanyaan..." rows="3"
                    maxlength="5000" required></textarea>

            </div>
            {{-- QUESTION TYPE --}}

            <div class="mb-3">

                <label class="form-label">
                    <i class="bi bi-ui-checks-grid me-1"></i>
                    Tipe Soal
                </label>

                <select data-field="type" class="form-select question-type" required>

                    <option value="multiple_choice">
                        Pilihan Ganda
                    </option>

                    <option value="essay">
                        Essay
                    </option>

                </select>

            </div>


            {{-- MULTIPLE CHOICE SECTION --}}

            <div class="multiple-choice-section">

                <label class="form-label">
                    Pilihan Jawaban
                </label>

                @foreach (['A', 'B', 'C', 'D'] as $index => $letter)
                    <div class="quiz-option-input mb-2">

                        <div class="quiz-option-letter">
                            {{ $letter }}
                        </div>

                        <input type="text" data-option="{{ $index }}" class="form-control"
                            placeholder="Pilihan {{ $letter }}" maxlength="1000" required>

                    </div>
                @endforeach

                {{-- CORRECT OPTION --}}

                <div class="mt-3 mb-3">

                    <label class="form-label">
                        <i class="bi bi-check-circle text-success"></i>
                        Kunci Jawaban
                    </label>

                    <select data-field="correct_option" class="form-select" required>

                        <option value="0">Jawaban A</option>
                        <option value="1">Jawaban B</option>
                        <option value="2">Jawaban C</option>
                        <option value="3">Jawaban D</option>

                    </select>

                </div>

            </div>


            {{-- ESSAY SECTION --}}

            <div class="essay-section d-none">

                <div class="mb-3">

                    <label class="form-label">

                        <i class="bi bi-pencil-square me-1"></i>

                        Pedoman Jawaban

                        <span class="text-muted">
                            (Opsional)
                        </span>

                    </label>

                    <textarea data-field="answer_guide" class="form-control" rows="4" maxlength="5000"
                        placeholder="Masukkan contoh jawaban atau pedoman penilaian essay..." disabled></textarea>

                    <small class="text-muted">
                        Pedoman jawaban hanya digunakan oleh
                        pengajar saat melakukan koreksi.
                    </small>

                </div>

                <div class="alert alert-light border">

                    <i class="bi bi-info-circle me-1"></i>

                    Jawaban essay akan dinilai secara manual
                    oleh pengajar setelah peserta menyelesaikan Quiz.

                </div>

            </div>


            {{-- SETTINGS --}}

            <div class="row g-3">

                <div class="col-md-6">

                    <label class="form-label">
                        Bobot Poin Maksimal
                    </label>

                    <input type="number" data-field="points" class="form-control" value="10" min="1"
                        max="100" required>

                </div>

                <div class="col-md-6">

                    <label class="form-label">
                        Durasi (detik)
                    </label>

                    <input type="number" data-field="time_limit" class="form-control" value="30" min="5"
                        max="300" required>

                </div>

            </div>

        </div>

    </template>

@endsection


@push('scripts')
    <script>
        window.quizEditorInitial =
            {{ \Illuminate\Support\Js::from($initialQuestions) }};
    </script>

    @vite('resources/js/quiz-editor.js')
@endpush

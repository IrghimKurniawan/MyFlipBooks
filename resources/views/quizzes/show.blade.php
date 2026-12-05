@extends('layouts.lms')

@section('title', 'Detail Quiz')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/quizzes.css') }}">
@endpush

@section('content')

    @php

        $user = auth()->user();

        $canManage = in_array($user->role, ['wrm', 'aa'], true) || (int) $quiz->created_by === (int) $user->id;

    @endphp

    <div class="quiz-page">

        <div class="quiz-page-header">

            <div>

                <a href="{{ route('quizzes.index', [], false) }}" class="text-muted text-decoration-none">

                    <i class="bi bi-arrow-left"></i>
                    Kembali ke Bank Quiz

                </a>

                <h3 class="mt-2">
                    {{ $quiz->title }}
                </h3>

                <p>{{ $quiz->description }}</p>

            </div>

            @if ($canManage)
                <a href="{{ route('quizzes.edit', $quiz, false) }}" class="btn btn-primary">

                    <i class="bi bi-pencil"></i>
                    Edit Quiz

                </a>
            @endif

        </div>


        {{-- STATISTICS --}}

        <div class="row g-3 mb-4">

            <div class="col-md-4">

                <div class="quiz-editor-card">

                    <small class="text-muted">
                        Total Pertanyaan
                    </small>

                    <h3 class="mb-0">
                        {{ $quiz->questions->count() }}
                    </h3>

                </div>

            </div>

            <div class="col-md-4">

                <div class="quiz-editor-card">

                    <small class="text-muted">
                        Total Poin
                    </small>

                    <h3 class="mb-0">
                        {{ $quiz->questions->sum('points') }}
                    </h3>

                </div>

            </div>

            <div class="col-md-4">

                <div class="quiz-editor-card">

                    <small class="text-muted">
                        Total Durasi
                    </small>

                    <h3 class="mb-0">

                        {{ $quiz->questions->sum('time_limit') }}
                        detik

                    </h3>

                </div>

            </div>

        </div>


        {{-- QUESTIONS --}}

        @foreach ($quiz->questions as $question)
            <div class="quiz-editor-card mb-3">

                <div
                    class="d-flex justify-content-between
                            align-items-center flex-wrap gap-2 mb-3">

                    <strong>

                        Pertanyaan {{ $loop->iteration }}

                    </strong>

                    <div class="text-muted small">

                        <i class="bi bi-clock"></i>

                        {{ $question->time_limit }} detik

                        &nbsp;|&nbsp;

                        {{ $question->points }} poin

                    </div>

                </div>

                <h5 class="mb-3">

                    {{ $question->question }}

                </h5>

                @foreach ($question->options as $option)
                    <div class="quiz-preview-option
                        {{ $option->is_correct ? 'correct' : '' }}">

                        <strong>

                            {{ chr(65 + $loop->index) }}.

                        </strong>

                        <span>

                            {{ $option->option_text }}

                        </span>

                        @if ($option->is_correct)
                            <i
                                class="bi bi-check-circle-fill ms-auto
                                      text-success"></i>
                        @endif

                    </div>
                @endforeach

            </div>
        @endforeach

    </div>

@endsection

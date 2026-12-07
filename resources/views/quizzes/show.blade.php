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
                <div class="quiz-language mb-2">

                    <i class="bi bi-translate"></i>

                    {{ $quiz->language_name }}

                </div>

                <p>{{ $quiz->description }}</p>

            </div>

            @if ($canManage)
                <a href="{{ route('quizzes.edit', $quiz, false) }}" class="btn btn-primary">

                    <i class="bi bi-pencil"></i>
                    Edit Quiz

                </a>
            @endif

        </div>

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())

            <div class="alert alert-danger">

                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach

            </div>

        @endif

        @if (session('join_code'))
            <div class="card p-4 text-center mb-4">

                <p class="text-muted mb-2">
                    Join Code
                </p>

                <h1 class="fw-bold text-primary" style="letter-spacing: 10px;">

                    {{ session('join_code') }}

                </h1>

                <p class="text-muted">
                    Bagikan kode ini kepada peserta.
                </p>

            </div>
        @endif

        @if ($quiz->status === 'published')

            <div class="quiz-editor-card mb-4">

                <h5>
                    <i class="bi bi-play-circle me-2"></i>
                    Host Quiz
                </h5>

                <form action="{{ route('quizzes.host', $quiz, false) }}" method="POST">

                    @csrf

                    <label class="form-label mt-3">
                        Pilih Peserta
                    </label>

                    <div class="border rounded p-3 mb-3" style="max-height: 250px; overflow-y: auto;">

                        @forelse ($students as $student)
                            <div class="form-check mb-2">

                                <input type="checkbox" class="form-check-input" name="student_ids[]"
                                    value="{{ $student->id }}" id="student{{ $student->id }}">

                                <label class="form-check-label" for="student{{ $student->id }}">

                                    {{ $student->name }}

                                </label>

                            </div>

                        @empty

                            <p class="text-muted mb-0">
                                Belum ada murid aktif.
                            </p>
                        @endforelse

                    </div>

                    <button type="submit" class="btn btn-primary" @disabled($students->isEmpty())>

                        <i class="bi bi-play-fill"></i>
                        Host Quiz

                    </button>

                </form>

            </div>

        @endif

        <div class="quiz-editor-card mb-4">

            <h5 class="mb-3">
                <i class="bi bi-clock-history me-2"></i>
                Daftar Sesi Quiz
            </h5>

            @forelse ($quizSessions as $item)
                <div class="d-flex justify-content-between
                    align-items-center border-bottom py-3 gap-2">

                    <div>

                        <strong>{{ $item->title }}</strong>

                        <div class="small text-muted">

                            Code: {{ $item->join_code }}
                            | {{ ucfirst($item->status) }}

                        </div>

                    </div>

                    <a href="{{ route('quiz-sessions.show', ['sessionId' => $item->id], false) }}"
                        class="btn btn-outline-primary btn-sm">

                        Buka Sesi

                    </a>

                </div>

            @empty

                <p class="text-muted mb-0">
                    Belum ada sesi Quiz.
                </p>
            @endforelse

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

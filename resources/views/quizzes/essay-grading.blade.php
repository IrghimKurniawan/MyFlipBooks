@extends('layouts.lms')

@section('title', 'Koreksi Essay')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/quizzes.css') }}">
@endpush

@section('content')

    <div class="quiz-page">

        {{-- HEADER --}}

        <a href="{{ route('quiz-sessions.show', ['sessionId' => $session->id], false) }}"
            class="text-decoration-none text-muted">

            <i class="bi bi-arrow-left me-1"></i>
            Kembali ke Host Quiz

        </a>

        <div class="quiz-page-header mt-3">

            <div>

                <h3>Koreksi Essay</h3>

                <p>{{ $session->title }}</p>

            </div>

            <span class="badge bg-warning text-dark">

                Menunggu Koreksi

            </span>

        </div>


        {{-- VALIDATION --}}

        @if ($errors->any())

            <div class="alert alert-danger">

                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach

            </div>

        @endif


        {{-- STUDENT INFORMATION --}}

        <div class="quiz-editor-card mb-4">

            <div class="d-flex align-items-center gap-3">

                <div class="essay-student-avatar">

                    <i class="bi bi-person-fill"></i>

                </div>

                <div>

                    <small class="text-muted">
                        Nama Peserta
                    </small>

                    <h5 class="mb-1">
                        {{ $student->name }}
                    </h5>

                    <small class="text-muted">
                        {{ $student->email }}
                    </small>

                </div>

            </div>

        </div>


        {{-- STATISTICS --}}

        <div class="row g-3 mb-4">

            <div class="col-md-4">

                <div class="quiz-editor-card h-100">

                    <small class="text-muted">
                        Poin Sudah Dinilai
                    </small>

                    <h2 class="mt-2 mb-0">
                        {{ $attempt->earned_points }}
                    </h2>

                </div>

            </div>

            <div class="col-md-4">

                <div class="quiz-editor-card h-100">

                    <small class="text-muted">
                        Essay Belum Dikoreksi
                    </small>

                    <h2 class="mt-2 mb-0">
                        {{ count($essays) }} Soal
                    </h2>

                </div>

            </div>

            <div class="col-md-4">

                <div class="quiz-editor-card h-100">

                    <small class="text-muted">
                        Total Poin Maksimal
                    </small>

                    <h2 class="mt-2 mb-0">
                        {{ $maxPoints }}
                    </h2>

                </div>

            </div>

        </div>


        {{-- GRADING FORM --}}

        <form method="POST" id="essayGradingForm" data-earned-points="{{ $attempt->earned_points }}"
            data-max-points="{{ $maxPoints }}"
            action="{{ route(
                'quiz-sessions.essay.store',
                [
                    'sessionId' => $session->id,
                    'attemptId' => $attempt->id,
                ],
                false,
            ) }}">

            @csrf


            {{-- ESSAY QUESTIONS --}}

            @foreach ($essays as $essay)
                @php
                    $index = $essay['question_index'];
                @endphp

                <div class="quiz-editor-card essay-grading-card mb-4">

                    {{-- QUESTION HEADER --}}

                    <div
                        class="d-flex justify-content-between
                                align-items-center flex-wrap gap-2 mb-3">

                        <h5 class="mb-0">

                            <i class="bi bi-pencil-square me-2"></i>

                            Pertanyaan {{ $index + 1 }}

                        </h5>

                        <span class="badge bg-primary">

                            {{ $essay['max_points'] }} Poin

                        </span>

                    </div>


                    {{-- QUESTION --}}

                    <div class="essay-question mb-4">

                        <label class="form-label fw-bold">
                            Pertanyaan
                        </label>

                        <div class="essay-question-text">

                            {{ $essay['question'] }}

                        </div>

                    </div>


                    {{-- ANSWER GUIDE --}}

                    <div class="essay-guide-box mb-4">

                        <h6>

                            <i class="bi bi-lightbulb me-1"></i>

                            Pedoman Jawaban

                        </h6>

                        @if (!empty($essay['answer_guide']))
                            <div class="essay-text-content">

                                {{ $essay['answer_guide'] }}

                            </div>
                        @else
                            <small class="text-muted">

                                Tidak ada pedoman jawaban.
                                Gunakan pertimbangan akademik
                                dalam memberikan penilaian.

                            </small>
                        @endif

                    </div>


                    {{-- STUDENT ANSWER --}}

                    <div class="essay-student-answer mb-4">

                        <h6>

                            <i class="bi bi-chat-left-text me-1"></i>

                            Jawaban Peserta

                        </h6>

                        <div class="essay-text-content">

                            {{ $essay['essay_answer'] }}

                        </div>

                    </div>


                    {{-- POINTS --}}

                    <div class="mb-4">

                        <label class="form-label fw-bold">

                            Poin yang Diberikan

                        </label>

                        <div class="input-group essay-point-group">

                            <input type="number" name="reviews[{{ $index }}][points]"
                                class="form-control essay-point-input
                                @error('reviews.' . $index . '.points') is-invalid @enderror"
                                value="{{ old('reviews.' . $index . '.points') }}" min="0"
                                max="{{ $essay['max_points'] }}" step="1" placeholder="Masukkan poin" required>

                            <span class="input-group-text">

                                / {{ $essay['max_points'] }}

                            </span>

                        </div>

                        @error('reviews.' . $index . '.points')
                            <small class="text-danger">
                                {{ $message }}
                            </small>
                        @enderror

                        <small class="text-muted">

                            Berikan poin antara 0 sampai
                            {{ $essay['max_points'] }}.

                        </small>

                    </div>


                    {{-- FEEDBACK --}}

                    <div>

                        <label class="form-label fw-bold">

                            Feedback Pengajar

                            <span class="text-muted fw-normal">
                                (Opsional)
                            </span>

                        </label>

                        <textarea name="reviews[{{ $index }}][feedback]"
                            class="form-control
                            @error('reviews.' . $index . '.feedback') is-invalid @enderror"
                            rows="4" maxlength="5000" placeholder="Masukkan evaluasi, saran, atau koreksi untuk peserta...">{{ old('reviews.' . $index . '.feedback') }}</textarea>

                        @error('reviews.' . $index . '.feedback')
                            <small class="text-danger">
                                {{ $message }}
                            </small>
                        @enderror

                    </div>

                </div>
            @endforeach


            {{-- FINAL SCORE SUMMARY --}}

            <div class="quiz-editor-card mb-4">

                <h5 class="mb-4">

                    <i class="bi bi-calculator me-2"></i>

                    Ringkasan Penilaian

                </h5>

                <div class="row g-3">

                    <div class="col-md-3">

                        <small class="text-muted">
                            Poin Sudah Dinilai
                        </small>

                        <h4 class="mt-2">

                            {{ $attempt->earned_points }}

                        </h4>

                    </div>

                    <div class="col-md-3">

                        <small class="text-muted">
                            Tambahan Poin Essay
                        </small>

                        <h4 class="mt-2" id="essayTotalPoints">
                            0
                        </h4>

                    </div>

                    <div class="col-md-3">

                        <small class="text-muted">
                            Total Poin
                        </small>

                        <h4 class="mt-2">

                            <span id="finalEarnedPoints">
                                {{ $attempt->earned_points }}
                            </span>

                            / {{ $maxPoints }}

                        </h4>

                    </div>

                    <div class="col-md-3">

                        <small class="text-muted">
                            Estimasi Nilai Akhir
                        </small>

                        <h4 class="mt-2 text-primary fw-bold" id="finalScore">

                            -

                        </h4>

                    </div>

                </div>


                {{-- WARNING --}}

                <div class="alert alert-warning mt-3 mb-0">

                    <i class="bi bi-exclamation-triangle me-2"></i>

                    Pastikan seluruh jawaban telah dikoreksi
                    dengan benar. Setelah nilai diterbitkan,
                    koreksi essay tidak dapat dilakukan ulang.

                </div>

            </div>


            {{-- ACTIONS --}}

            <div class="quiz-editor-card mb-4">

                <div class="d-flex justify-content-end
                            flex-wrap gap-2">

                    <a href="{{ route(
                        'quiz-sessions.show',
                        [
                            'sessionId' => $session->id,
                        ],
                        false,
                    ) }}"
                        class="btn btn-outline-secondary">

                        Batal

                    </a>

                    <button type="submit" class="btn btn-primary" id="publishGradeButton">

                        <i class="bi bi-check-circle me-1"></i>

                        Simpan Koreksi & Terbitkan Nilai

                    </button>

                </div>

            </div>

        </form>

    </div>

@endsection
@push('scripts')
    @vite('resources/js/quiz-essay-grading.js')
@endpush

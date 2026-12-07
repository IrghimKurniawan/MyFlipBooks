@extends('layouts.lms')

@section('title', 'Daftar Quiz')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/quizzes.css') }}">
@endpush

@section('content')

    <div class="quiz-page">

        <div class="quiz-page-header">

            <div>

                <h3>Daftar Quiz</h3>

                <p>
                    Ikuti Quiz yang diberikan oleh pengajar.
                </p>

            </div>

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


        {{-- JOIN CODE --}}

        <div class="quiz-editor-card mb-4">

            <div class="d-flex align-items-center gap-3 mb-4">

                <i class="bi bi-controller fs-1 text-primary"></i>

                <div>

                    <h5 class="mb-1">
                        Enter a Join Code
                    </h5>

                    <small class="text-muted">
                        Masukkan kode Quiz dari pengajar.
                    </small>

                </div>

            </div>

            <form action="{{ route('murid.quizzes.join', [], false) }}" method="POST" class="row g-2">

                @csrf

                <div class="col-md-8">

                    <input type="text" name="join_code" class="form-control" placeholder="Enter your join code..."
                        inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" required>

                </div>

                <div class="col-md-4">

                    <button type="submit" class="btn btn-primary w-100">

                        Join Now

                    </button>

                </div>

            </form>

        </div>


        {{-- ASSIGNED QUIZ --}}

        <h5 class="fw-bold mb-3">

            <i class="bi bi-clipboard-check me-2"></i>
            Quiz Ditugaskan

        </h5>

        <div class="quiz-grid">

            @forelse ($sessions->whereIn('status', ['waiting', 'running']) as $session)
                <div class="quiz-card">

                    <div class="quiz-cover">

                        <i class="bi bi-ui-checks-grid"></i>

                    </div>

                    <div class="quiz-card-body">

                        <h5>{{ $session->title }}</h5>

                        <p class="text-muted small">

                            Pengajar: {{ $session->host_name }}

                        </p>

                        @if ($session->status === 'running')
                            @if ($session->joined_at)
                                <div class="alert alert-success">

                                    Quiz sudah dimulai!

                                </div>

                                <a href="{{ route('murid.quizzes.play', ['sessionId' => $session->id], false) }}"
                                    class="btn btn-primary w-100">

                                    <i class="bi bi-play-fill"></i>
                                    Mulai Kerjakan

                                </a>
                            @else
                                <div class="alert alert-warning mb-0">

                                    Sesi sudah dimulai.
                                    Waktu bergabung telah ditutup.

                                </div>
                            @endif
                        @elseif ($session->joined_at)
                            <div class="alert alert-info mb-0">

                                <i class="bi bi-clock me-1"></i>
                                Waiting for host...

                            </div>
                        @else
                            <form action="{{ route('murid.quizzes.join', [], false) }}" method="POST">

                                @csrf

                                <input type="hidden" name="join_code" value="{{ $session->join_code }}">

                                <button type="submit" class="btn btn-primary w-100">

                                    Join Quiz

                                </button>

                            </form>
                        @endif

                    </div>

                </div>

            @empty

                <div class="quiz-empty">

                    <i class="bi bi-clipboard-x"></i>

                    <h5>Belum ada Quiz</h5>

                    <p>
                        Tunggu pengajar memberikan Quiz.
                    </p>

                </div>
            @endforelse

        </div>


        {{-- HISTORY --}}

        <h5 class="fw-bold mt-4 mb-3">

            <i class="bi bi-clock-history me-2"></i>
            Riwayat Quiz

        </h5>

        <div class="quiz-editor-card">

            @forelse ($sessions->where('status', 'finished')->whereNotNull('joined_at') as $session)
                <div
                    class="d-flex justify-content-between
                    align-items-center flex-wrap
                    gap-3 border-bottom py-3">

                    <div>

                        <strong>{{ $session->title }}</strong>

                        <div class="text-muted small">

                            <i class="bi bi-person me-1"></i>
                            Pengajar: {{ $session->host_name }}

                        </div>

                        <div class="text-success small mt-1">

                            <i class="bi bi-check-circle me-1"></i>
                            Sesi telah berakhir

                        </div>

                    </div>

                    <a href="{{ route('murid.quizzes.play', ['sessionId' => $session->id], false) }}"
                        class="btn btn-outline-primary btn-sm">

                        <i class="bi bi-eye me-1"></i>
                        Lihat Hasil Quiz

                    </a>

                </div>

            @empty

                <p class="text-muted mb-0">
                    Belum ada riwayat Quiz.
                </p>
            @endforelse

        </div>


    </div>

@endsection
@push('scripts')
    <script>
        @if ($sessions->where('status', 'waiting')->whereNotNull('joined_at')->isNotEmpty())

            setInterval(function() {

                const focused = document.activeElement;

                if (focused && focused.matches('input, textarea, select')) {
                    return;
                }

                window.location.reload();

            }, 4000);
        @endif
    </script>
@endpush

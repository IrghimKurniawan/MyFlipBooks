@extends('layouts.lms')

@section('title', 'Host Quiz')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/quizzes.css') }}">
@endpush

@section('content')

    <div class="quiz-page">

        <a href="{{ route('quizzes.index', [], false) }}" class="text-decoration-none text-muted">
            <i class="bi bi-arrow-left"></i>
            Kembali ke Bank Quiz
        </a>

        <div class="quiz-page-header mt-3">
            <div>
                <h3>{{ $session->title }}</h3>
                <p>Host Dashboard</p>
            </div>

            <span class="badge bg-primary">
                {{ ucfirst($session->status) }}
            </span>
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

        <div class="quiz-editor-card text-center mb-4">

            <small class="text-muted">
                JOIN CODE
            </small>

            <h1 class="display-3 fw-bold text-primary" style="letter-spacing: 10px">

                {{ $session->join_code }}

            </h1>

            <button type="button" class="btn btn-outline-primary" id="copyCode" data-code="{{ $session->join_code }}">

                <i class="bi bi-copy"></i>
                Copy Code

            </button>

        </div>

        {{-- STATISTICS --}}

        @php
            $joined = $participants->whereNotNull('joined_at')->count();

            $finished = $participants->whereNotNull('submitted_at')->count();
        @endphp

        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="quiz-editor-card">
                    <small class="text-muted">Total Peserta</small>
                    <h2>{{ $participants->count() }}</h2>
                </div>
            </div>

            <div class="col-md-4">
                <div class="quiz-editor-card">
                    <small class="text-muted">Sudah Join</small>
                    <h2 class="text-success">{{ $joined }}</h2>
                </div>
            </div>

            <div class="col-md-4">
                <div class="quiz-editor-card">
                    <small class="text-muted">Selesai</small>
                    <h2>{{ $finished }}</h2>
                </div>
            </div>

        </div>

        {{-- PARTICIPANTS --}}

        <div class="quiz-editor-card mb-4">

            <h5 class="mb-3">
                <i class="bi bi-people me-2"></i>
                Daftar Peserta
            </h5>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>
                        <tr>
                            <th>Nama Peserta</th>
                            <th>Status</th>
                            <th>Nilai</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($participants as $participant)
                            <tr>

                                <td>
                                    <i class="bi bi-person-circle me-2"></i>
                                    {{ $participant->name }}
                                </td>

                                <td>

                                    @if ($participant->submitted_at)
                                        <span class="badge bg-success">
                                            Selesai
                                        </span>
                                    @elseif ($participant->joined_at)
                                        <span class="badge bg-primary">
                                            Joined
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            Belum Join
                                        </span>
                                    @endif

                                </td>

                                <td>
                                    {{ $participant->score ?? '-' }}
                                </td>

                            </tr>
                        @endforeach

                    </tbody>

                </table>

            </div>

        </div>

        {{-- START QUIZ --}}

        @if ($session->status === 'waiting')
            <form method="POST"
                action="{{ route('quiz-sessions.start', ['sessionId' => $session->id], false) }}">

                @csrf

                <button type="submit" class="btn btn-primary btn-lg w-100" @disabled($joined === 0)>

                    <i class="bi bi-play-fill"></i>
                    Start Quiz

                </button>

            </form>
        @elseif ($session->status === 'running')
            <div class="alert alert-info text-center">
                Quiz sedang berlangsung...
            </div>
        @elseif ($session->status === 'finished')
            <div class="alert alert-success text-center">
                Semua peserta yang bergabung telah menyelesaikan Quiz.
            </div>

            <a href="{{ route('grades.index', [], false) }}" class="btn btn-primary w-100">
                Lihat Rekapitulasi Nilai
            </a>
        @endif

    </div>

@endsection


@push('scripts')
    <script>
        document.getElementById('copyCode')
            ?.addEventListener('click', async function() {

                try {
                    await navigator.clipboard.writeText(
                        this.dataset.code
                    );

                    this.textContent = 'Copied!';
                } catch {
                    alert('Silakan salin kode secara manual.');
                }
            });

        // Refresh daftar peserta setiap 4 detik

        @if (in_array($session->status, ['waiting', 'running'], true))

            setTimeout(function() {
                window.location.reload();
            }, 4000);
        @endif
    </script>
@endpush

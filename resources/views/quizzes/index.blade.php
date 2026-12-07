@extends('layouts.lms')

@section('title', 'Daftar Quiz')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/quizzes.css') }}">
@endpush

@section('content')

    @php
        $user = auth()->user();

        $isAdmin = in_array($user->role, ['wrm', 'aa'], true);
    @endphp

    <div class="quiz-page">

        {{-- HEADER --}}

        <div class="quiz-page-header">

            <div>
                <h3>Bank Quiz</h3>

                <p>
                    Buat dan kelola Quiz pembelajaran.
                </p>
            </div>

            <a href="{{ route('quizzes.create', [], false) }}" class="btn btn-primary">

                <i class="bi bi-plus-lg me-1"></i>
                Create Quiz

            </a>

        </div>


        {{-- NOTIFICATION --}}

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


        {{-- SEARCH & FILTER --}}


        {{-- SEARCH & FILTER --}}

        <form action="{{ route('quizzes.index', [], false) }}" method="GET" class="quiz-filter">

            {{-- SEARCH --}}

            <input type="text" name="search" class="form-control" value="{{ request('search') }}"
                placeholder="Cari judul Quiz...">


            {{-- LANGUAGE FILTER --}}

            <select name="language" class="form-select">

                <option value="">
                    Semua Bahasa
                </option>

                @foreach ($languages as $code => $name)
                    <option value="{{ $code }}" @selected(request('language') === $code)>

                        {{ $name }}

                    </option>
                @endforeach

                <option value="unclassified" @selected(request('language') === 'unclassified')>

                    Belum Dikategorikan

                </option>

            </select>


            {{-- QUIZ FILTER --}}

            <select name="filter" class="form-select">

                <option value="">
                    Semua Quiz
                </option>

                <option value="mine" @selected(request('filter') === 'mine')>

                    Quiz Saya

                </option>

                <option value="shared" @selected(request('filter') === 'shared')>

                    Quiz Tersedia

                </option>

                <option value="draft" @selected(request('filter') === 'draft')>

                    Draft

                </option>

            </select>


            {{-- SEARCH BUTTON --}}

            <button type="submit" class="btn btn-dark">

                <i class="bi bi-search me-1"></i>
                Cari

            </button>


            {{-- RESET BUTTON --}}

            <a href="{{ route('quizzes.index', [], false) }}" class="btn btn-outline-secondary">

                <i class="bi bi-arrow-clockwise"></i>
                Reset

            </a>

        </form>



        {{-- QUIZ GRID --}}

        <div class="quiz-grid">

            @forelse ($quizzes as $quiz)
                @php
                    $canManage = $isAdmin || (int) $quiz->created_by === (int) $user->id;
                @endphp

                <div class="quiz-card">

                    <div class="quiz-cover">

                        <i class="bi bi-ui-checks-grid"></i>

                    </div>

                    <div class="quiz-card-body">

                        <div class="d-flex gap-2 flex-wrap mb-2">

                            <span
                                class="badge
                                {{ $quiz->status === 'published' ? 'bg-success' : 'bg-secondary' }}">

                                {{ ucfirst($quiz->status) }}

                            </span>

                            @if ($quiz->is_shared)
                                <span class="badge bg-primary">

                                    <i class="bi bi-people"></i>
                                    Shared

                                </span>
                            @endif

                        </div>
                        <div class="quiz-language mb-2">

                            <i class="bi bi-translate"></i>

                            {{ $quiz->language_name }}

                        </div>

                        <h5>{{ $quiz->title }}</h5>

                        <p class="quiz-description">

                            {{ \Illuminate\Support\Str::limit($quiz->description ?: 'Tidak ada deskripsi.', 90) }}

                        </p>

                        <div class="quiz-meta">

                            <span>

                                <i class="bi bi-list-check"></i>

                                {{ $quiz->questions_count }} Soal

                            </span>

                            <span>

                                <i class="bi bi-person"></i>

                                {{ $quiz->creator->name ?? '-' }}

                            </span>

                        </div>

                        <div class="quiz-actions">

                            <a href="{{ route('quizzes.show', $quiz, false) }}" class="btn btn-primary btn-sm">

                                <i class="bi bi-eye"></i>
                                Lihat

                            </a>

                            @if ($canManage)
                                <a href="{{ route('quizzes.edit', $quiz, false) }}"
                                    class="btn btn-outline-secondary btn-sm">

                                    <i class="bi bi-pencil"></i>
                                    Edit

                                </a>

                                <form method="POST" action="{{ route('quizzes.destroy', $quiz, false) }}"
                                    onsubmit="return confirm('Arsipkan Quiz ini?')">

                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-outline-danger btn-sm">

                                        <i class="bi bi-trash"></i>

                                    </button>

                                </form>
                            @endif

                        </div>

                    </div>

                </div>

            @empty

                <div class="quiz-empty">

                    <i class="bi bi-clipboard-x"></i>

                    <h5>Belum ada Quiz</h5>

                    <p>Buat Quiz pertama untuk pembelajaran.</p>

                    <a href="{{ route('quizzes.create', [], false) }}" class="btn btn-primary">

                        Create Quiz

                    </a>

                </div>
            @endforelse

        </div>

        <div class="mt-4">

            {{ $quizzes->links('pagination::bootstrap-5') }}

        </div>

    </div>

@endsection

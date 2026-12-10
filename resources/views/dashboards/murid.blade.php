@extends('layouts.lms')

@section('title', 'Dashboard Murid')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/student-dashboard.css') }}">
@endpush

@section('content')

    <div class="student-dashboard">

        {{-- WELCOME BANNER --}}

        <div class="student-welcome">

            <div>

                <span class="student-welcome-label">
                    STUDENT DASHBOARD
                </span>

                <h2>
                    Selamat datang, {{ auth()->user()->name }}!
                </h2>

                <a href="{{ route('learning.books.index', [], false) }}" class="btn student-welcome-btn">

                    Mulai Belajar

                    <i class="bi bi-arrow-right ms-1"></i>

                </a>

            </div>

            <i class="bi bi-mortarboard student-welcome-icon"></i>

        </div>


        {{-- STATISTICS --}}

        <div class="row g-3 mb-4">

            @php
                $statistics = [
                    [
                        'label' => 'Buku Pembelajaran',
                        'value' => $totalBooks,
                        'icon' => 'bi-book-half',
                        'color' => 'blue',
                    ],
                    [
                        'label' => 'Quiz Tersedia',
                        'value' => $totalQuizzes,
                        'icon' => 'bi-ui-checks-grid',
                        'color' => 'purple',
                    ],
                    [
                        'label' => 'Penilaian Selesai',
                        'value' => $totalGrades,
                        'icon' => 'bi-check-circle',
                        'color' => 'orange',
                    ],
                    [
                        'label' => 'Rata-rata Nilai',
                        'value' => $averageScore !== null ? number_format($averageScore, 1, ',', '.') : '-',
                        'icon' => 'bi-bar-chart-line',
                        'color' => 'green',
                    ],
                ];
            @endphp

            @foreach ($statistics as $stat)
                <div class="col-6 col-xl-3">

                    <div class="student-stat-card">

                        <div class="student-stat-icon {{ $stat['color'] }}">

                            <i class="bi {{ $stat['icon'] }}"></i>

                        </div>

                        <div class="student-stat-label">

                            {{ $stat['label'] }}

                        </div>

                        <h3>{{ $stat['value'] }}</h3>

                    </div>

                </div>
            @endforeach

        </div>


        {{-- BUKU PEMBELAJARAN --}}

        <div class="student-section-header">

            <div>

                <h5>Buku Pembelajaran</h5>

                <p>Buku yang tersedia untuk kamu pelajari.</p>

            </div>

            <a href="{{ route('learning.books.index', [], false) }}" class="student-section-link">

                Lihat Semua
                <i class="bi bi-arrow-right"></i>

            </a>

        </div>


        <div class="row g-3 mb-4">

            @forelse ($recentBooks as $book)
                <div class="col-md-6 col-xl-4">

                    <div class="student-book-card">

                        <div class="student-book-cover">

                            <div class="student-book-mockup">

                                <i class="bi bi-book-half"></i>

                                <span>LEARNING BOOK</span>

                                <strong>{{ $book->title }}</strong>

                            </div>

                        </div>

                        <div class="student-book-content">

                            <h6>{{ $book->title }}</h6>

                            <p>
                                <i class="bi bi-file-earmark-text"></i>

                                {{ $book->total_pages ?? 0 }} halaman
                            </p>

                            <a href="{{ route('learning.books.show', $book, false) }}"
                                class="btn student-primary-btn w-100">

                                <i class="bi bi-book me-1"></i>

                                Baca Buku

                            </a>

                        </div>

                    </div>

                </div>

            @empty

                <div class="col-12">

                    <div class="student-empty">

                        <i class="bi bi-journal-bookmark"></i>

                        <h6>Belum ada buku pembelajaran</h6>

                        <p>
                            Buku akan muncul setelah diberikan
                            oleh administrator atau pengajar.
                        </p>

                    </div>

                </div>
            @endforelse

        </div>


        <div class="row g-4">

            {{-- QUIZ TERSEDIA --}}

            <div class="col-xl-6">

                <div class="student-panel">

                    <div class="student-section-header">

                        <div>

                            <h5>Quiz Tersedia</h5>

                            <p>Quiz yang dapat kamu ikuti.</p>

                        </div>

                        <a href="{{ route('murid.quizzes.index', [], false) }}" class="student-section-link">

                            Lihat Semua

                        </a>

                    </div>


                    @forelse ($availableQuizzes as $quiz)
                        <div class="student-list-item">

                            <div class="student-list-icon purple">

                                <i class="bi bi-ui-checks-grid"></i>

                            </div>

                            <div class="student-list-content">

                                <h6>{{ $quiz->title }}</h6>

                                @if ($quiz->status === 'running')
                                    <span class="text-success small">
                                        Siap dikerjakan
                                    </span>
                                @elseif ($quiz->joined_at)
                                    <span class="text-warning small">
                                        Menunggu host
                                    </span>
                                @else
                                    <span class="text-primary small">
                                        Belum bergabung
                                    </span>
                                @endif

                            </div>

                            <a href="{{ route('murid.quizzes.index', [], false) }}" class="btn btn-outline-primary btn-sm">

                                Buka

                            </a>

                        </div>

                    @empty

                        <div class="student-empty">

                            <i class="bi bi-clipboard-check"></i>

                            <h6>Belum ada Quiz tersedia</h6>

                            <p>Quiz dari pengajar akan muncul di sini.</p>

                        </div>
                    @endforelse

                </div>

            </div>


            {{-- NILAI TERBARU --}}

            <div class="col-xl-6">

                <div class="student-panel">

                    <div class="student-section-header">

                        <div>

                            <h5>Nilai Terbaru</h5>

                            <p>Hasil pembelajaran terakhir.</p>

                        </div>

                        <a href="{{ route('grades.index', [], false) }}" class="student-section-link">

                            Lihat Semua

                        </a>

                    </div>


                    @forelse ($recentGrades as $grade)
                        <div class="student-list-item">

                            <div class="student-list-icon green">

                                <i class="bi bi-bar-chart-line"></i>

                            </div>

                            <div class="student-list-content">

                                <h6>{{ $grade->title }}</h6>

                                <small class="text-muted">

                                    {{ ucfirst($grade->type) }}

                                    &bull;

                                    {{ $grade->created_at->timezone('Asia/Jakarta')->format('d M Y') }}

                                </small>

                            </div>

                            <div class="student-score">

                                {{ number_format($grade->score, 1, ',', '.') }}

                            </div>

                        </div>

                    @empty

                        <div class="student-empty">

                            <i class="bi bi-bar-chart"></i>

                            <h6>Belum ada nilai</h6>

                            <p>
                                Selesaikan Quiz atau tugas
                                untuk memperoleh nilai.
                            </p>

                        </div>
                    @endforelse

                </div>

            </div>

        </div>

    </div>

@endsection

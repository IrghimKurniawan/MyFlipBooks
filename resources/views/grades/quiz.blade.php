@extends('layouts.lms')

@section('title', 'Nilai Quiz')

@section('content')
    @php
        $isStudent = auth()->user()->role === 'murid';
        $formatScore = fn ($score) => $score === null ? '-' : number_format((float) $score, 2, ',', '.');
    @endphp

    <div class="container-fluid py-3 px-1 px-md-2" style="max-width: 1400px;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">Nilai Quiz</h3>
                <p class="text-muted small mb-0">Riwayat nilai quiz pilihan ganda dan essay yang terpisah dari rekapitulasi akademik.</p>
            </div>
            <a href="{{ route('grades.index', [], false) }}" class="btn btn-outline-secondary rounded-3">
                <i class="bi bi-bar-chart-line me-1"></i> Rekapitulasi Nilai
            </a>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-4">
                <div class="card border shadow-sm rounded-4 h-100 mb-0">
                    <div class="card-body p-2">
                        <i class="bi bi-clipboard-check fs-3 text-primary"></i>
                        <div class="small text-muted mt-2">Total Quiz Dinilai</div>
                        <h2 class="fw-bold mb-0">{{ $totalResults }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-6 col-sm-4">
                <div class="card border shadow-sm rounded-4 h-100 mb-0">
                    <div class="card-body p-2">
                        <i class="bi bi-bar-chart fs-3 text-primary"></i>
                        <div class="small text-muted mt-2">Rata-rata Nilai</div>
                        <h2 class="fw-bold mb-0">{{ $formatScore($averageScore) }}</h2>
                    </div>
                </div>
            </div>
            <div class="col-6 col-sm-4">
                <div class="card border shadow-sm rounded-4 h-100 mb-0">
                    <div class="card-body p-2">
                        <i class="bi bi-trophy fs-3 text-success"></i>
                        <div class="small text-muted mt-2">Nilai Tertinggi</div>
                        <h2 class="fw-bold mb-0">{{ $formatScore($highestScore) }}</h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border shadow-sm rounded-4 mb-4">
            <h5 class="fw-bold mb-3">Riwayat Nilai Quiz</h5>
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
            <form action="{{ route('quiz-grades.index', [], false) }}" method="GET" class="row g-2 mb-3">
                <div class="col-md-7">
                    <label for="quizGradeSearch" class="visually-hidden">Cari nilai quiz</label>
                    <input id="quizGradeSearch" type="search" name="search" maxlength="255"
                        class="form-control bg-light rounded-3" value="{{ request('search') }}"
                        placeholder="{{ $isStudent ? 'Cari judul quiz...' : 'Cari judul quiz atau nama murid...' }}">
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-dark rounded-3"><i class="bi bi-search me-1"></i> Cari</button>
                    <a href="{{ route('quiz-grades.index', [], false) }}" class="btn btn-outline-secondary rounded-3">Reset</a>
                </div>
            </form>
            <div class="alert alert-light border small mb-3">
                <i class="bi bi-info-circle me-1"></i> Hasil essay akan muncul setelah koreksi selesai dan nilai diterbitkan.
                Nilai quiz tidak masuk ke rapor akademik.
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            @unless ($isStudent)
                                <th scope="col">Murid</th>
                            @endunless
                            <th scope="col">Judul Quiz</th>
                            <th scope="col">Pengajar / Host</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Nilai</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($grades as $grade)
                            <tr>
                                @unless ($isStudent)
                                    <td class="fw-semibold">{{ $grade->student?->name ?? '-' }}</td>
                                @endunless
                                <td class="fw-semibold text-dark">
                                    {{ $grade->title }}
                                    @if ($grade->quiz_attempt_id === null)
                                        <small class="d-block text-muted">Nilai manual lama</small>
                                    @endif
                                </td>
                                <td>{{ $grade->teacher?->name ?? '-' }}</td>
                                <td class="text-nowrap">{{ $grade->created_at?->copy()->timezone('Asia/Jakarta')->format('d M Y') ?? '-' }}</td>
                                <td class="text-nowrap fw-bold">{{ $formatScore($grade->score) }}</td>
                                <td>
                                    @if ($grade->score === null)
                                        <span class="badge bg-secondary">Belum Dinilai</span>
                                    @else
                                        <span class="badge bg-success">Sudah Dinilai</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isStudent ? 5 : 6 }}" class="text-center text-muted py-5">
                                    <i class="bi bi-clipboard-data fs-2 d-block mb-2"></i>
                                    Belum ada hasil quiz yang sesuai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($grades->hasPages())
                <div class="mt-3">{{ $grades->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </div>
@endsection

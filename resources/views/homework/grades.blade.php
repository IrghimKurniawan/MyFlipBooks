@extends('layouts.lms')

@section('title', 'Nilai Tugas')

@section('content')
    <div class="container-fluid py-3 py-md-4" style="max-width: 1500px;">
        <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
            <div>
                <h3 class="fw-bold mb-1">Nilai Tugas</h3>
                <p class="text-muted mb-0 small">
                    @if ($canGrade)
                        Lihat dan kelola nilai tugas yang sudah Anda periksa.
                    @elseif ($isStudent)
                        Lihat nilai dan catatan dari tugas yang sudah diperiksa pengajar.
                    @else
                        Pantau hasil penilaian tugas peserta.
                    @endif
                </p>
            </div>

            @if ($canGrade || $isStudent)
                <a href="{{ route($canGrade ? 'homework.teacher.index' : 'homework.student.index', [], false) }}"
                    class="btn btn-outline-primary rounded-3">
                    <i class="bi bi-arrow-left me-1"></i>
                    {{ $canGrade ? 'Pemeriksaan Tugas' : 'Tugas Saya' }}
                </a>
            @endif
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <i class="bi bi-exclamation-triangle me-1"></i>{{ $errors->first() }}
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border shadow-sm rounded-4 h-100 mb-0 p-0">
                    <div class="card-body d-flex gap-3 align-items-center p-3 p-lg-4">
                        <div class="rounded-3 bg-primary-subtle text-primary p-3">
                            <i class="bi bi-clipboard-check fs-4"></i>
                        </div>
                        <div>
                            <div class="small text-muted">Sudah Diperiksa</div>
                            <h3 class="fw-bold mb-0">{{ $reviewedCount }}</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border shadow-sm rounded-4 h-100 mb-0 p-0">
                    <div class="card-body d-flex gap-3 align-items-center p-3 p-lg-4">
                        <div class="rounded-3 bg-success-subtle text-success p-3">
                            <i class="bi bi-check2-circle fs-4"></i>
                        </div>
                        <div>
                            <div class="small text-muted">Sudah Dinilai</div>
                            <h3 class="fw-bold mb-0">{{ $gradedCount }}</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border shadow-sm rounded-4 h-100 mb-0 p-0">
                    <div class="card-body d-flex gap-3 align-items-center p-3 p-lg-4">
                        <div class="rounded-3 bg-primary-subtle text-primary p-3">
                            <i class="bi bi-bar-chart-line fs-4"></i>
                        </div>
                        <div>
                            <div class="small text-muted">Rata-rata Nilai</div>
                            <h3 class="fw-bold mb-0">
                                {{ $averageScore !== null ? number_format((float) $averageScore, 2, ',', '.') : '—' }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border shadow-sm rounded-4 p-0 overflow-hidden">
            <div class="card-header bg-white border-bottom p-3 p-lg-4">
                <form class="row g-2 align-items-end" method="GET"
                    action="{{ route('homework.grades.index', [], false) }}">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="searchHomeworkGrade">Cari tugas</label>
                        <input type="search" id="searchHomeworkGrade" name="search" value="{{ $search }}"
                            class="form-control" placeholder="Judul atau nama pengguna..." maxlength="255">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold" for="statusHomeworkGrade">Status nilai</label>
                        <select id="statusHomeworkGrade" name="status" class="form-select">
                            <option value="">Semua status</option>
                            <option value="graded" @selected($status === 'graded')>Sudah dinilai</option>
                            <option value="ungraded" @selected($status === 'ungraded')>Belum dinilai</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill">
                            <i class="bi bi-search me-1"></i>Cari
                        </button>
                        <a href="{{ route('homework.grades.index', [], false) }}"
                            class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="min-width: {{ $canGrade ? '940' : '750' }}px;">
                    <thead class="table-light small">
                        <tr>
                            <th scope="col" class="ps-4">Judul Tugas</th>
                            @unless ($isStudent)
                                <th scope="col">Peserta</th>
                            @endunless
                            @unless ($canGrade)
                                <th scope="col">Pengajar</th>
                            @endunless
                            <th scope="col">Diperiksa</th>
                            <th scope="col" class="text-center">Nilai</th>
                            <th scope="col">Catatan</th>
                            @if ($canGrade)
                                <th scope="col" class="pe-4">Isi / Ubah Nilai</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($submissions as $submission)
                            <tr>
                                <td class="ps-4" style="min-width: 160px; max-width: 275px;">
                                    <div class="fw-semibold text-break">{{ $submission->title }}</div>
                                </td>
                                @unless ($isStudent)
                                    <td style="min-width: 130px;" class="text-break">{{ $submission->student?->name ?? '—' }}
                                    </td>
                                @endunless
                                @unless ($canGrade)
                                    <td style="min-width: 130px;" class="text-break">{{ $submission->teacher?->name ?? '—' }}
                                    </td>
                                @endunless
                                <td class="text-nowrap small">
                                    {{ $submission->reviewed_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y') ?? '—' }}
                                </td>
                                <td class="text-center text-nowrap">
                                    @if ($submission->score !== null)
                                        <span class="badge bg-primary-subtle text-primary-emphasis fs-6">
                                            {{ number_format((float) $submission->score, 2, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Belum dinilai</span>
                                    @endif
                                </td>
                                <td style="min-width: 150px; max-width: 275px;">
                                    @if ($submission->feedback !== null && $submission->feedback !== '')
                                        <details class="small">
                                            <summary class="text-primary" style="cursor: pointer;">Lihat catatan</summary>
                                            <div class="mt-2 text-break" style="white-space: pre-wrap;">
                                                {{ $submission->feedback }}</div>
                                        </details>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                @if ($canGrade)
                                    <td class="pe-4" style="min-width: 205px;">
                                        <form method="POST"
                                            action="{{ route('homework.grades.update', $submission, false) }}"
                                            class="d-flex gap-2 align-items-center">
                                            @csrf
                                            @method('PATCH')
                                            <label class="visually-hidden" for="score-{{ $submission->id }}">Nilai
                                                {{ $submission->title }}</label>
                                            <input id="score-{{ $submission->id }}" type="number" name="score"
                                                min="0" max="100" step="0.01"
                                                class="form-control form-control-sm" style="width: 90px;"
                                                value="{{ $submission->score }}" placeholder="0–100" required>
                                            <button class="btn btn-sm btn-primary" type="submit">Simpan</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isStudent ? 5 : 6 }}" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox d-block fs-3 mb-2"></i>
                                    Belum ada hasil pemeriksaan tugas yang sesuai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($submissions->hasPages())
                <div class="p-3 border-top">
                    {{ $submissions->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection

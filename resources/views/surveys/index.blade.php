@extends('layouts.lms')

@section('title', 'Rekap Survei Kelas (WRM & AA)')

@section('content')
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div>
                <h4 class="mb-1">Rekap Survei Kelas per Pertemuan</h4>
                <p class="text-muted mb-0">
                    Penilaian bintang (1-5) &amp; catatan kelas hari ini untuk WRM &amp; AA.
                </p>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Total Respon Masuk</div>
                        <h3 class="mb-0 mt-1">{{ $summary['total_responses'] }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Rata-rata Bintang Kelas</div>
                        <h3 class="mb-0 mt-1">
                            {{ number_format($summary['avg_overall'], 2, ',', '.') }}
                            <i class="bi bi-star-fill text-warning fs-5"></i>
                        </h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('surveys.index') }}" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Filter Cabang</label>
                        <select name="branch" class="form-select form-select-sm">
                            <option value="">Semua Cabang</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch }}" @selected(request('branch') === $branch)>{{ $branch }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Filter Pengajar</label>
                        <select name="teacher_id" class="form-select form-select-sm">
                            <option value="">Semua Pengajar</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected((int) request('teacher_id') === (int) $teacher->id)>
                                    {{ $teacher->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Pertemuan Ke-</label>
                        <input type="number" name="meeting_number" min="1" value="{{ request('meeting_number') }}"
                            class="form-control form-control-sm" placeholder="Semua">
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
                        <a href="{{ route('surveys.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Pertemuan &amp; Sesi</th>
                            <th>Pengajar</th>
                            <th>Cabang</th>
                            <th>Bintang</th>
                            <th>Catatan Kelas Hari Ini</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($surveys as $survey)
                            @php
                                $starCount = max(1, min(5, (int) round($survey->average_score)));
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">Pertemuan {{ $survey->meeting_number }}</div>
                                    <small class="text-muted">
                                        {{ $survey->meeting_title ?: '-' }}
                                        @if ($survey->meeting_date)
                                            &bull; {{ $survey->meeting_date->timezone('Asia/Jakarta')->format('d M Y') }}
                                        @endif
                                    </small>
                                </td>
                                <td>{{ $survey->teacher->name ?? ('Pengajar #' . $survey->teacher_id) }}</td>
                                <td>{{ $survey->branch_name ?: '-' }}</td>
                                <td>
                                    @for ($s = 1; $s <= 5; $s++)
                                        <i class="bi {{ $s <= $starCount ? 'bi-star-fill text-warning' : 'bi-star text-muted' }}"></i>
                                    @endfor
                                    <span class="small fw-semibold ms-1">({{ $starCount }}/5)</span>
                                </td>
                                <td style="max-width: 340px;">{{ $survey->notes ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    Belum ada data survei kelas yang masuk.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($surveys->hasPages())
                <div class="card-footer bg-white">
                    {{ $surveys->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
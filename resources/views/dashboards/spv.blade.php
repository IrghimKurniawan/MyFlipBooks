@extends('layouts.lms')

@section('title', 'Dashboard SPV')

@section('content')

    <div class="container-fluid py-3">

        {{-- HEADER --}}
        <div class="mb-4">

            <h3 class="fw-bold mb-1">
                Selamat datang, {{ auth()->user()->name }}
            </h3>

            <p class="text-muted">
                Pantau data pengajar dan peserta berdasarkan cabang.
            </p>

        </div>

        {{-- FILTER --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4">

            <div class="card-body p-4">

                <form action="{{ route('spv.dashboard', [], false) }}" method="GET">

                    <div class="row align-items-end g-3">

                        <div class="col-md-5">

                            <label class="form-label fw-semibold" for="branch">
                                Pilih Cabang
                            </label>

                            <select name="branch" id="branch" class="form-select" required>

                                <option value="">Pilih Cabang</option>

                                @foreach ($branches as $branch)
                                    <option value="{{ $branch }}" @selected($selectedBranch === $branch)>

                                        {{ $branch }}

                                    </option>
                                @endforeach

                            </select>

                            @error('branch')
                                <small class="text-danger">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                        <div class="col-md-auto">

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-funnel me-1"></i>
                                Tampilkan
                            </button>

                            <a href="{{ route('spv.dashboard', [], false) }}" class="btn btn-outline-secondary">
                                Reset
                            </a>

                        </div>

                    </div>

                </form>

            </div>

        </div>

        @if ($selectedBranch)

            {{-- SUMMARY --}}
            <div class="row g-3 mb-4">

                <div class="col-md-4">

                    <div class="card border-0 shadow-sm rounded-4 h-100">

                        <div class="card-body p-4">

                            <i class="bi bi-building fs-3 text-primary"></i>

                            <div class="text-muted mt-3">
                                Cabang
                            </div>

                            <h3 class="fw-bold mb-0">
                                {{ $selectedBranch }}
                            </h3>

                        </div>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="card border-0 shadow-sm rounded-4 h-100">

                        <div class="card-body p-4">

                            <i class="bi bi-mortarboard fs-3 text-primary"></i>

                            <div class="text-muted mt-3">
                                Total Data Pendaftaran Peserta
                            </div>

                            <h3 class="fw-bold mb-0">
                                {{ $totalStudents }}
                            </h3>

                        </div>

                    </div>

                </div>

                <div class="col-md-4">

                    <div class="card border-0 shadow-sm rounded-4 h-100">

                        <div class="card-body p-4">

                            <i class="bi bi-person-video3 fs-3 text-primary"></i>

                            <div class="text-muted mt-3">
                                Total Pengajar
                            </div>

                            <h3 class="fw-bold mb-0">
                                {{ $totalTeachers }}
                            </h3>

                        </div>

                    </div>

                </div>

            </div>

            {{-- DAFTAR PESERTA --}}
            <div class="card border-0 shadow-sm rounded-4 mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">
                        <i class="bi bi-people me-2"></i>
                        Daftar Peserta
                    </h5>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-light">
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Peserta</th>
                                    <th>Bahasa</th>
                                    <th>Program</th>
                                    <th>Level</th>
                                    <th>Pengajar</th>
                                    <th>Jadwal</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse ($students as $student)
                                    <tr>

                                        <td>
                                            {{ $students->firstItem() + $loop->index }}
                                        </td>

                                        <td class="fw-semibold">
                                            {{ $student->full_name }}
                                        </td>

                                        <td>{{ $student->language_1 ?? '-' }}</td>

                                        <td>{{ $student->program_1 ?? '-' }}</td>

                                        <td>{{ $student->level ?? '-' }}</td>

                                        <td>
                                            {{ $student->teacher?->name ?? 'Belum ditentukan' }}
                                        </td>

                                        <td>{{ $student->schedule ?? '-' }}</td>

                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-5">

                                            Belum ada peserta pada cabang ini.

                                        </td>
                                    </tr>
                                @endforelse

                            </tbody>

                        </table>

                    </div>

                    @if ($students->hasPages())
                        {{ $students->links('pagination::bootstrap-5') }}
                    @endif

                </div>

            </div>

            {{-- DAFTAR PENGAJAR --}}
            <div class="card border-0 shadow-sm rounded-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-4">
                        <i class="bi bi-person-video3 me-2"></i>
                        Daftar Pengajar
                    </h5>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead class="table-light">

                                <tr>
                                    <th>No.</th>
                                    <th>Nama Pengajar</th>
                                    <th>Bahasa</th>
                                    <th>Cabang Peserta</th>
                                </tr>

                            </thead>

                            <tbody>

                                @forelse ($teachers as $teacher)
                                    <tr>

                                        <td>{{ $loop->iteration }}</td>

                                        <td class="fw-semibold">
                                            {{ $teacher->name }}
                                        </td>

                                        <td>{{ $teacher->language ?? '-' }}</td>

                                        <td>{{ $selectedBranch }}</td>

                                    </tr>

                                @empty

                                    <tr>

                                        <td colspan="4" class="text-center text-muted py-5">

                                            Belum ada pengajar yang terhubung.

                                        </td>

                                    </tr>
                                @endforelse

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>
        @else
            <div class="card border-0 shadow-sm rounded-4">

                <div class="card-body text-center py-5 text-muted">

                    <i class="bi bi-building fs-1"></i>

                    <h6 class="mt-3">
                        Silakan pilih cabang terlebih dahulu.
                    </h6>

                </div>

            </div>

        @endif

    </div>

@endsection

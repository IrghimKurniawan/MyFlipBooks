@extends('layouts.lms')

@section('title', 'Pemeriksaan Tugas')

@section('content')

    <div class="container-fluid py-4">

        {{-- HEADER --}}
        <div class="mb-4">

            <h3 class="fw-bold text-dark mb-1">
                Pemeriksaan Tugas
            </h3>

            <p class="text-muted">
                Kelola dan periksa tugas yang dikumpulkan murid.
            </p>

        </div>

        @if (session('success'))
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- STATISTICS --}}
        @php
            $statistics = [
                [
                    'label' => 'Total Tugas',
                    'value' => $totalSubmissions,
                    'icon' => 'bi-files',
                    'color' => 'primary',
                ],
                [
                    'label' => 'Menunggu Pemeriksaan',
                    'value' => $pendingSubmissions,
                    'icon' => 'bi-clock-history',
                    'color' => 'warning',
                ],
                [
                    'label' => 'Sudah Diperiksa',
                    'value' => $reviewedSubmissions,
                    'icon' => 'bi-check-circle',
                    'color' => 'success',
                ],
            ];
        @endphp

        <div class="row g-3 mb-4">

            @foreach ($statistics as $stat)
                <div class="col-md-4">

                    <div class="card border-0 shadow-sm rounded-4 h-100">

                        <div class="card-body p-4">

                            <div
                                class="d-flex align-items-center
                                justify-content-between mb-3">

                                <div
                                    class="bg-{{ $stat['color'] }} bg-opacity-10
                                    rounded-3 p-3">

                                    <i
                                        class="bi {{ $stat['icon'] }}
                                        text-{{ $stat['color'] }} fs-4"></i>

                                </div>

                            </div>

                            <div class="small text-muted fw-semibold mb-1">
                                {{ $stat['label'] }}
                            </div>

                            <h3 class="fw-bold mb-0">
                                {{ $stat['value'] }}
                            </h3>

                        </div>

                    </div>

                </div>
            @endforeach

        </div>


        {{-- DAFTAR TUGAS --}}
        <div class="card border-0 shadow-sm rounded-4">

            <div class="card-header bg-white p-4">

                <h5 class="fw-bold mb-1">

                    <i class="bi bi-clipboard-data me-2"></i>
                    Daftar Pengumpulan Tugas

                </h5>

                <p class="small text-muted mb-0">
                    Pilih tugas untuk melakukan pemeriksaan.
                </p>

            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th class="ps-4">No.</th>
                            <th>Nama Murid</th>
                            <th>Judul Tugas</th>
                            <th>File</th>
                            <th>Tanggal Pengumpulan</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($submissions as $submission)
                            <tr>

                                <td class="ps-4">

                                    {{ $submissions->firstItem() + $loop->index }}

                                </td>

                                {{-- MURID --}}
                                <td>

                                    <div class="d-flex align-items-center gap-2">

                                        <i class="bi bi-person-circle fs-4 text-secondary"></i>

                                        <div>

                                            <div class="fw-semibold">

                                                {{ $submission->student?->name ?? 'Murid tidak tersedia' }}

                                            </div>

                                            <small class="text-muted">

                                                {{ $submission->student?->email ?? '-' }}

                                            </small>

                                        </div>

                                    </div>

                                </td>

                                {{-- JUDUL --}}
                                <td class="fw-semibold">

                                    {{ $submission->title }}

                                </td>

                                {{-- FILE --}}
                                <td>

                                    <a href="{{ route('homework.download', $submission, false) }}"
                                        class="btn btn-outline-secondary btn-sm text-nowrap">

                                        <i class="bi bi-download me-1"></i>
                                        Download

                                    </a>

                                </td>

                                {{-- TANGGAL --}}
                                <td class="text-nowrap">

                                    <div>

                                        {{ $submission->created_at->timezone('Asia/Jakarta')->format('d M Y') }}

                                    </div>

                                    <small class="text-muted">

                                        {{ $submission->created_at->timezone('Asia/Jakarta')->format('H:i') }}
                                        WIB

                                    </small>

                                </td>

                                {{-- STATUS --}}
                                <td>

                                    @if ($submission->isReviewed())
                                        <span class="badge bg-success">

                                            <i class="bi bi-check-circle me-1"></i>
                                            Diperiksa

                                        </span>
                                    @else
                                        <span class="badge bg-warning text-dark">

                                            <i class="bi bi-clock me-1"></i>
                                            Menunggu

                                        </span>
                                    @endif

                                </td>

                                {{-- AKSI --}}
                                <td class="text-end pe-4">

                                    <a href="{{ route('homework.teacher.show', $submission, false) }}"
                                        class="btn btn-sm text-nowrap
                                        {{ $submission->isReviewed() ? 'btn-outline-primary' : 'btn-primary' }}">

                                        @if ($submission->isReviewed())
                                            <i class="bi bi-eye me-1"></i>
                                            Lihat Hasil
                                        @else
                                            <i class="bi bi-pencil-square me-1"></i>
                                            Periksa
                                        @endif

                                    </a>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="7" class="text-center text-muted py-5">

                                    <i class="bi bi-inbox display-4"></i>

                                    <h6 class="fw-semibold mt-3">
                                        Belum ada pengumpulan tugas
                                    </h6>

                                    <p class="small mb-0">
                                        Tugas dari murid akan muncul di sini.
                                    </p>

                                </td>

                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            @if ($submissions->hasPages())
                <div class="card-footer bg-white p-3">

                    {{ $submissions->links() }}

                </div>
            @endif

        </div>

    </div>

@endsection

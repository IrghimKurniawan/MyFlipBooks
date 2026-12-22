@extends('layouts.lms')

@section('title', 'Detail Pemeriksaan Tugas')

@section('content')

    <div class="container-fluid py-4">

        {{-- BACK --}}
        <div class="mb-4">

            <a href="{{ route('homework.teacher.index', [], false) }}" class="text-decoration-none text-muted">

                <i class="bi bi-arrow-left me-1"></i>
                Kembali ke Daftar Tugas

            </a>

            <h3 class="fw-bold mt-3 mb-1">
                Detail Pemeriksaan Tugas
            </h3>

            <p class="text-muted">
                Periksa file dan berikan catatan kepada murid.
            </p>

        </div>

        @if ($errors->any())

            <div class="alert alert-danger">

                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach

            </div>

        @endif

        <div class="row g-4">

            {{-- INFORMASI TUGAS --}}
            <div class="col-lg-6">

                <div class="card border-0 shadow-sm rounded-4 h-100">

                    <div class="card-body p-4">

                        <div
                            class="d-flex align-items-center
                            justify-content-between gap-2 mb-4">

                            <h5 class="fw-bold mb-0">

                                <i class="bi bi-file-earmark-text me-2"></i>
                                Informasi Tugas

                            </h5>

                            @if ($submission->isReviewed())
                                <span class="badge bg-success">
                                    Diperiksa
                                </span>
                            @else
                                <span class="badge bg-warning text-dark">
                                    Menunggu
                                </span>
                            @endif

                        </div>

                        {{-- MURID --}}
                        <div class="d-flex align-items-center gap-3 mb-4">

                            <div class="bg-primary bg-opacity-10 rounded-3 p-3">

                                <i class="bi bi-person-fill fs-3 text-primary"></i>

                            </div>

                            <div>

                                <h6 class="fw-bold mb-1">

                                    {{ $submission->student?->name ?? 'Murid tidak tersedia' }}

                                </h6>

                                <small class="text-muted">

                                    {{ $submission->student?->email ?? '-' }}

                                </small>

                            </div>

                        </div>

                        <hr>

                        <div class="mb-3">

                            <small class="text-muted">
                                Judul Tugas
                            </small>

                            <h6 class="fw-semibold mt-1">
                                {{ $submission->title }}
                            </h6>

                        </div>

                        <div class="mb-3">

                            <small class="text-muted">
                                Tanggal Pengumpulan
                            </small>

                            <div class="fw-semibold mt-1">

                                {{ $submission->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                WIB

                            </div>

                        </div>

                        <div class="mb-4">

                            <small class="text-muted">
                                Deskripsi / Catatan Murid
                            </small>

                            <p class="mt-2 mb-0" style="white-space: pre-wrap; overflow-wrap: anywhere;">
                                {{ $submission->description ?? 'Tidak ada catatan.' }}</p>

                        </div>

                        {{-- FILE TUGAS --}}
                        <div class="border rounded-3 p-3 bg-light">

                            <div class="d-flex align-items-center gap-3">

                                <i
                                    class="bi bi-file-earmark-text
                                    text-primary display-6"></i>

                                <div class="flex-grow-1 overflow-hidden">

                                    <div class="fw-semibold text-break">
                                        {{ $submission->original_filename }}
                                    </div>

                                    <small class="text-muted">
                                        File pengumpulan tugas
                                    </small>

                                </div>

                            </div>

                            <a href="{{ route('homework.download', $submission, false) }}"
                                class="btn btn-outline-primary w-100 mt-3">

                                <i class="bi bi-download me-2"></i>
                                Download File Tugas

                            </a>

                        </div>

                    </div>

                </div>

            </div>


            {{-- FORM PEMERIKSAAN --}}
            <div class="col-lg-6">

                <div class="card border-0 shadow-sm rounded-4 h-100">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-1">

                            <i class="bi bi-pencil-square me-2"></i>
                            Hasil Pemeriksaan

                        </h5>

                        <p class="text-muted small mb-4">
                            Berikan nilai dan catatan mengenai hasil tugas murid.
                        </p>

                        @if ($submission->isReviewed())

                            {{-- SUDAH DIPERIKSA --}}
                            <div class="alert alert-success">

                                <i class="bi bi-check-circle-fill me-2"></i>

                                Tugas ini sudah diperiksa.

                            </div>

                            <div class="border rounded-3 bg-light p-3 mb-3">
                                <div class="small text-muted">Nilai Tugas</div>
                                @if ($submission->score !== null)
                                    <div class="fw-bold fs-4 text-primary">
                                        {{ number_format((float) $submission->score, 2, ',', '.') }}</div>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis">Belum dinilai</span>
                                @endif
                                <a href="{{ route('homework.grades.index', ['search' => $submission->title], false) }}"
                                    class="btn btn-outline-primary btn-sm mt-2">
                                    <i class="bi bi-pencil-square me-1"></i>
                                    {{ $submission->score === null ? 'Isi Nilai' : 'Ubah Nilai' }}
                                </a>
                            </div>

                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Catatan Pengajar
                                </label>

                                <div class="border rounded-3 bg-light p-3"
                                    style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $submission->feedback }}
                                </div>

                            </div>

                            @if ($submission->reviewed_at)
                                <div class="small text-muted">

                                    <i class="bi bi-calendar-check me-1"></i>

                                    Diperiksa pada

                                    {{ $submission->reviewed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                    WIB

                                </div>
                            @endif

                            <a href="{{ route('homework.teacher.index', [], false) }}"
                                class="btn btn-outline-primary w-100 mt-4">

                                Kembali ke Daftar Tugas

                            </a>
                        @else
                            {{-- BELUM DIPERIKSA --}}
                            <form method="POST" action="{{ route('homework.teacher.review', $submission, false) }}">

                                @csrf
                                @method('PATCH')

                                <div class="mb-4">
                                    <label for="homeworkScore" class="form-label fw-semibold">Nilai Tugas <span
                                            class="text-danger">*</span></label>
                                    <input id="homeworkScore" type="number" name="score" min="0" max="100"
                                        step="0.01" value="{{ old('score') }}"
                                        class="form-control @error('score') is-invalid @enderror" required>
                                    <div class="form-text">Masukkan nilai dari 0 sampai 100.</div>
                                    @error('score')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-4">

                                    <label class="form-label fw-semibold">

                                        Catatan Pemeriksaan

                                        <span class="text-danger">*</span>

                                    </label>

                                    <textarea name="feedback" rows="9" maxlength="5000" class="form-control @error('feedback') is-invalid @enderror"
                                        placeholder="Tuliskan hasil koreksi, kesalahan, atau saran untuk murid..." required>{{ old('feedback') }}</textarea>

                                    @error('feedback')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror

                                </div>

                                <div class="alert alert-light border small">

                                    <i class="bi bi-info-circle me-1"></i>

                                    Setelah pemeriksaan disimpan,
                                    murid dapat langsung melihat hasil
                                    koreksi pada halaman Tugas Saya dan nilainya pada halaman Nilai Tugas.

                                    Catatan tidak dapat diubah kembali.

                                </div>

                                <div class="d-flex gap-2">

                                    <a href="{{ route('homework.teacher.index', [], false) }}"
                                        class="btn btn-light flex-fill">

                                        Batal

                                    </a>

                                    <button type="submit" class="btn btn-primary flex-fill"
                                        onclick="return confirm('Simpan hasil pemeriksaan tugas ini?')">

                                        <i class="bi bi-check-circle me-1"></i>

                                        Simpan Pemeriksaan

                                    </button>

                                </div>

                            </form>

                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>

@endsection

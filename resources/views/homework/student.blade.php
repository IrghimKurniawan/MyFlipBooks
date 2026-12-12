@extends('layouts.lms')

@section('title', 'Tugas Saya')

@section('content')

    <div class="container-fluid py-4">

        {{-- HEADER --}}
        <div class="mb-4">
            <h3 class="fw-bold text-dark mb-1">
                Tugas Saya
            </h3>

            <p class="text-muted">
                Kumpulkan tugas kepada pengajar pembimbing.
            </p>
        </div>

        {{-- NOTIFICATION --}}
        @if (session('success'))
            <div class="alert alert-success">
                <i class="bi bi-check-circle me-2"></i>
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-4">

            {{-- FORM UPLOAD TUGAS --}}
            <div class="col-xl-4">

                <div class="card border-0 shadow-sm rounded-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-1">
                            <i class="bi bi-cloud-arrow-up me-2"></i>
                            Upload Tugas
                        </h5>

                        <p class="text-muted small mb-4">
                            Kirim hasil tugas pembelajaran kamu.
                        </p>

                        @if ($teachers->isEmpty())
                            <div class="alert alert-warning small">
                                Kamu belum memiliki pengajar
                                pembimbing yang aktif.
                                Hubungi administrator.
                            </div>
                        @endif

                        <form method="POST" action="{{ route('homework.student.store', [], false) }}"
                            enctype="multipart/form-data">

                            @csrf

                            {{-- JUDUL TUGAS --}}
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Judul Tugas
                                </label>

                                <input type="text" name="title"
                                    class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}"
                                    maxlength="255" placeholder="Contoh: Latihan Mandarin Bab 1" required>

                            </div>

                            {{-- PENGAJAR --}}
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Pengajar Pembimbing
                                </label>

                                <select name="teacher_id" class="form-select @error('teacher_id') is-invalid @enderror"
                                    required>

                                    <option value="">
                                        Pilih Pengajar
                                    </option>

                                    @foreach ($teachers as $teacher)
                                        <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>

                                            {{ $teacher->name }}

                                            @if ($teacher->language)
                                                —
                                                {{ config('quiz.languages', [])[$teacher->language] ?? $teacher->language }}
                                            @endif

                                        </option>
                                    @endforeach

                                </select>

                            </div>

                            {{-- DESKRIPSI --}}
                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Deskripsi / Catatan
                                </label>

                                <textarea name="description" class="form-control" rows="4" maxlength="2000"
                                    placeholder="Tambahkan catatan jika diperlukan...">{{ old('description') }}</textarea>

                            </div>

                            {{-- FILE UPLOAD --}}
                            <div class="mb-4">

                                <label class="form-label fw-semibold">
                                    File Tugas
                                </label>

                                <div class="border rounded-3 p-4
                                    text-center bg-light">

                                    <i
                                        class="bi bi-cloud-arrow-up
                                        display-5 text-primary"></i>

                                    <h6 class="fw-semibold mt-3">
                                        Pilih File Tugas
                                    </h6>

                                    <p class="text-muted small">
                                        PDF, DOCX, JPG, JPEG, PNG.
                                        Maksimal 20 MB.
                                    </p>

                                    <input type="file" name="file" class="form-control"
                                        accept=".pdf,.docx,.jpg,.jpeg,.png" required>

                                </div>

                            </div>

                            <button type="submit" class="btn btn-primary w-100" @disabled($teachers->isEmpty())>

                                <i class="bi bi-send me-2"></i>
                                Kumpulkan Tugas

                            </button>

                        </form>

                    </div>

                </div>

            </div>


            {{-- RIWAYAT PENGUMPULAN --}}
            <div class="col-xl-8">

                <div class="card border-0 shadow-sm rounded-4">

                    <div class="card-header bg-white p-4">

                        <h5 class="fw-bold mb-1">
                            <i class="bi bi-clock-history me-2"></i>
                            Riwayat Pengumpulan
                        </h5>

                        <p class="text-muted small mb-0">
                            Pantau status dan hasil pemeriksaan tugas.
                        </p>

                    </div>

                    <div class="card-body p-4">

                        @forelse ($submissions as $submission)

                            <div class="border rounded-3 p-3 mb-3">

                                <div class="d-flex align-items-start gap-3">

                                    <div class="bg-light rounded-3 p-3">

                                        <i
                                            class="bi bi-file-earmark-text
                                            fs-3 text-primary"></i>

                                    </div>

                                    <div class="flex-grow-1">

                                        <div
                                            class="d-flex
                                            justify-content-between
                                            align-items-start flex-wrap gap-2">

                                            <h6 class="fw-bold mb-1">
                                                {{ $submission->title }}
                                            </h6>

                                            @if ($submission->isReviewed())
                                                <span class="badge bg-success">
                                                    <i class="bi bi-check-circle me-1"></i>
                                                    Sudah Diperiksa
                                                </span>
                                            @else
                                                <span class="badge bg-warning text-dark">
                                                    <i class="bi bi-clock me-1"></i>
                                                    Menunggu
                                                </span>
                                            @endif

                                        </div>

                                        <div class="small text-muted mb-2">

                                            <i class="bi bi-person me-1"></i>

                                            {{ $submission->teacher?->name ?? 'Pengajar tidak tersedia' }}

                                        </div>

                                        <div class="small text-muted">

                                            <i class="bi bi-calendar3 me-1"></i>

                                            {{ $submission->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                            WIB

                                        </div>

                                    </div>

                                </div>

                                @if ($submission->description)
                                    <p class="small text-muted mt-3 mb-2"
                                        style="white-space: pre-wrap; overflow-wrap: anywhere;">
                                        {{ $submission->description }}</p>
                                @endif

                                {{-- FILE --}}
                                <div class="bg-light rounded-3 p-3 mt-3">

                                    <div
                                        class="d-flex align-items-center
                                        justify-content-between gap-2">

                                        <div class="d-flex align-items-center gap-2 overflow-hidden">

                                            <i class="bi bi-paperclip fs-5"></i>

                                            <span class="small fw-semibold text-truncate">
                                                {{ $submission->original_filename }}
                                            </span>

                                        </div>

                                        <a href="{{ route('homework.download', $submission, false) }}"
                                            class="btn btn-outline-primary btn-sm">

                                            <i class="bi bi-download"></i>

                                        </a>

                                    </div>

                                </div>

                                {{-- HASIL PEMERIKSAAN --}}
                                @if ($submission->isReviewed())
                                    <div class="alert alert-success mt-3 mb-0">

                                        <h6 class="fw-bold">

                                            <i class="bi bi-chat-left-text me-2"></i>
                                            Catatan Pengajar

                                        </h6>

                                        <p class="small mb-2" style="white-space: pre-wrap; overflow-wrap: anywhere;">
                                            {{ $submission->feedback }}</p>

                                        @if ($submission->reviewed_at)
                                            <small class="text-muted">

                                                Diperiksa pada:

                                                {{ $submission->reviewed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                                WIB

                                            </small>
                                        @endif

                                    </div>
                                @endif

                            </div>

                        @empty

                            <div class="text-center text-muted py-5">

                                <i class="bi bi-inbox display-4"></i>

                                <h6 class="fw-semibold mt-3">
                                    Belum ada tugas
                                </h6>

                                <p class="small mb-0">
                                    Tugas yang kamu kumpulkan
                                    akan muncul di sini.
                                </p>

                            </div>

                        @endforelse

                        @if ($submissions->hasPages())
                            <div class="mt-3">
                                {{ $submissions->links() }}
                            </div>
                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>

@endsection

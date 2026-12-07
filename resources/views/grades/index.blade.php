@extends('layouts.lms')

@section('title', 'Rekapitulasi Nilai')

@section('content')

    @php
        $role = auth()->user()->role;

        $isAdmin = in_array($role, ['wrm', 'aa'], true);

        $canEdit = in_array($role, ['wrm', 'aa', 'pengajar'], true);
    @endphp

    <div class="container-fluid py-4">

        {{-- HEADER --}}

        <div class="d-flex justify-content-between
                    align-items-center flex-wrap gap-3 mb-4">

            <div>

                <h3 class="fw-bold mb-1">
                    Rekapitulasi Nilai
                </h3>

                <p class="text-muted mb-0">
                    Pantau hasil pembelajaran peserta.
                </p>

            </div>

            @if ($isAdmin)
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createGradeModal">

                    <i class="bi bi-plus-lg me-1"></i>
                    Tambah Nilai

                </button>
                @endif
                <a href="{{ route('grades.export.pdf', request()->only(['search', 'type']), false) }}"
                    class="btn btn-outline-danger">

                    <i class="bi bi-file-earmark-pdf me-1"></i>

                    Export PDF

                </a>


        </div>


        {{-- ALERT --}}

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


        {{-- STATISTICS --}}

        <div class="row g-3 mb-4">

            <div class="col-md-4">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body p-4">

                        <i class="bi bi-clipboard-data
                                  fs-3 text-primary"></i>

                        <div class="text-muted mt-2">
                            Total Penilaian
                        </div>

                        <h2 class="fw-bold mb-0">
                            {{ $totalGrades }}
                        </h2>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body p-4">

                        <i class="bi bi-check-circle
                                  fs-3 text-success"></i>

                        <div class="text-muted mt-2">
                            Sudah Dinilai
                        </div>

                        <h2 class="fw-bold mb-0">
                            {{ $gradedCount }}
                        </h2>

                    </div>

                </div>

            </div>

            <div class="col-md-4">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body p-4">

                        <i class="bi bi-bar-chart
                                  fs-3 text-primary"></i>

                        <div class="text-muted mt-2">
                            Rata-rata Nilai
                        </div>

                        <h2 class="fw-bold mb-0">

                            {{ $averageScore !== null ? number_format($averageScore, 2, ',', '.') : '-' }}

                        </h2>

                    </div>

                </div>

            </div>

        </div>


        {{-- SEARCH AND FILTER --}}

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-body">

                <form action="{{ route('grades.index', [], false) }}" method="GET" class="row g-2">

                    <div class="col-md-6">

                        <input type="text" name="search" class="form-control" placeholder="Cari judul atau peserta..."
                            value="{{ request('search') }}">

                    </div>

                    <div class="col-md-3">

                        <select name="type" class="form-select">

                            <option value="">
                                Semua Jenis
                            </option>

                            <option value="quiz" @selected(request('type') === 'quiz')>
                                Quiz
                            </option>

                            <option value="tugas" @selected(request('type') === 'tugas')>
                                Tugas
                            </option>

                        </select>

                    </div>

                    <div class="col-md-3 d-flex gap-2">

                        <button type="submit" class="btn btn-dark flex-grow-1">

                            <i class="bi bi-search"></i>
                            Cari

                        </button>

                        <a href="{{ route('grades.index', [], false) }}" class="btn btn-outline-secondary">

                            Reset

                        </a>

                    </div>

                </form>

            </div>

        </div>


        {{-- TABLE --}}

        <div class="card border-0 shadow-sm">

            <div class="card-header bg-white py-3">

                <h5 class="fw-semibold mb-0">
                    Daftar Nilai
                </h5>

            </div>

            <div class="table-responsive">

                <table class="table table-hover
                              align-middle mb-0">

                    <thead class="table-light">

                        <tr>
                            <th>No</th>
                            <th>Peserta</th>
                            <th>Pengajar</th>
                            <th>Judul</th>
                            <th>Jenis</th>
                            <th>Nilai</th>

                            @if ($canEdit)
                                <th>Aksi</th>
                            @endif
                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($grades as $grade)
                            <tr>

                                <td>
                                    {{ $grades->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    {{ $grade->student->name ?? '-' }}
                                </td>

                                <td>
                                    {{ $grade->teacher->name ?? '-' }}
                                </td>

                                <td>
                                    {{ $grade->title }}
                                </td>

                                <td>

                                    <span
                                        class="badge
                                        {{ $grade->type === 'quiz' ? 'bg-primary' : 'bg-secondary' }}">

                                        {{ ucfirst($grade->type) }}

                                    </span>

                                </td>

                                <td>

                                    @if ($grade->score !== null)
                                        <strong>
                                            {{ number_format($grade->score, 2, ',', '.') }}
                                        </strong>
                                    @else
                                        <span class="text-muted">
                                            Belum dinilai
                                        </span>
                                    @endif

                                </td>

                                @if ($canEdit)
                                    <td>

                                        @if ($grade->quiz_attempt_id !== null)
                                            <span class="text-success small">

                                                <i class="bi bi-check-circle"></i>
                                                Otomatis

                                            </span>
                                        @else
                                            <button type="button"
                                                class="btn btn-sm
                                                       btn-outline-primary
                                                       edit-grade-button"
                                                data-bs-toggle="modal" data-bs-target="#editGradeModal"
                                                data-title="{{ $grade->title }}" data-score="{{ $grade->score }}"
                                                data-url="{{ route('grades.update', $grade, false) }}">

                                                <i class="bi bi-pencil"></i>
                                                Edit Nilai

                                            </button>
                                        @endif

                                    </td>
                                @endif

                            </tr>

                        @empty

                            <tr>

                                <td colspan="{{ $canEdit ? 7 : 6 }}" class="text-center py-5 text-muted">

                                    <i
                                        class="bi bi-clipboard-x
                                              fs-1 d-block mb-3"></i>

                                    Belum ada data penilaian.

                                </td>

                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            @if ($grades->hasPages())
                <div class="card-footer bg-white">

                    {{ $grades->links('pagination::bootstrap-5') }}

                </div>
            @endif

        </div>

    </div>


    {{-- ==========================
         MODAL TAMBAH NILAI
    ========================== --}}

    @if ($isAdmin)

        <div class="modal fade" id="createGradeModal" tabindex="-1">

            <div class="modal-dialog modal-dialog-centered">

                <div class="modal-content">

                    <form action="{{ route('grades.store', [], false) }}" method="POST">

                        @csrf

                        <div class="modal-header">

                            <h5 class="modal-title">
                                Tambah Penilaian
                            </h5>

                            <button type="button" class="btn-close" data-bs-dismiss="modal">
                            </button>

                        </div>

                        <div class="modal-body">

                            {{-- PESERTA --}}

                            <div class="mb-3">

                                <label class="form-label">
                                    Peserta
                                </label>

                                <select name="student_id" class="form-select" required>

                                    <option value="">
                                        Pilih Peserta
                                    </option>

                                    @foreach ($students as $student)
                                        <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>

                                            {{ $student->name }}

                                        </option>
                                    @endforeach

                                </select>

                            </div>

                            {{-- PENGAJAR --}}

                            <div class="mb-3">

                                <label class="form-label">
                                    Pengajar
                                </label>

                                <select name="teacher_id" class="form-select" required>

                                    <option value="">
                                        Pilih Pengajar
                                    </option>

                                    @foreach ($teachers as $teacher)
                                        <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>

                                            {{ $teacher->name }}

                                        </option>
                                    @endforeach

                                </select>

                            </div>

                            {{-- JUDUL --}}

                            <div class="mb-3">

                                <label class="form-label">
                                    Judul Penilaian
                                </label>

                                <input type="text" name="title" class="form-control"
                                    placeholder="Contoh: Quiz Bab 1" value="{{ old('title') }}" maxlength="255"
                                    required>

                            </div>

                            {{-- JENIS --}}

                            <div class="mb-3">

                                <label class="form-label">
                                    Jenis Penilaian
                                </label>

                                <select name="type" class="form-select" required>

                                    <option value="quiz" @selected(old('type') === 'quiz')>
                                        Quiz
                                    </option>

                                    <option value="tugas" @selected(old('type') === 'tugas')>
                                        Tugas
                                    </option>

                                </select>

                            </div>

                            {{-- NILAI --}}

                            <div class="mb-3">

                                <label class="form-label">
                                    Nilai
                                </label>

                                <input type="number" name="score" class="form-control" min="0" max="100"
                                    step="0.01" value="{{ old('score') }}" placeholder="0 - 100">

                                <small class="text-muted">

                                    Kosongkan jika belum dinilai.

                                </small>

                            </div>

                        </div>

                        <div class="modal-footer">

                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                Batal
                            </button>

                            <button type="submit" class="btn btn-primary">
                                Simpan
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    @endif


    {{-- ==========================
         MODAL EDIT NILAI
    ========================== --}}

    @if ($canEdit)
        <div class="modal fade" id="editGradeModal" tabindex="-1">

            <div class="modal-dialog modal-dialog-centered">

                <div class="modal-content">

                    <form id="editGradeForm" method="POST">

                        @csrf
                        @method('PATCH')

                        <div class="modal-header">

                            <h5 class="modal-title">
                                Edit Nilai
                            </h5>

                            <button type="button" class="btn-close" data-bs-dismiss="modal">
                            </button>

                        </div>

                        <div class="modal-body">

                            <p class="fw-semibold" id="editGradeTitle">
                            </p>

                            <label class="form-label">
                                Nilai
                            </label>

                            <input type="number" name="score" id="editGradeScore" class="form-control"
                                min="0" max="100" step="0.01" required>

                        </div>

                        <div class="modal-footer">

                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                Batal
                            </button>

                            <button type="submit" class="btn btn-primary">
                                Simpan Perubahan
                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>
    @endif

@endsection


@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const form = document.getElementById('editGradeForm');

            const title = document.getElementById('editGradeTitle');

            const score = document.getElementById('editGradeScore');

            if (!form || !title || !score) return;

            document.querySelectorAll('.edit-grade-button')
                .forEach(function(button) {

                    button.addEventListener('click', function() {

                        form.action = button.dataset.url;

                        title.textContent = button.dataset.title;

                        score.value = button.dataset.score;

                    });

                });

        });
    </script>
@endpush

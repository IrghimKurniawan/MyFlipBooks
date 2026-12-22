@extends('layouts.lms')

@section('title', 'Rekapitulasi Nilai')

@section('content')
    @php
        $role = auth()->user()->role;
        $isAdmin = in_array($role, ['wrm', 'aa'], true);
        $canEdit = in_array($role, ['wrm', 'aa', 'pengajar'], true);

        // Kelompokkan koleksi nilai yang tampil berdasarkan student_id
        $groupedByStudent = $grades->groupBy('student_id');

        $homeworkByStudent = $homeworkGrades->groupBy('student_id');
        // Helper predikat sesuai standar Kukche Languages (KKM 75)
        $getPredikat = function ($avg) {
            if ($avg === null) {
                return ['label' => '-', 'badge' => 'bg-light text-muted border'];
            }
            if ($avg >= 90) {
                return ['label' => 'A+ (Istimewa)', 'badge' => 'bg-success text-white'];
            }
            if ($avg >= 80) {
                return ['label' => 'A (Sangat Baik)', 'badge' => 'bg-primary text-white'];
            }
            if ($avg >= 75) {
                return [
                    'label' => 'B (Baik)',
                    'badge' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                ];
            }
            return [
                'label' => 'C (Perlu Penguatan)',
                'badge' => 'bg-danger-subtle text-danger border border-danger-subtle',
            ];
        };
    @endphp

    <div class="container-fluid py-4" style="background-color: #F8FAFC; min-height: calc(100vh - 64px);">
        <div class="container-fluid" style="max-width: 1400px;">

            {{-- HEADER --}}
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                <div>
                    <h3 class="fw-bold text-dark mb-1">Rekapitulasi Nilai</h3>
                    <p class="text-muted small mb-0">Pantau nilai tugas dan penilaian akademik manual. Nilai quiz tersedia di
                        halaman Nilai Quiz.</p>
                </div>

                <div class="d-flex align-items-center flex-wrap gap-2">
                    <a href="{{ route('quiz-grades.index', [], false) }}" class="btn btn-outline-primary rounded-3">
                        <i class="bi bi-clipboard-check me-1"></i> Nilai Quiz
                    </a>
                    @if ($canEdit)
                        <button type="button" class="btn btn-primary rounded-3 fw-semibold" data-bs-toggle="modal"
                            data-bs-target="#createGradeModal">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Nilai
                        </button>
                    @endif
                </div>
            </div>

            {{-- ALERT --}}
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm">
                    @foreach ($errors->all() as $error)
                        <div><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $error }}</div>
                    @endforeach
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            {{-- STATISTICS --}}
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card border shadow-sm rounded-4 h-100">
                        <div class="card-body p-4">
                            <i class="bi bi-clipboard-data fs-3 text-primary"></i>
                            <div class="text-muted small mt-2">Total Penilaian</div>
                            <h2 class="fw-bold mb-0">{{ $totalGrades }}</h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border shadow-sm rounded-4 h-100">
                        <div class="card-body p-4">
                            <i class="bi bi-check-circle fs-3 text-success"></i>
                            <div class="text-muted small mt-2">Sudah Dinilai</div>
                            <h2 class="fw-bold mb-0">{{ $gradedCount }}</h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card border shadow-sm rounded-4 h-100">
                        <div class="card-body p-4">
                            <i class="bi bi-bar-chart fs-3 text-primary"></i>
                            <div class="text-muted small mt-2">Rata-rata Nilai</div>
                            <h2 class="fw-bold mb-0">
                                {{ $averageScore !== null ? number_format($averageScore, 2, ',', '.') : '-' }}
                            </h2>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SEARCH AND FILTER (TERMASUK FILTER PER PESERTA) --}}
            <div class="card border shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <form action="{{ route('grades.index', [], false) }}" method="GET" class="row g-2">
                        <div class="col-md-4">
                            <input type="text" name="search" class="form-control bg-light rounded-3"
                                placeholder="Cari judul penilaian atau peserta..." value="{{ request('search') }}">
                        </div>

                        @if ($isAdmin)
                            <div class="col-md-3">
                                <select name="student_id" class="form-select bg-light rounded-3">
                                    <option value="">Semua Peserta</option>
                                    @foreach ($students ?? [] as $st)
                                        <option value="{{ $st->id }}" @selected((string) request('student_id') === (string) $st->id)>
                                            {{ $st->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <input type="hidden" name="type" value="tugas">

                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-dark rounded-3 flex-grow-1 fw-semibold">
                                <i class="bi bi-search me-1"></i> Cari
                            </button>
                            <a href="{{ route('grades.index', [], false) }}" class="btn btn-outline-secondary rounded-3">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            {{-- DAFTAR REKAPITULASI PER PESERTA (MASING-MASING PUNYA RAPORT PDF SENDIRI) --}}
            @forelse ($participants as $participant)
                @php
                    $studentId = $participant->student_id;

                    $studentGrades = $groupedByStudent->get($studentId, collect());

                    $studentHomework = $homeworkByStudent->get($studentId, collect());

                    $student = $studentGrades->first()?->student ?? $studentHomework->first()?->student;

                    $studentName = $student?->name ?? 'Peserta';

                    $teacherName =
                        $studentGrades
                            ->map(fn($g) => $g->teacher?->name)
                            ->concat($studentHomework->map(fn($h) => $h->teacher?->name))
                            ->filter()
                            ->unique()
                            ->implode(', ') ?:
                        '-';

                    // Rata-rata akademik
                    $studentAvg = $studentGrades->avg('score');

                    // Rata-rata tugas
                    $studentHomeworkAvg = $studentHomework->avg('score');

                    $predikatInfo = $getPredikat($studentAvg);

                    // URL PDF khusus 1 peserta ini saja
                    $studentPdfUrl = route(
                        'grades.export.pdf',
                        array_merge(request()->only(['search', 'type']), ['student_id' => $studentId]),
                        false,
                    );
                @endphp

                <div class="card border shadow-sm rounded-4 mb-4 overflow-hidden">
                    {{-- Header Kartu Peserta --}}
                    <div
                        class="card-header bg-white py-3 px-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width: 44px; height: 44px; font-size: 1rem;">
                                {{ strtoupper(substr($studentName, 0, 2)) }}
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <h5 class="fw-bold text-dark mb-0">{{ $studentName }}</h5>
                                    <span class="badge rounded-pill {{ $predikatInfo['badge'] }}"
                                        style="font-size: 0.72rem;">
                                        {{ $predikatInfo['label'] }}
                                    </span>
                                </div>
                                <div class="text-muted small mt-1">
                                    Pengajar: <strong class="text-dark">{{ $teacherName }}</strong>
                                    &bull; {{ $studentGrades->count() }} Penilaian Akademik
                                    &bull; {{ $studentHomework->count() }} Nilai Tugas
                                </div>
                            </div>
                        </div>

                        {{-- Tombol Download Raport Individual Peserta --}}
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @if ($canEdit)
                                <button type="button"
                                    class="btn btn-outline-primary btn-sm rounded-3 fw-semibold px-3 py-2 btn-open-raport-modal"
                                    data-bs-toggle="modal" data-bs-target="#customRaportModal"
                                    data-student-id="{{ $studentId }}" data-student-name="{{ $studentName }}">
                                    <i class="bi bi-sliders me-1"></i> Atur &amp; Cetak Raport
                                </button>
                            @else
                                <a href="{{ $studentPdfUrl }}"
                                    class="btn btn-danger btn-sm rounded-3 fw-semibold px-3 py-2 text-white shadow-sm">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> Download Salinan Nilai
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">

                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-clipboard-data text-primary me-2"></i>
                            Penilaian Akademik
                        </h6>

                        <div class="small text-muted">
                            Rata-rata:
                            <strong class="text-primary">
                                {{ $studentAvg !== null ? number_format($studentAvg, 2, ',', '.') : '-' }}
                            </strong>
                        </div>

                    </div>

                    {{-- Tabel Nilai Khusus Peserta Ini --}}
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th class="ps-4" style="width: 60px;">No</th>
                                    <th>Judul Penilaian / Materi Tes</th>
                                    <th>Pengajar</th>
                                    <th>Jenis</th>
                                    <th>Tanggal Evaluasi</th>
                                    @foreach ($skills as $skill)
                                        <th class="text-nowrap text-center">{{ $skill['english'] }}</th>
                                    @endforeach
                                    <th class="text-nowrap">Nilai Akhir</th>
                                    <th>Status KKM (75)</th>
                                    @if ($canEdit)
                                        <th class="pe-4 text-end">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($studentGrades as $idx => $grade)
                                    <tr>
                                        <td class="ps-4">{{ $idx + 1 }}</td>
                                        <td class="fw-semibold text-dark">{{ $grade->title }}</td>
                                        <td class="text-muted small">{{ $grade->teacher->name ?? '-' }}</td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                {{ ucfirst($grade->type) }}
                                            </span>
                                        </td>
                                        <td class="text-muted small">
                                            {{ ($grade->evaluation_date ?? $grade->created_at?->copy()->timezone('Asia/Jakarta'))?->format('d M Y') ?? '-' }}
                                        </td>
                                        @foreach ($skills as $field => $skill)
                                            <td class="text-center text-nowrap">
                                                {{ $grade->{$field} !== null ? number_format((float) $grade->{$field}, 2, ',', '.') : '—' }}
                                            </td>
                                        @endforeach
                                        <td>
                                            @if ($grade->score !== null)
                                                <strong
                                                    class="{{ $grade->score >= 75 ? 'text-success' : 'text-danger' }}">
                                                    {{ number_format($grade->score, 2, ',', '.') }}
                                                </strong>
                                            @else
                                                <span class="text-muted small">Belum dinilai</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($grade->score === null)
                                                <span class="badge bg-light text-muted border">Menunggu</span>
                                            @elseif ($grade->score >= 75)
                                                <span
                                                    class="badge bg-success-subtle text-success border border-success-subtle">Lulus
                                                    KKM</span>
                                            @else
                                                <span
                                                    class="badge bg-danger-subtle text-danger border border-danger-subtle">Perlu
                                                    Penguatan</span>
                                            @endif
                                        </td>
                                        @if ($canEdit)
                                            <td class="pe-4 text-end">
                                                @if ($grade->quiz_attempt_id !== null)
                                                    <span class="text-success small">
                                                        <i class="bi bi-check-circle"></i> Otomatis
                                                    </span>
                                                @else
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-primary rounded-3 edit-grade-button"
                                                        data-bs-toggle="modal" data-bs-target="#editGradeModal"
                                                        data-title="{{ $grade->title }}"
                                                        data-score="{{ $grade->score }}"
                                                        data-evaluation-date="{{ $grade->evaluation_date?->format('Y-m-d') }}"
                                                        @foreach ($skills as $field => $skill)
                                                        data-{{ str_replace('_', '-', $field) }}="{{ $grade->{$field} }}" @endforeach
                                                        data-url="{{ route('grades.update', $grade, false) }}">
                                                        <i class="bi bi-pencil"></i> Edit Nilai
                                                    </button>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{-- NILAI TUGAS --}}
                    <div class="d-flex justify-content-between align-items-center px-4 py-3 border-top border-bottom mt-3">

                        <h6 class="fw-bold mb-0">
                            <i class="bi bi-journal-check text-primary me-2"></i>
                            Nilai Tugas
                        </h6>

                        <div class="small text-muted">
                            Rata-rata:
                            <strong class="text-primary">
                                {{ $studentHomeworkAvg !== null ? number_format($studentHomeworkAvg, 2, ',', '.') : '-' }}
                            </strong>
                        </div>

                    </div>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">No</th>
                                    <th>Judul Tugas</th>
                                    <th>Pengajar</th>
                                    <th>Tanggal Pemeriksaan</th>
                                    <th class="text-end pe-4">Nilai</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse ($studentHomework as $homework)
                                    <tr>

                                        <td class="ps-4">
                                            {{ $loop->iteration }}
                                        </td>

                                        <td class="fw-semibold">
                                            {{ $homework->title }}
                                        </td>

                                        <td>
                                            {{ $homework->teacher?->name ?? '-' }}
                                        </td>

                                        <td>
                                            {{ $homework->reviewed_at?->format('d/m/Y') ?? '-' }}
                                        </td>

                                        <td class="text-end pe-4">

                                            <strong class="text-primary">
                                                {{ number_format($homework->score, 2, ',', '.') }}
                                            </strong>

                                        </td>

                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">

                                            Belum ada nilai tugas.

                                        </td>
                                    </tr>
                                @endforelse

                            </tbody>

                        </table>

                    </div>
                </div>
            @empty
                <div class="card border shadow-sm rounded-4">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-clipboard-x fs-1 d-block mb-3"></i>
                        Belum ada data penilaian.
                    </div>
                </div>
            @endforelse

            @if ($participants->hasPages())
                <div class="mt-3">
                    {{ $participants->links('pagination::bootstrap-5') }}
                </div>
            @endif

        </div>
    </div>

    {{-- MODAL ATUR & CETAK RAPORT INDIVIDUAL (HANYA STAF) --}}
    @if ($canEdit)
        <div class="modal fade" id="customRaportModal" tabindex="-1" aria-labelledby="raportTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-bottom px-4 py-3">
                        <div>
                            <h5 class="modal-title fw-bold fs-6 mb-0" id="raportTitle">
                                <i class="bi bi-file-earmark-pdf text-danger me-2"></i>
                                Cetak Raport Evaluasi — <span id="raportModalStudentTitle" class="text-primary"></span>
                            </h5>
                            <small class="text-muted">Skor dan periode rekap diambil dari database penilaian.</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <form action="{{ route('grades.export.pdf.details', [], false) }}" method="POST"
                        class="d-flex flex-column overflow-hidden">
                        @csrf
                        <input type="hidden" name="student_id" id="raportStudentIdInput">
                        <input type="hidden" name="type" value="tugas">
                        <input type="hidden" name="search" value="{{ request('search') }}">

                        <div class="modal-body p-4" style="max-height: 73vh; overflow-y: auto;">
                            <h6 class="fw-bold text-primary small mb-3">A. Informasi Peserta &amp; Program</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="reportBranch">
                                        Cabang
                                    </label>

                                    <select name="cabang" id="reportBranch" class="form-select">
                                        <option value="">Nama Cabang</option>

                                        @foreach ($branchOptions as $branch)
                                            <option value="{{ $branch }}">
                                                {{ $branch }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="reportLevel">Level Kelas</label>
                                    <input id="reportLevel" name="level" type="text" maxlength="100"
                                        class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="reportBook">Buku Acuan</label>
                                    <input id="reportBook" name="buku" type="text" maxlength="150"
                                        class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="reportPackage">Paket / JP</label>
                                    <input id="reportPackage" name="paket_jp" type="text" maxlength="100"
                                        class="form-control" placeholder="Contoh: 32 JP">
                                </div>
                            </div>

                            <h6 class="fw-bold text-primary small mb-2">B. Rekapitulasi Nilai Evaluasi</h6>
                            <p class="small text-muted mb-4">
                                Nilai per tes, nilai akhir, dan rata-rata dihitung dari penilaian peserta sesuai filter
                                pencarian aktif; tidak terbatas pada halaman ini.
                            </p>

                            <h6 class="fw-bold text-primary small mb-3">C. Evaluasi Kemampuan Per Aspek Bahasa</h6>
                            @foreach ($skills as $skill)
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold" for="{{ $skill['note'] }}">
                                        {{ $skill['label'] }} ({{ $skill['english'] }})
                                    </label>
                                    <textarea id="{{ $skill['note'] }}" name="{{ $skill['note'] }}" rows="2" maxlength="1000"
                                        class="form-control" placeholder="Catatan aktual pengajar"></textarea>
                                </div>
                            @endforeach

                            <h6 class="fw-bold text-primary small mt-4 mb-3">D. Kualitas Akademik</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="qualityStatus">Status Kualitas
                                        Akademik</label>
                                    <select id="qualityStatus" name="quality_status" class="form-select">
                                        <option value="">Belum ditentukan</option>
                                        @foreach ($qualityStatuses as $status)
                                            <option value="{{ $status }}">{{ $status }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="qualityCategory">Kategori
                                        Evaluasi</label>
                                    <select id="qualityCategory" name="quality_category" class="form-select">
                                        <option value="">Belum ditentukan</option>
                                        @foreach ($qualityCategories as $category)
                                            <option value="{{ $category }}">{{ $category }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold" for="qualityReason">Catatan /
                                        Alasan</label>
                                    <textarea id="qualityReason" name="quality_reason" maxlength="1500" rows="3" class="form-control"></textarea>
                                </div>
                            </div>

                            <h6 class="fw-bold text-primary small mb-3">E. Karakter Belajar &amp; Rekomendasi</h6>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold" for="reportAttitude">Karakter &amp;
                                    Partisipasi Kelas</label>
                                <textarea id="reportAttitude" name="karakter_belajar" maxlength="1500" rows="3" class="form-control"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold" for="reportRecommendation">Pesan &amp;
                                    Rekomendasi Pengajar</label>
                                <textarea id="reportRecommendation" name="rekomendasi_pengajar" maxlength="1500" rows="3"
                                    class="form-control"></textarea>
                            </div>

                            <h6 class="fw-bold text-primary small mt-4 mb-3">Pengesahan</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold" for="reportAdmin">Nama Administrasi
                                        Akademik</label>
                                    <input id="reportAdmin" name="nama_administrasi" type="text" maxlength="100"
                                        class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">
                                        Supervisor (SPV)
                                    </label>

                                    <select name="nama_supervisor" class="form-select">
                                        <option value="">-- Pilih Supervisor --</option>

                                        @foreach (config('raport.supervisors', []) as $supervisor)
                                            <option value="{{ $supervisor }}">
                                                {{ $supervisor }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <small class="text-muted">Nama pengajar diambil dari penilaian. Detail tambahan pada
                                        form ini hanya digunakan saat cetak, belum disimpan menjadi rapor final.</small>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer border-top px-4 py-3">
                            <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger rounded-3 fw-semibold px-4">
                                <i class="bi bi-download me-1"></i> Unduh Raport PDF
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL TAMBAH NILAI --}}
    @if ($canEdit)
        <div class="modal fade" id="createGradeModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content rounded-4">
                    <form action="{{ route('grades.store', [], false) }}" method="POST" id="createGradeForm"
                        data-grade-form class="d-flex flex-column overflow-hidden">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">Tambah Penilaian</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Peserta</label>
                                <select name="student_id" class="form-select" required>
                                    <option value="">Pilih Peserta</option>
                                    @foreach ($students as $student)
                                        <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>
                                            {{ $student->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Pengajar</label>

                                @if ($isAdmin)
                                    <select name="teacher_id" class="form-select" required>
                                        <option value="">Pilih Pengajar</option>

                                        @foreach ($teachers as $teacher)
                                            <option value="{{ $teacher->id }}">
                                                {{ $teacher->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="text" class="form-control" value="{{ auth()->user()->name }}"
                                        readonly>
                                @endif
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Judul Penilaian</label>
                                <input type="text" name="title" class="form-control"
                                    placeholder="Contoh: Unit Test 1-5" value="{{ old('title') }}" maxlength="255"
                                    required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Jenis Penilaian</label>
                                <input type="hidden" name="type" value="tugas">
                                <input type="text" class="form-control" value="Tugas / Penilaian Akademik" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="createEvaluationDate">Tanggal Evaluasi</label>
                                <input id="createEvaluationDate" type="date" name="evaluation_date"
                                    class="form-control" value="{{ old('evaluation_date') }}">
                            </div>
                            <div class="row g-3 mb-3">
                                @foreach ($skills as $field => $skill)
                                    <div class="col-6">
                                        <label class="form-label small"
                                            for="create-{{ $field }}">{{ $skill['english'] }}</label>
                                        <input id="create-{{ $field }}" type="number"
                                            name="{{ $field }}" value="{{ old($field) }}" class="form-control"
                                            min="0" max="100" step="0.01" data-skill-score>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="createGradeScore">Nilai Umum / Rata-rata</label>
                                <input id="createGradeScore" type="number" name="score" class="form-control"
                                    min="0" max="100" step="0.01" value="{{ old('score') }}">
                                <small class="text-muted">Isi keempat aspek agar rata-rata dihitung otomatis. Untuk nilai
                                    umum, kosongkan semua aspek; jika belum dinilai, kosongkan juga nilai umum.</small>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL EDIT NILAI --}}
    @if ($canEdit)
        <div class="modal fade" id="editGradeModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content rounded-4">
                    <form id="editGradeForm" method="POST" data-grade-form data-update="true"
                        class="d-flex flex-column overflow-hidden">
                        @csrf
                        @method('PATCH')
                        <div class="modal-header">
                            <h5 class="modal-title">Edit Nilai</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="fw-semibold" id="editGradeTitle"></p>
                            <div class="mb-3">
                                <label class="form-label" for="editEvaluationDate">Tanggal Evaluasi</label>
                                <input id="editEvaluationDate" name="evaluation_date" type="date"
                                    class="form-control">
                            </div>
                            <div class="row g-3 mb-3">
                                @foreach ($skills as $field => $skill)
                                    <div class="col-6">
                                        <label class="form-label small"
                                            for="edit-{{ $field }}">{{ $skill['english'] }}</label>
                                        <input id="edit-{{ $field }}" type="number" name="{{ $field }}"
                                            class="form-control" min="0" max="100" step="0.01"
                                            data-skill-score>
                                    </div>
                                @endforeach
                            </div>
                            <label class="form-label" for="editGradeScore">Nilai Umum / Rata-rata</label>
                            <input type="number" name="score" id="editGradeScore" class="form-control"
                                min="0" max="100" step="0.01">
                            <small class="text-muted">Isi semua 4 aspek atau gunakan nilai umum. Nilai lama tidak otomatis
                                disalin ke masing-masing aspek.</small>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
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
            function syncScore(form) {
                const fields = Array.from(form.querySelectorAll('[data-skill-score]'));
                const general = form.querySelector('[name="score"]');
                const filled = fields.filter(field => field.value !== '').length;

                fields.forEach(field => field.required = filled > 0);
                general.readOnly = filled > 0;
                general.required = !filled && form.dataset.update === 'true';

                if (filled === fields.length) {
                    const values = fields.map(field => field.valueAsNumber);
                    if (values.every(Number.isFinite)) {
                        general.value = (values.reduce((sum, n) => sum + n, 0) / values.length).toFixed(2);
                    }
                } else if (filled > 0) {
                    general.value = '';
                }
            }

            document.querySelectorAll('[data-grade-form]').forEach(form => {
                form.querySelectorAll('[data-skill-score]').forEach(field => {
                    field.addEventListener('input', () => syncScore(form));
                });
                syncScore(form);
            });

            const form = document.getElementById('editGradeForm');
            const title = document.getElementById('editGradeTitle');
            const score = document.getElementById('editGradeScore');
            const date = document.getElementById('editEvaluationDate');

            if (form && title && score && date) {
                document.querySelectorAll('.edit-grade-button').forEach(button => {
                    button.addEventListener('click', function() {
                        form.action = button.dataset.url;
                        title.textContent = button.dataset.title;
                        score.value = button.dataset.score || '';
                        date.value = button.dataset.evaluationDate || '';

                        form.querySelectorAll('[data-skill-score]').forEach(field => {
                            const key = 'data-' + field.name.replace(/_/g, '-');
                            field.value = button.getAttribute(key) || '';
                        });

                        syncScore(form);
                    });
                });
            }

            const reportModal = document.getElementById('customRaportModal');
            if (reportModal) {
                document.querySelectorAll('.btn-open-raport-modal').forEach(button => {
                    button.addEventListener('click', function() {
                        // Jangan bawa catatan peserta lain saat membuka rapor berikutnya.
                        const reportForm = reportModal.querySelector('form');
                        reportForm.reset();
                        document.getElementById('raportModalStudentTitle').textContent = button
                            .dataset.studentName;
                        document.getElementById('raportStudentIdInput').value = button.dataset
                            .studentId;
                    });
                });
            }
        });
    </script>
@endpush

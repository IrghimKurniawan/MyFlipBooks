@extends('layouts.lms')

@section('title', 'Rekapitulasi Nilai')

@section('content')
@php
    $role    = auth()->user()->role;
    $isAdmin = in_array($role, ['wrm', 'aa'], true);
    $canEdit = in_array($role, ['wrm', 'aa', 'pengajar'], true);

    // Kelompokkan koleksi nilai yang tampil berdasarkan student_id
    $gradeCollection = collect($grades instanceof \Illuminate\Pagination\AbstractPaginator ? $grades->items() : $grades);
    $groupedByStudent = $gradeCollection->groupBy(fn ($g) => $g->student_id ?? 'unknown');

    $selectedStudentFilter = (string) request('student_id', '');
    if ($selectedStudentFilter !== '') {
        $groupedByStudent = $groupedByStudent->filter(fn ($items, $sId) => (string) $sId === $selectedStudentFilter);
    }

    // Helper predikat sesuai standar Kukche Languages (KKM 75)
    $getPredikat = function ($avg) {
        if ($avg === null) return ['label' => '-', 'badge' => 'bg-light text-muted border'];
        if ($avg >= 90) return ['label' => 'A+ (Istimewa)', 'badge' => 'bg-success text-white'];
        if ($avg >= 80) return ['label' => 'A (Sangat Baik)', 'badge' => 'bg-primary text-white'];
        if ($avg >= 75) return ['label' => 'B (Baik)', 'badge' => 'bg-info-subtle text-info-emphasis border border-info-subtle'];
        return ['label' => 'C (Perlu Penguatan)', 'badge' => 'bg-danger-subtle text-danger border border-danger-subtle'];
    };
@endphp

<div class="container-fluid py-4" style="background-color: #F8FAFC; min-height: calc(100vh - 64px);">
    <div class="container-fluid" style="max-width: 1400px;">

        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">Rekapitulasi Nilai</h3>
                <p class="text-muted small mb-0">Pantau hasil pembelajaran dan unduh raport PDF per peserta.</p>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if ($isAdmin)
                    <button type="button" class="btn btn-primary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#createGradeModal">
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

                    <div class="col-md-2">
                        <select name="type" class="form-select bg-light rounded-3">
                            <option value="">Semua Jenis</option>
                            <option value="quiz" @selected(request('type') === 'quiz')>Quiz</option>
                            <option value="tugas" @selected(request('type') === 'tugas')>Tugas</option>
                        </select>
                    </div>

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
        @forelse ($groupedByStudent as $studentId => $studentGrades)
            @php
                $firstGrade   = $studentGrades->first();
                $studentName  = $firstGrade->student->name ?? 'Peserta';
                $teacherName  = $firstGrade->teacher->name ?? '-';
                $scoredItems  = $studentGrades->whereNotNull('score');
                $studentAvg   = $scoredItems->isNotEmpty() ? round($scoredItems->avg('score'), 1) : null;
                $predikatInfo = $getPredikat($studentAvg);

                // URL PDF khusus 1 peserta ini saja
                $studentPdfUrl = route('grades.export.pdf', array_merge(
                    request()->only(['search', 'type']),
                    ['student_id' => $studentId]
                ), false);
            @endphp

            <div class="card border shadow-sm rounded-4 mb-4 overflow-hidden">
                {{-- Header Kartu Peserta --}}
                <div class="card-header bg-white py-3 px-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width: 44px; height: 44px; font-size: 1rem;">
                            {{ strtoupper(substr($studentName, 0, 2)) }}
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h5 class="fw-bold text-dark mb-0">{{ $studentName }}</h5>
                                <span class="badge rounded-pill {{ $predikatInfo['badge'] }}" style="font-size: 0.72rem;">
                                    {{ $predikatInfo['label'] }}
                                </span>
                            </div>
                            <div class="text-muted small mt-1">
                                Pengajar: <strong class="text-dark">{{ $teacherName }}</strong>
                                &bull; {{ $studentGrades->count() }} Penilaian
                                &bull; Rata-rata: <strong class="text-primary">{{ $studentAvg !== null ? number_format($studentAvg, 1, '.', ',') : '-' }}</strong>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Download Raport Individual Peserta --}}
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <button
                            type="button"
                            class="btn btn-outline-primary btn-sm rounded-3 fw-semibold px-3 py-2 btn-open-raport-modal"
                            data-bs-toggle="modal"
                            data-bs-target="#customRaportModal"
                            data-student-id="{{ $studentId }}"
                            data-student-name="{{ $studentName }}"
                            data-teacher-name="{{ $teacherName }}"
                            data-avg-score="{{ $studentAvg ?? 80 }}"
                        >
                            <i class="bi bi-sliders me-1"></i> Atur &amp; Cetak Raport
                        </button>

                        <a href="{{ $studentPdfUrl }}" class="btn btn-danger btn-sm rounded-3 fw-semibold px-3 py-2 text-white shadow-sm">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Download Raport PDF
                        </a>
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
                                <th>Tanggal</th>
                                <th>Nilai</th>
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
                                        <span class="badge {{ $grade->type === 'quiz' ? 'bg-primary' : 'bg-secondary' }}">
                                            {{ ucfirst($grade->type) }}
                                        </span>
                                    </td>
                                    <td class="text-muted small">
                                        {{ $grade->created_at ? $grade->created_at->copy()->timezone('Asia/Jakarta')->format('d M Y') : '-' }}
                                    </td>
                                    <td>
                                        @if ($grade->score !== null)
                                            <strong class="{{ $grade->score >= 75 ? 'text-success' : 'text-danger' }}">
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
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Lulus KKM</span>
                                        @else
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Perlu Penguatan</span>
                                        @endif
                                    </td>
                                    @if ($canEdit)
                                        <td class="pe-4 text-end">
                                            @if ($grade->quiz_attempt_id !== null)
                                                <span class="text-success small">
                                                    <i class="bi bi-check-circle"></i> Otomatis
                                                </span>
                                            @else
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary rounded-3 edit-grade-button"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editGradeModal"
                                                    data-title="{{ $grade->title }}"
                                                    data-score="{{ $grade->score }}"
                                                    data-url="{{ route('grades.update', $grade, false) }}"
                                                >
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
            </div>
        @empty
            <div class="card border shadow-sm rounded-4">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-clipboard-x fs-1 d-block mb-3"></i>
                    Belum ada data penilaian.
                </div>
            </div>
        @endforelse

        @if ($grades instanceof \Illuminate\Pagination\AbstractPaginator && $grades->hasPages())
            <div class="mt-3">
                {{ $grades->withQueryString()->links('pagination::bootstrap-5') }}
            </div>
        @endif

    </div>
</div>

{{-- ==========================
     MODAL ATUR & CETAK RAPORT PDF PER MURID (SESUAI TEMPLATE KUKCHE LANGUAGES)
========================== --}}
<div class="modal fade" id="customRaportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold fs-6 mb-0">
                        <i class="bi bi-file-earmark-pdf text-danger me-2"></i>Cetak Raport Evaluasi — <span id="raportModalStudentTitle" class="text-primary"></span>
                    </h5>
                    <small class="text-muted">Lengkapi detail akademik peserta sebelum mengunduh PDF raport individual</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form action="{{ route('grades.export.pdf', [], false) }}" method="GET">
                <input type="hidden" name="student_id" id="raportStudentIdInput">
                <input type="hidden" name="type" value="{{ request('type') }}">

                <div class="modal-body p-4" style="max-height: 75vh; overflow-y: auto;">
                    <h6 class="fw-bold text-primary small text-uppercase mb-3">A. Informasi Peserta &amp; Program</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Cabang</label>
                            <input type="text" name="cabang" class="form-control form-control-sm rounded-3" placeholder="Contoh: Bogor / Online">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tanggal Lahir</label>
                            <input type="text" name="tanggal_lahir" class="form-control form-control-sm rounded-3" placeholder="Contoh: 14 Mei 2008">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Program Bahasa</label>
                            <input type="text" name="program_bahasa" class="form-control form-control-sm rounded-3" value="Mandarin - Reguler">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Buku / Modul</label>
                            <input type="text" name="buku" class="form-control form-control-sm rounded-3" placeholder="Contoh: HSK Standard Course 1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Level</label>
                            <input type="text" name="level" class="form-control form-control-sm rounded-3" placeholder="Contoh: Level 1 / Dasar">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Periode Rekap</label>
                            <input type="text" name="periode_rekap" class="form-control form-control-sm rounded-3" placeholder="Contoh: Okt - Des 2026">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Pengajar</label>
                            <input type="text" name="pengajar" id="raportTeacherInput" class="form-control form-control-sm rounded-3">
                        </div>
                    </div>

                    <h6 class="fw-bold text-primary small text-uppercase mb-3">C. Skor Akhir Kemampuan Per Aspek Bahasa (0 - 100)</h6>
                    <div class="row g-2 mb-4">
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold">Listening</label>
                            <input type="number" name="score_listening" id="raportListening" class="form-control form-control-sm rounded-3" min="0" max="100" step="0.1">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold">Reading</label>
                            <input type="number" name="score_reading" id="raportReading" class="form-control form-control-sm rounded-3" min="0" max="100" step="0.1">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold">Writing</label>
                            <input type="number" name="score_writing" id="raportWriting" class="form-control form-control-sm rounded-3" min="0" max="100" step="0.1">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold">Speaking</label>
                            <input type="number" name="score_speaking" id="raportSpeaking" class="form-control form-control-sm rounded-3" min="0" max="100" step="0.1">
                        </div>
                    </div>

                    <h6 class="fw-bold text-primary small text-uppercase mb-3">D. Karakter Belajar, Rekomendasi &amp; Pengesahan</h6>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Karakter &amp; Partisipasi Kelas</label>
                        <textarea name="karakter_belajar" rows="2" class="form-control form-control-sm rounded-3">Peserta menunjukkan antusiasme belajar yang baik, aktif merespons materi di kelas, serta berusaha berkomunikasi secara percaya diri.</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pesan &amp; Rekomendasi Pengajar</label>
                        <textarea name="rekomendasi_pengajar" rows="2" class="form-control form-control-sm rounded-3">1. Melakukan pengulangan (self-review) kosakata dan pola tata bahasa secara mandiri di rumah.
2. Memperbanyak latihan menyimak audio percakapan serta latihan membaca teks secara mandiri.</textarea>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tanggal Penerbitan Dokumen</label>
                            <input type="text" name="tanggal_terbit" class="form-control form-control-sm rounded-3" value="{{ now()->timezone('Asia/Jakarta')->translatedFormat('d F Y') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Kepala Akademik / Koordinator</label>
                            <input type="text" name="koordinator" class="form-control form-control-sm rounded-3" placeholder="Nama Koordinator Akademik">
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light rounded-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-3 fw-semibold px-4 text-white">
                        <i class="bi bi-download me-1"></i> Unduh Raport PDF Peserta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL TAMBAH NILAI --}}
@if ($isAdmin)
    <div class="modal fade" id="createGradeModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <form action="{{ route('grades.store', [], false) }}" method="POST">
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
                            <select name="teacher_id" class="form-select" required>
                                <option value="">Pilih Pengajar</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>
                                        {{ $teacher->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Judul Penilaian</label>
                            <input type="text" name="title" class="form-control" placeholder="Contoh: Unit Test 1-5" value="{{ old('title') }}" maxlength="255" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Jenis Penilaian</label>
                            <select name="type" class="form-select" required>
                                <option value="quiz" @selected(old('type') === 'quiz')>Quiz</option>
                                <option value="tugas" @selected(old('type') === 'tugas')>Tugas</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nilai</label>
                            <input type="number" name="score" class="form-control" min="0" max="100" step="0.01" value="{{ old('score') }}" placeholder="0 - 100">
                            <small class="text-muted">Kosongkan jika belum dinilai.</small>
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
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <form id="editGradeForm" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Nilai</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="fw-semibold" id="editGradeTitle"></p>
                        <label class="form-label">Nilai</label>
                        <input type="number" name="score" id="editGradeScore" class="form-control" min="0" max="100" step="0.01" required>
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
    // Modal Edit Nilai
    const form = document.getElementById('editGradeForm');
    const title = document.getElementById('editGradeTitle');
    const score = document.getElementById('editGradeScore');

    if (form && title && score) {
        document.querySelectorAll('.edit-grade-button').forEach(function(button) {
            button.addEventListener('click', function() {
                form.action = button.dataset.url;
                title.textContent = button.dataset.title;
                score.value = button.dataset.score;
            });
        });
    }

    // Modal Atur & Cetak Raport Per Murid
    document.querySelectorAll('.btn-open-raport-modal').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const avg = parseFloat(btn.dataset.avgScore || '80') || 80;
            document.getElementById('raportModalStudentTitle').textContent = btn.dataset.studentName;
            document.getElementById('raportStudentIdInput').value = btn.dataset.studentId;
            document.getElementById('raportTeacherInput').value = btn.dataset.teacherName;
            document.getElementById('raportListening').value = avg;
            document.getElementById('raportReading').value = avg;
            document.getElementById('raportWriting').value = avg;
            document.getElementById('raportSpeaking').value = avg;
        });
    });
});
</script>
@endpush
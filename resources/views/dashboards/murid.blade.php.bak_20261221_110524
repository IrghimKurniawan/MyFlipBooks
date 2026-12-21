@extends('layouts.lms')

@section('title', 'Dashboard Murid')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/student-dashboard.css') }}">
@endpush

@section('content')
    @php
        $student = auth()->user();

        $languages = config('quiz.languages', []);

        $assignedTeachers = $student
            ->assignedTeachers()
            ->where('users.role', 'pengajar')
            ->orderBy('users.name')
            ->get();

        $branchName =
            data_get($student, 'branch.name') ??
            (data_get($student, 'branch_name') ??
                (data_get($student, 'cabang') ??
                    (is_string(data_get($student, 'branch')) ? data_get($student, 'branch') : null)));

        $pendingTasks = collect($pendingTasks ?? ($uncompletedTasks ?? []));
        $completedTasks = collect($completedTasks ?? []);
        $meetingSurveys = collect($meetingSurveys ?? ($sessionSurveys ?? ($meetings ?? [])));

        $nextPendingSurvey = $meetingSurveys->first(function ($meeting) {
            return !(bool) (data_get($meeting, 'survey_completed') ?? (data_get($meeting, 'is_survey_submitted') ?? false));
        });
    @endphp

    <div class="student-dashboard">

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if (session('info'))
            <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
                {{ session('info') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        <div class="student-welcome">
            <div>
                <span class="student-welcome-label">
                    STUDENT DASHBOARD
                </span>

                <h2>
                    Selamat datang, {{ auth()->user()->name }}!
                </h2>

                <a href="{{ route('learning.books.index', [], false) }}" class="btn student-welcome-btn">
                    Mulai Belajar
                    <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <i class="bi bi-mortarboard student-welcome-icon"></i>
        </div>

        <div class="row g-3 mb-4">

            <div class="col-lg-4">
                <div class="student-panel h-100">
                    <div class="student-section-header">
                        <div>
                            <h5>Program &amp; Cabang</h5>
                            <p>Program, cabang, dan pengajar kamu.</p>
                        </div>

                        <i class="bi bi-geo-alt fs-4"></i>
                    </div>

                    <div class="student-list-item">
                        <div class="student-list-icon blue">
                            <i class="bi bi-globe"></i>
                        </div>

                        <div class="student-list-content">
                            <h6>
                                {{ $languages[$student->language] ?? ($student->language ?? 'Belum ditentukan') }}
                            </h6>

                            <small class="text-muted">
                                Program bahasa saya
                            </small>
                        </div>
                    </div>

                    <div class="student-list-item">
                        <div class="student-list-icon orange">
                            <i class="bi bi-building"></i>
                        </div>

                        <div class="student-list-content">
                            <h6>
                                {{ $branchName ?: 'Belum ditentukan' }}
                            </h6>

                            <small class="text-muted">
                                Cabang peserta
                            </small>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-semibold small">Pengajar Pembimbing</span>
                            <span class="badge bg-primary">{{ $assignedTeachers->count() }}</span>
                        </div>

                        @forelse ($assignedTeachers as $teacher)
                            <div class="student-list-item py-2">
                                <div class="student-list-icon purple">
                                    <i class="bi bi-person-workspace"></i>
                                </div>

                                <div class="student-list-content">
                                    <h6>{{ $teacher->name }}</h6>
                                    <small class="text-muted">
                                        {{ $languages[$teacher->language] ?? ($teacher->language ?? 'Pengajar') }}
                                    </small>
                                </div>

                                @if ($teacher->hasActiveAccess())
                                    <span class="badge bg-success-subtle text-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-3 text-muted">
                                <small class="d-block fw-semibold">Belum ada pengajar pembimbing</small>
                                <small>Akan muncul setelah ditentukan WRM atau AA.</small>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="row g-3 h-100">

                    <div class="col-md-6">
                        <div class="student-panel h-100">
                            <div class="student-section-header">
                                <div>
                                    <h5>Belum Dikerjakan</h5>
                                    <p>Tugas atau ujian yang masih tertunda.</p>
                                </div>

                                <span class="badge bg-warning-subtle text-warning">
                                    {{ $pendingTasks->count() }} Item
                                </span>
                            </div>

                            @forelse ($pendingTasks as $item)
                                @php
                                    $itemTitle = data_get($item, 'title') ?? (data_get($item, 'name') ?? 'Tugas / Ujian');
                                    $itemCategory = strtoupper((string) (data_get($item, 'type') ?? (data_get($item, 'category') ?? 'TUGAS')));
                                    $dueDate = data_get($item, 'due_at') ?? (data_get($item, 'deadline') ?? data_get($item, 'expires_at'));
                                    $itemUrl = data_get($item, 'url') ?? route('murid.quizzes.index', [], false);
                                @endphp

                                <div class="student-list-item">
                                    <div class="student-list-icon orange">
                                        <i class="bi bi-alarm"></i>
                                    </div>

                                    <div class="student-list-content">
                                        <h6>{{ $itemTitle }}</h6>

                                        <small class="text-muted">
                                            {{ $itemCategory }}
                                            @if ($dueDate)
                                                &bull; {{ \Illuminate\Support\Carbon::parse($dueDate)->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                                            @endif
                                        </small>
                                    </div>

                                    <a href="{{ $itemUrl }}" class="btn btn-outline-primary btn-sm">
                                        Kerjakan
                                    </a>
                                </div>
                            @empty
                                <div class="student-empty">
                                    <i class="bi bi-bell-slash"></i>

                                    <h6>Tidak ada tugas atau ujian tertunda</h6>

                                    <p>
                                        Tugas atau ujian aktif yang belum dikerjakan akan tampil di sini.
                                    </p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="student-panel h-100">
                            <div class="student-section-header">
                                <div>
                                    <h5>Sudah Dikerjakan</h5>
                                    <p>Tugas atau ujian yang sudah selesai.</p>
                                </div>

                                <span class="badge bg-success-subtle text-success">
                                    {{ $completedTasks->count() }} Selesai
                                </span>
                            </div>

                            @forelse ($completedTasks as $item)
                                @php
                                    $itemTitle = data_get($item, 'title') ?? (data_get($item, 'name') ?? 'Tugas / Ujian');
                                    $itemCategory = strtoupper((string) (data_get($item, 'type') ?? (data_get($item, 'category') ?? 'TUGAS')));
                                    $completedAt = data_get($item, 'completed_at') ?? (data_get($item, 'submitted_at') ?? data_get($item, 'updated_at'));
                                @endphp

                                <div class="student-list-item">
                                    <div class="student-list-icon green">
                                        <i class="bi bi-check2-circle"></i>
                                    </div>

                                    <div class="student-list-content">
                                        <h6>{{ $itemTitle }}</h6>

                                        <small class="text-muted">
                                            {{ $itemCategory }}
                                            @if ($completedAt)
                                                &bull; {{ \Illuminate\Support\Carbon::parse($completedAt)->timezone('Asia/Jakarta')->format('d M Y') }}
                                            @endif
                                        </small>
                                    </div>

                                    <span class="badge bg-success-subtle text-success">
                                        Selesai
                                    </span>
                                </div>
                            @empty
                                <div class="student-empty">
                                    <i class="bi bi-journal-check"></i>

                                    <h6>Belum ada yang dikerjakan</h6>

                                    <p>
                                        Riwayat tugas atau ujian yang sudah selesai akan tampil di sini.
                                    </p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                </div>
            </div>

        </div>

        <div class="row g-3 mb-4">
            @php
                $statistics = [
                    [
                        'label' => 'Buku Pembelajaran',
                        'value' => $totalBooks,
                        'icon' => 'bi-book-half',
                        'color' => 'blue',
                    ],
                    [
                        'label' => 'Quiz Tersedia',
                        'value' => $totalQuizzes,
                        'icon' => 'bi-ui-checks-grid',
                        'color' => 'purple',
                    ],
                    [
                        'label' => 'Penilaian Akademik',
                        'value' => $totalGrades,
                        'icon' => 'bi-check-circle',
                        'color' => 'orange',
                    ],
                    [
                        'label' => 'Rata-rata Akademik',
                        'value' => $averageScore !== null ? number_format($averageScore, 1, ',', '.') : '-',
                        'icon' => 'bi-bar-chart-line',
                        'color' => 'green',
                    ],
                ];
            @endphp

            @foreach ($statistics as $stat)
                <div class="col-6 col-xl-3">
                    <div class="student-stat-card">
                        <div class="student-stat-icon {{ $stat['color'] }}">
                            <i class="bi {{ $stat['icon'] }}"></i>
                        </div>

                        <div class="student-stat-label">
                            {{ $stat['label'] }}
                        </div>

                        <h3>{{ $stat['value'] }}</h3>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-4 mb-4">

            <div class="col-lg-6">
                <div class="student-panel h-100">
                    <div class="student-section-header">
                        <div>
                            <h5>Buku Pembelajaran</h5>
                            <p>Buku yang tersedia untuk kamu pelajari.</p>
                        </div>

                        <a href="{{ route('learning.books.index', [], false) }}" class="student-section-link">
                            Lihat Semua
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    @forelse ($recentBooks as $book)
                        <div class="student-list-item">
                            <div class="student-list-icon blue">
                                <i class="bi bi-book-half"></i>
                            </div>

                            <div class="student-list-content">
                                <h6>{{ $book->title }}</h6>

                                <small class="text-muted">
                                    {{ $book->total_pages ?? 0 }} halaman
                                </small>
                            </div>

                            <a href="{{ route('learning.books.show', $book, false) }}"
                                class="btn btn-outline-primary btn-sm">
                                Baca
                            </a>
                        </div>
                    @empty
                        <div class="student-empty">
                            <i class="bi bi-journal-bookmark"></i>

                            <h6>Belum ada buku pembelajaran</h6>

                            <p>
                                Buku akan muncul setelah diberikan oleh administrator atau pengajar.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="col-lg-6">
                <div class="student-panel h-100">
                    <div class="student-section-header">
                        <div>
                            <h5>Survei Pengajar</h5>
                            <p>Isi kapan saja per pertemuan (1x/pertemuan).</p>
                        </div>

                        </div>

                    @forelse ($meetingSurveys as $meeting)
                        @php
                            $meetingNumber = data_get($meeting, 'meeting_number') ?? (data_get($meeting, 'session_number') ?? $loop->iteration);
                            $meetingTitle = data_get($meeting, 'title') ?? (data_get($meeting, 'topic') ?? ('Pertemuan ' . $meetingNumber));
                            $teacherName = data_get($meeting, 'teacher_name') ?? (data_get($meeting, 'teacher.name') ?? 'Pengajar');
                            $teacherId = data_get($meeting, 'teacher_id') ?? data_get($meeting, 'teacher.id');
                            $meetingDate = data_get($meeting, 'meeting_date') ?? (data_get($meeting, 'scheduled_at') ?? data_get($meeting, 'date'));
                            $isSurveyDone = (bool) (data_get($meeting, 'survey_completed') ?? (data_get($meeting, 'is_survey_submitted') ?? false));
                            $surveyUrl = data_get($meeting, 'survey_url') ?? route('murid.surveys.create', ['meeting' => $meetingNumber, 'schedule' => data_get($meeting, 'id'), 'teacher' => $teacherId], false);
                        @endphp

                        <div class="student-list-item">
                            <div class="student-list-icon purple">
                                <i class="bi bi-clipboard2-pulse"></i>
                            </div>

                            <div class="student-list-content">
                                <h6>Pertemuan {{ $meetingNumber }}: {{ $meetingTitle }}</h6>

                                <small class="text-muted">
                                    {{ $teacherName }}
                                    @if ($meetingDate)
                                        &bull; {{ \Illuminate\Support\Carbon::parse($meetingDate)->timezone('Asia/Jakarta')->format('d M Y') }}
                                    @endif
                                </small>
                            </div>

                            @if ($isSurveyDone)
                                <span class="badge bg-success-subtle text-success">
                                    Terkirim
                                </span>
                            @else
                                <a href="{{ $surveyUrl }}" class="btn btn-outline-primary btn-sm">
                                    Isi Survei
                                </a>
                            @endif
                        </div>
                    @empty
                        <div class="student-empty">
                            <i class="bi bi-clipboard2-check"></i>

                            <h6>Isi survei kapan saja per pertemuan</h6>

                            <p class="mb-3">
                                Tidak perlu menunggu jadwal kelas—pilih pertemuan di dropdown &amp; beri bintang 1-5.
                            </p>

                            <a href="{{ route('murid.surveys.create', [], false) }}" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-star me-1"></i> Buka Form Survei
                            </a>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        <div class="row g-4">

            <div class="col-xl-6">
                <div class="student-panel">
                    <div class="student-section-header">
                        <div>
                            <h5>Quiz Tersedia</h5>
                            <p>Quiz yang dapat kamu ikuti.</p>
                        </div>

                        <a href="{{ route('murid.quizzes.index', [], false) }}" class="student-section-link">
                            Lihat Semua
                        </a>
                    </div>

                    @forelse ($availableQuizzes as $quiz)
                        <div class="student-list-item">
                            <div class="student-list-icon purple">
                                <i class="bi bi-ui-checks-grid"></i>
                            </div>

                            <div class="student-list-content">
                                <h6>{{ $quiz->title }}</h6>

                                @if ($quiz->status === 'running')
                                    <span class="text-success small">
                                        Siap dikerjakan
                                    </span>
                                @elseif ($quiz->joined_at)
                                    <span class="text-warning small">
                                        Menunggu host
                                    </span>
                                @else
                                    <span class="text-primary small">
                                        Belum bergabung
                                    </span>
                                @endif
                            </div>

                            <a href="{{ route('murid.quizzes.index', [], false) }}" class="btn btn-outline-primary btn-sm">
                                Buka
                            </a>
                        </div>
                    @empty
                        <div class="student-empty">
                            <i class="bi bi-clipboard-check"></i>

                            <h6>Belum ada Quiz tersedia</h6>

                            <p>Quiz dari pengajar akan muncul di sini.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="col-xl-6">
                <div class="student-panel">
                    <div class="student-section-header">
                        <div>
                            <h5>Nilai Akademik Terbaru</h5>
                            <p>Hasil tugas dan penilaian akademik.</p>
                        </div>

                        <a href="{{ route('grades.index', [], false) }}" class="student-section-link">
                            Lihat Semua
                        </a>
                    </div>

                    @forelse ($recentGrades as $grade)
                        <div class="student-list-item">
                            <div class="student-list-icon green">
                                <i class="bi bi-bar-chart-line"></i>
                            </div>

                            <div class="student-list-content">
                                <h6>{{ $grade->title }}</h6>

                                <small class="text-muted">
                                    {{ ucfirst($grade->type) }}

                                    &bull;

                                    {{ $grade->created_at->timezone('Asia/Jakarta')->format('d M Y') }}
                                </small>
                            </div>

                            <div class="student-score">
                                {{ number_format($grade->score, 1, ',', '.') }}
                            </div>
                        </div>
                    @empty
                        <div class="student-empty">
                            <i class="bi bi-bar-chart"></i>

                            <h6>Belum ada nilai</h6>

                            <p>
                                Belum ada nilai tugas atau penilaian akademik yang diterbitkan.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

    </div>

    @if ($nextPendingSurvey)
        @php
            $popupMeetingNum = data_get($nextPendingSurvey, 'meeting_number') ?? (data_get($nextPendingSurvey, 'session_number') ?? 1);
            $popupMeetingTitle = data_get($nextPendingSurvey, 'title') ?? (data_get($nextPendingSurvey, 'topic') ?? ('Pertemuan ' . $popupMeetingNum));
            $popupTeacherName = data_get($nextPendingSurvey, 'teacher_name') ?? (data_get($nextPendingSurvey, 'teacher.name') ?? 'Pengajar');
            $popupTeacherId = data_get($nextPendingSurvey, 'teacher_id') ?? data_get($nextPendingSurvey, 'teacher.id');
            $popupScheduleId = data_get($nextPendingSurvey, 'id');
            $popupSurveyUrl = data_get($nextPendingSurvey, 'survey_url') ?? route('murid.surveys.create', ['meeting' => $popupMeetingNum, 'schedule' => $popupScheduleId, 'teacher' => $popupTeacherId], false);
        @endphp

        <div class="modal fade" id="pendingTeacherSurveyModal" tabindex="-1" aria-hidden="true"
            data-meeting-key="{{ $popupScheduleId ?? ('m-' . $popupMeetingNum) }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="bi bi-clipboard2-pulse text-primary me-2"></i>
                            Survei Pengajar Pertemuan {{ $popupMeetingNum }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">
                            Kamu memiliki survei evaluasi pengajar yang belum diisi untuk kelas:
                        </p>
                        <div class="p-3 rounded bg-light">
                            <div class="fw-semibold">{{ $popupMeetingTitle }}</div>
                            <small class="text-muted">Pengajar: {{ $popupTeacherName }}</small>
                        </div>
                        <small class="text-muted d-block mt-2">
                            Identitas kamu bersifat anonim terhadap pengajar dan hasilnya diteruskan untuk evaluasi AA &amp; WRM.
                        </small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">
                            Nanti Saja
                        </button>
                        <a href="{{ $popupSurveyUrl }}" class="btn btn-primary btn-sm">
                            Isi Survei Sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/student-dashboard.js') }}"></script>
@endpush
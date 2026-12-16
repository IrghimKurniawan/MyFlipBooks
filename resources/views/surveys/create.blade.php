@extends('layouts.lms')

@section('title', 'Survei Kelas per Pertemuan')

@section('content')
    @php
        $currentSession = collect($sessionOptions)->firstWhere('meeting_number', (int) old('meeting_number', $selectedMeeting))
            ?? ($sessionOptions[0] ?? [
                'meeting_number' => 1,
                'schedule_id' => null,
                'label' => 'Pertemuan 1',
                'topic' => 'Pertemuan 1',
                'date' => now()->toDateString(),
                'time_range' => 'Fleksibel / Mandiri',
            ]);
    @endphp

    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div>
                <h4 class="mb-1">Survei Kelas Hari Ini</h4>
                <p class="text-muted mb-0">
                    Bisa diisi kapan saja (1x per pertemuan) 
                </p>
            </div>
            <a href="{{ route('murid.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
        </div>

        @if (session('info'))
            <div class="alert alert-info">{{ session('info') }}</div>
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

        <div id="alreadySubmittedNotice" class="alert alert-warning d-none">
            Pertemuan yang dipilih sudah pernah kamu isi surveinya (maksimal 1x per pertemuan). Pilih pertemuan lain di dropdown.
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <form method="POST" action="{{ route('murid.surveys.store') }}">
                            @csrf

                            <input type="hidden" id="scheduleIdInput" name="schedule_id"
                                value="{{ old('schedule_id', $currentSession['schedule_id']) }}">

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Pengajar Kelas</label>
                                    <select name="teacher_id" class="form-select" required>
                                        <option value="">Pilih Pengajar</option>
                                        @foreach ($teachers as $teacher)
                                            <option value="{{ $teacher->id }}" @selected((int) old('teacher_id', $selectedTeacherId) === (int) $teacher->id)>
                                                {{ $teacher->name }} ({{ $languages[$teacher->language] ?? ($teacher->language ?? 'Pengajar') }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Pilih Pertemuan / Session</label>
                                    <select id="sessionDropdown" name="meeting_number" class="form-select" required>
                                        @foreach ($sessionOptions as $opt)
                                            @php
                                                $mNum = (int) $opt['meeting_number'];
                                                $isDone = !empty($submittedMeetings[$mNum]);
                                            @endphp
                                            <option value="{{ $mNum }}"
                                                data-meeting="{{ $mNum }}"
                                                data-topic="{{ $opt['topic'] }}"
                                                data-date="{{ $opt['date'] }}"
                                                data-time="{{ $opt['time_range'] }}"
                                                data-schedule="{{ $opt['schedule_id'] }}"
                                                data-submitted="{{ $isDone ? '1' : '0' }}"
                                                @selected((int) old('meeting_number', $selectedMeeting) === $mNum)>
                                                {{ $opt['label'] }} {{ $isDone ? '(Sudah Diisi)' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-5">
                                    <label class="form-label fw-semibold">Topik / Detail Session</label>
                                    <input type="text" id="meetingTitleInput" name="meeting_title"
                                        value="{{ old('meeting_title', $currentSession['topic']) }}"
                                        class="form-control" placeholder="Topik pertemuan">
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fw-semibold">Tanggal Sesi</label>
                                    <input type="date" id="meetingDateInput" name="meeting_date"
                                        value="{{ old('meeting_date', $currentSession['date']) }}" class="form-control">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-semibold">Jam / Waktu Sesi</label>
                                    <input type="text" id="sessionTimeInput" name="session_time"
                                        value="{{ old('session_time', $currentSession['time_range']) }}"
                                        class="form-control" placeholder="Contoh: 09:00 - 10:00">
                                </div>
                            </div>

                            <div class="p-4 rounded bg-light border mb-4 text-center">
                                <label class="form-label fw-semibold fs-6 d-block mb-3">
                                    Bagaimana kelas hari ini?
                                </label>

                                @php $currentStar = (int) old('rating', 5); @endphp
                                <input type="hidden" id="ratingValueInput" name="rating" value="{{ $currentStar }}">

                                <div id="starRatingPicker" class="d-inline-flex align-items-center justify-content-center gap-2 mb-2">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <button type="button"
                                            class="btn btn-link p-1 fs-2 text-decoration-none"
                                            data-rating="{{ $star }}"
                                            aria-label="{{ $star }} bintang">
                                            <i class="bi {{ $star <= $currentStar ? 'bi-star-fill text-warning' : 'bi-star text-muted' }}"></i>
                                        </button>
                                    @endfor
                                </div>

                                <div id="ratingLabelText" class="small fw-semibold text-muted">
                                    {{ $currentStar }} Bintang
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Review Kelas Hari Ini</label>
                                <textarea name="notes" rows="2" class="form-control"
                                    placeholder="">{{ old('notes') }}</textarea>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button id="submitSurveyBtn" type="submit" class="btn btn-primary">
                                    <i class="bi bi-send me-1"></i> Kirim Survei Kelas
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3">
                            <i class="bi bi-info-circle me-1 text-primary"></i> Detail Session
                        </h6>

                        <div class="mb-2">
                            <small class="text-muted d-block">Pertemuan / Session</small>
                            <span id="detailSessionText" class="fw-semibold">Pertemuan {{ $currentSession['meeting_number'] }}</span>
                        </div>

                        <div class="mb-2">
                            <small class="text-muted d-block">Topik / Materi</small>
                            <span id="detailTopicText">{{ $currentSession['topic'] }}</span>
                        </div>

                        <div class="mb-2">
                            <small class="text-muted d-block">Tanggal</small>
                            <span id="detailDateText">{{ $currentSession['date'] }}</span>
                        </div>

                        <div class="mb-2">
                            <small class="text-muted d-block">Jam / Waktu Sesi</small>
                            <span id="detailTimeText">{{ $currentSession['time_range'] }}</span>
                        </div>

                        <div class="mb-2">
                            <small class="text-muted d-block">Cabang Peserta</small>
                            <span>{{ $branchName ?: 'Belum ditentukan' }}</span>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted d-block">Penerima Survei</small>
                            <span class="fw-semibold">WRM &amp; AA</span>
                        </div>

                        <div>
                            <small class="text-muted d-block mb-1">Status Pengisian</small>
                            <span id="detailStatusText" class="badge bg-primary-subtle text-primary">Siap Diisi (Maks. 1x)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/teacher-survey.js') }}"></script>
@endpush
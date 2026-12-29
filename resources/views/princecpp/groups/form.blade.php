@extends('layouts.lms')

@section('title', $group->exists ? 'Edit Grup' : 'Buat Grup')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
@endpush

@section('content')

    <div class="cpp-module">

        <div class="cpp-page-heading">
            <div>
                <h1>{{ $group->exists ? 'Edit Grup' : 'Buat Grup' }}</h1>
                <p>Lengkapi informasi grup pembelajaran.</p>
            </div>

            <a href="{{ route('princecpp.groups.index', [], false) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @php
            $languageLabels = config('folder.languages', []);

            $statusLabels = [
                'active' => 'Aktif',
                'expired' => 'Masa akses habis',
                'inactive' => 'Nonaktif',
            ];

            $selectedBranch = old('branch', $group->branch ?: ($prefillBranch ?? ''));
            $selectedLanguage = old('language', $group->language ?: ($prefillLanguage ?? ''));
            $selectedClassType = old('class_type', $group->class_type ?: ($prefillClassType ?? ''));
            $selectedStartDate = old('start_date', $group->start_date?->format('Y-m-d') ?: ($prefillStartDate ?? ''));
            $selectedTeacherId = (string) old('teacher_id', $group->teacher_id ?? '');
            $selectedStudentId = (string) old('student_id', $group->student_id ?: ($matchedStudentId ?? ''));
        @endphp

        <form method="POST" class="cpp-surface cpp-form"
            action="{{ $group->exists
                ? route('princecpp.groups.update', $group, false)
                : route('princecpp.groups.store', [], false) }}">

            @csrf

            @if ($group->exists)
                @method('PUT')
            @endif

            {{-- PREVIEW NAMA GRUP --}}

            <div class="mb-4">

                <label for="cpp-group-name" class="form-label">
                    Nama Grup Otomatis
                </label>

                <textarea id="cpp-group-name" class="form-control bg-light fw-semibold" rows="2"
                    placeholder="Nama grup akan muncul otomatis..." readonly>{{ $group->name }}</textarea>

                <small class="text-muted">
                    CABANG/BAHASA/JENIS KELAS/TANGGAL MULAI/PENGAJAR/PESERTA
                </small>

            </div>

            <div class="cpp-group-form-grid">

                <div class="cpp-group-fields">

                    {{-- CABANG --}}

                    <div>
                        <label for="branch" class="form-label">
                            Cabang *
                        </label>

                        <select name="branch" id="branch" class="form-select" required>
                            <option value="">Pilih Cabang</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch }}" @selected($selectedBranch === $branch)>
                                    {{ $branch }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- BAHASA --}}

                    <div>
                        <label for="language" class="form-label">
                            Bahasa *
                        </label>

                        <select name="language" id="language" class="form-select" required>
                            <option value="">Pilih bahasa</option>
                            @foreach ($groupLanguages as $code => $label)
                                <option value="{{ $code }}" data-label="{{ $label }}"
                                    @selected($selectedLanguage === (string) $code)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- JENIS KELAS --}}

                    <div>
                        <label for="class_type" class="form-label">
                            Jenis Kelas *
                        </label>

                        <select name="class_type" id="class_type" class="form-select" required>
                            <option value="">Pilih Jenis Kelas</option>
                            @foreach ($classTypes as $classType)
                                <option value="{{ $classType }}" @selected($selectedClassType === $classType)>
                                    {{ $classType }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- TANGGAL MULAI --}}

                    <div>
                        <label for="start_date" class="form-label">
                            Tanggal Mulai *
                        </label>

                        <input type="date" id="start_date" name="start_date" class="form-control"
                            value="{{ $selectedStartDate }}" required>
                    </div>

                    {{-- PENGAJAR --}}

                    <div>
                        <label for="teacher_id" class="form-label">
                            Pengajar *
                        </label>

                        <select name="teacher_id" id="teacher_id" class="form-select" required>
                            <option value="">Pilih pengajar</option>
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}" data-name="{{ $teacher->name }}"
                                    @selected($selectedTeacherId === (string) $teacher->id)>
                                    {{ $teacher->name }} —
                                    {{ $languageLabels[$teacher->language ?? ''] ?? ($teacher->language ?: '-') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- PESERTA --}}

                    <div>
                        <label for="student_id" class="form-label">
                            Peserta *
                        </label>

                        <select name="student_id" id="student_id" class="form-select" required>
                            <option value="">Pilih peserta</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" data-name="{{ $student->name }}"
                                    data-email="{{ $student->email }}"
                                    data-language="{{ $languageLabels[$student->language ?? ''] ?? ($student->language ?: '-') }}"
                                    data-status="{{ $statusLabels[$student->accessStatus()] ?? '-' }}"
                                    data-expiry="{{ $student->access_expires_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') ??
                                        ($student->is_active ? 'Tanpa batas' : 'Belum aktif') }}"
                                    @selected($selectedStudentId === (string) $student->id)>
                                    {{ $student->name }} —
                                    {{ $languageLabels[$student->language ?? ''] ?? ($student->language ?: '-') }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                </div>

                {{-- PREVIEW PESERTA --}}

                <aside class="cpp-participant-preview" aria-live="polite">

                    <h2>
                        <i class="bi bi-person-vcard"></i>
                        Data Peserta
                    </h2>

                    <p id="cpp-participant-empty">
                        Pilih peserta untuk melihat informasi akun LMS.
                    </p>

                    <dl id="cpp-participant-detail" class="cpp-detail-list" hidden>
                        <div>
                            <dt>Nama Lengkap</dt>
                            <dd id="cpp-preview-name"></dd>
                        </div>
                        <div>
                            <dt>Email</dt>
                            <dd id="cpp-preview-email"></dd>
                        </div>
                        <div>
                            <dt>Bahasa</dt>
                            <dd id="cpp-preview-language"></dd>
                        </div>
                        <div>
                            <dt>Status Akses</dt>
                            <dd id="cpp-preview-status"></dd>
                        </div>
                        <div>
                            <dt>Akses Berakhir (WIB)</dt>
                            <dd id="cpp-preview-expiry"></dd>
                        </div>
                    </dl>

                    @if (!empty($prefillRecord))
                        <div class="mt-3 pt-3 border-top small">
                            <div class="fw-semibold mb-2">Detail Registrasi Peserta Baru</div>
                            <dl class="cpp-detail-list mb-0">
                                <div><dt>Nama</dt><dd>{{ $prefillRecord->full_name ?: '-' }}</dd></div>
                                <div><dt>WA / HP</dt><dd>{{ $prefillRecord->phone ?: ($prefillRecord->whatsapp_number ?: '-') }}</dd></div>
                                <div><dt>Email</dt><dd>{{ $prefillRecord->email ?: '-' }}</dd></div>
                                <div><dt>Cabang</dt><dd>{{ $prefillRecord->registered_branch_1 ?? ($prefillRecord->branch ?? '-') }}</dd></div>
                                <div><dt>Program</dt><dd>{{ collect([$prefillRecord->language_1, $prefillRecord->program_1])->filter()->implode(' / ') ?: '-' }}</dd></div>
                                <div><dt>Level</dt><dd>{{ $prefillRecord->level ?: '-' }}</dd></div>
                                <div><dt>Jadwal</dt><dd>{{ $prefillRecord->schedule ?: '-' }}</dd></div>
                            </dl>
                        </div>
                    @endif

                </aside>

            </div>

            <div class="cpp-form-actions">
                <a href="{{ route('princecpp.groups.index', [], false) }}" class="btn btn-outline-secondary">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg"></i>
                    Simpan Grup
                </button>
            </div>

        </form>

    </div>

@endsection

@push('scripts')
    <script src="{{ asset('js/cpp-module.js') }}" defer></script>
    <script src="{{ asset('js/cpp-group-name.js') }}" defer></script>
@endpush

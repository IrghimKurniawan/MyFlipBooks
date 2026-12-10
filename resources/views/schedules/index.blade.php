@extends('layouts.lms')
@section('title', 'Kelola Jadwal Mengajar')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/teacher-dashboard.css') }}">
@endpush

@php
    $defaultLanguages = [
        'JEPANG',
        'KOREA',
        'MANDARIN',
        'INGGRIS',
        'JERMAN',
        'PRANCIS',
        'SPANYOL',
        'ARAB',
        'ITALIA',
        'BELANDA',
        'RUSIA',
        'INDONESIA',
    ];

    $dbLanguages = collect($teachers)
        ->pluck('language')
        ->filter(fn ($v) => !empty(trim((string) $v)))
        ->map(fn ($v) => strtoupper(trim((string) $v)))
        ->unique()
        ->values()
        ->all();

    $languageOptions = collect(array_merge($defaultLanguages, $dbLanguages))
        ->unique()
        ->values()
        ->all();
@endphp

@section('content')
<div class="td-wrapper py-4 px-2 px-md-4">
    <div class="container-fluid" style="max-width: 1440px;">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm mb-4">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- HEADER HALAMAN --}}
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1" style="letter-spacing: -0.02em;">Kelola Jadwal Mengajar</h1>
                <p class="text-muted small mb-0">Pilih pengajar dan klik tombol <strong>Isi Jadwal</strong> untuk mengunggah file Excel atau PDF jadwal mengajar.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" id="btnDownloadScheduleTemplate" class="btn bg-white border rounded-3 px-3 py-2 small fw-semibold text-dark">
                    <i class="bi bi-file-earmark-excel text-success me-1"></i> Download Template Excel
                </button>
                @if($schedules->isNotEmpty())
                    <form action="{{ route('schedules.clear') }}" method="POST" onsubmit="return confirm('Kosongkan seluruh jadwal mengajar semua pengajar?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger rounded-3 px-3 py-2 small fw-semibold">
                            <i class="bi bi-trash me-1"></i> Reset Semua Jadwal
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- KARTU DAFTAR PENGAJAR --}}
        <div class="td-card p-4">
            {{-- BARIS FILTER BAHASA & PENCARIAN NAMA PENGAJAR --}}
            <div class="row g-3 align-items-end mb-4 pb-3 border-bottom">
                <div class="col-12 col-md-4">
                    <label for="filterTeacherLanguage" class="form-label small fw-bold text-dark mb-1">
                        <i class="bi bi-translate me-1" style="color: #120D54;"></i> Filter Bahasa Pengajar
                    </label>
                    <select id="filterTeacherLanguage" class="form-select rounded-3 bg-white border fw-medium text-dark">
                        <option value="">Semua Bahasa ({{ count($teachers) }} Pengajar)</option>
                        @foreach($languageOptions as $lang)
                            <option value="{{ $lang }}">{{ ucfirst(strtolower($lang)) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-4">
                    <label for="searchTeacherInput" class="form-label small fw-bold text-dark mb-1">
                        <i class="bi bi-search me-1" style="color: #120D54;"></i> Cari Nama Pengajar
                    </label>
                    <input type="text" id="searchTeacherInput" class="form-control rounded-3 border" style="background-color: #F6F7F9;" placeholder="Ketik nama pengajar...">
                </div>

                <div class="col-12 col-md-4 text-md-end">
                    <span id="teacherListSummaryText" class="badge rounded-pill px-3 py-2 fw-semibold" style="background-color: #EEF0FA; color: #120D54; font-size: 0.78rem;">
                        Menampilkan {{ count($teachers) }} Pengajar
                    </span>
                </div>
            </div>

            {{-- TABEL DAFTAR PENGAJAR --}}
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 td-table">
                    <thead class="small text-muted" style="background-color: #F6F7F9;">
                        <tr>
                            <th class="py-3 ps-3" style="width: 60px;">No</th>
                            <th class="py-3">Nama Pengajar</th>
                            <th class="py-3">Bahasa</th>
                            <th class="py-3">Jadwal Aktif</th>
                            <th class="py-3 text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="teacherListTableBody">
                        @forelse($teachers as $idx => $t)
                            <tr class="td-teacher-row"
                                data-teacher-id="{{ $t['id'] }}"
                                data-teacher-name="{{ strtolower($t['name']) }}"
                                data-language="{{ strtoupper($t['language']) }}">
                                <td class="py-3 ps-3 text-muted fw-semibold">{{ $idx + 1 }}</td>
                                <td class="py-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="td-icon-box" style="width: 38px; height: 38px;">
                                            <i class="bi bi-person-badge"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark">{{ $t['name'] }}</div>
                                            <div class="text-muted" style="font-size: 0.75rem;">{{ $t['email'] }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3">
                                    @if(!empty($t['language']))
                                        <span class="badge rounded-pill px-3 py-1 fw-semibold" style="background-color: #EEF0FA; color: #120D54;">
                                            {{ ucfirst(strtolower($t['language'])) }}
                                        </span>
                                    @else
                                        <span class="badge rounded-pill bg-light text-secondary border px-3 py-1 fw-normal">
                                            Belum diatur
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3">
                                    @if($t['schedules_count'] > 0)
                                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-1 fw-semibold">
                                            <i class="bi bi-calendar-check me-1"></i>{{ $t['schedules_count'] }} Sesi Aktif
                                        </span>
                                    @else
                                        <span class="badge rounded-pill bg-light text-muted border px-3 py-1 fw-normal">
                                            Belum ada jadwal
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 text-end pe-3">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        @if($t['schedules_count'] > 0)
                                            <button type="button"
                                                class="btn btn-sm bg-white border rounded-3 px-3 py-2 fw-semibold text-dark btn-view-teacher-schedule"
                                                data-teacher-id="{{ $t['id'] }}">
                                                <i class="bi bi-eye me-1"></i> Lihat Jadwal
                                            </button>
                                        @endif

                                        <button type="button"
                                            class="btn btn-sm btn-navy rounded-3 px-3 py-2 fw-semibold btn-open-upload-modal"
                                            data-teacher-id="{{ $t['id'] }}"
                                            data-teacher-name="{{ $t['name'] }}"
                                            data-teacher-language="{{ $t['language'] }}">
                                            <i class="bi bi-calendar-plus me-1"></i> Isi Jadwal
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted small">
                                    Belum ada akun dengan role Pengajar di sistem.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

{{-- MODAL 1: ISI JADWAL (UPLOAD EXCEL / PDF KHUSUS PENGAJAR TERPILIH) --}}
<div class="modal fade" id="uploadTeacherScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="td-icon-box">
                        <i class="bi bi-cloud-arrow-up"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark fs-6 mb-0">
                            Isi Jadwal Mengajar — <span id="modalTargetTeacherName" style="color: #120D54;">-</span>
                        </h5>
                        <small class="text-muted">Upload file Excel (.xlsx/.xls/.csv) atau PDF jadwal khusus untuk pengajar ini.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-4">
                <input type="hidden" id="modalTargetTeacherId">

                <div class="row g-3 align-items-center mb-3 p-3 rounded-4 border" style="background-color: #F6F7F9;">
                    <div class="col-12 col-md-6">
                        <label for="modalLanguageSelect" class="form-label small fw-bold text-dark mb-1">
                            Bahasa yang Diajarkan
                        </label>
                        <select id="modalLanguageSelect" class="form-select rounded-3 bg-white border fw-medium text-dark">
                            <option value="">-- Deteksi Otomatis dari File --</option>
                            @foreach($languageOptions as $langItem)
                                <option value="{{ $langItem }}">{{ ucfirst(strtolower($langItem)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-6 d-flex justify-content-md-end pt-md-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="replaceExistingCheck" checked>
                            <label class="form-check-label small fw-semibold text-dark" for="replaceExistingCheck">
                                Timpa jadwal lama pengajar ini
                            </label>
                        </div>
                    </div>
                </div>

                {{-- DROPZONE UPLOAD --}}
                <div id="scheduleDropzone" class="rounded-4 border border-2 border-dashed p-4 text-center" style="background-color: #F6F7F9; cursor: pointer;">
                    <input type="file" id="scheduleExcelInput" accept=".xlsx,.xls,.csv,.pdf,application/pdf" class="d-none">
                    <div class="td-icon-box mx-auto mb-2" style="width: 48px; height: 48px;">
                        <i class="bi bi-file-earmark-spreadsheet fs-4"></i>
                    </div>
                    <div class="fw-bold text-dark small mb-1">Klik untuk memilih file Excel atau PDF jadwal, atau seret ke sini</div>
                    <div class="text-muted" style="font-size: 0.76rem;">Mendukung .XLSX, .XLS, .CSV, dan .PDF — otomatis membaca hari, jam, dan kelas mengajar.</div>
                </div>

                {{-- PREVIEW TABEL HASIL PARSING --}}
                <div id="schedulePreviewCard" class="mt-4 d-none">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold small text-dark">Preview Jadwal Terbaca</span>
                            <span id="schedulePreviewCount" class="badge rounded-pill fw-semibold" style="background-color: #EEF0FA; color: #120D54;">0 Sesi</span>
                        </div>
                        <button type="button" id="btnResetSelectedFile" class="btn btn-sm bg-white border rounded-3 px-2 py-1 small text-muted">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Ganti File
                        </button>
                    </div>
                    <div class="table-responsive border rounded-3" style="max-height: 300px;">
                        <table class="table table-sm table-hover align-middle mb-0 td-table">
                            <thead style="background-color: #F6F7F9; position: sticky; top: 0;">
                                <tr>
                                    <th class="py-2 ps-3">Pengajar</th>
                                    <th class="py-2">Bahasa</th>
                                    <th class="py-2">Hari</th>
                                    <th class="py-2">Jam</th>
                                    <th class="py-2">Kelas / Peserta</th>
                                    <th class="py-2">Masa Aktif</th>
                                </tr>
                            </thead>
                            <tbody id="schedulePreviewBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn bg-white border rounded-3 px-3 py-2 small fw-semibold text-dark" data-bs-dismiss="modal">
                    Batal
                </button>
                <button type="button" id="btnSaveImportedSchedule" data-import-url="{{ route('schedules.import') }}" class="btn btn-navy rounded-3 px-4 py-2 small" disabled>
                    <i class="bi bi-check2-circle me-1"></i> Simpan ke Kalender Pengajar
                </button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL 2: LIHAT & KELOLA JADWAL AKTIF MILIK PENGAJAR --}}
<div class="modal fade" id="viewTeacherScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h5 class="modal-title fw-bold text-dark fs-6 mb-0">
                        Jadwal Aktif — <span id="viewModalTeacherName" style="color: #120D54;">-</span>
                    </h5>
                    <small class="text-muted">Daftar sesi mengajar mingguan yang tersinkron di kalender pengajar.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="table-responsive border rounded-3">
                    <table class="table table-sm table-hover align-middle mb-0 td-table">
                        <thead style="background-color: #F6F7F9;">
                            <tr>
                                <th class="py-2 ps-3">Hari</th>
                                <th class="py-2">Jam</th>
                                <th class="py-2">Bahasa</th>
                                <th class="py-2">Kelas / Peserta</th>
                                <th class="py-2">Masa Aktif</th>
                                <th class="py-2 text-end pe-3">Hapus</th>
                            </tr>
                        </thead>
                        <tbody id="viewModalScheduleBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3 justify-content-between">
                <form id="clearSingleTeacherForm" method="POST" onsubmit="return confirm('Kosongkan semua jadwal milik pengajar ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 px-3 py-2 fw-semibold">
                        <i class="bi bi-trash me-1"></i> Hapus Semua Jadwal Pengajar Ini
                    </button>
                </form>
                <button type="button" class="btn bg-white border rounded-3 px-3 py-2 small fw-semibold text-dark" data-bs-dismiss="modal">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window.SCHEDULE_TEACHERS = {{ \Illuminate\Support\Js::from($teachers) }};
    window.SCHEDULE_DESTROY_URL_TPL = {{ \Illuminate\Support\Js::from(route('schedules.destroy', ['id' => '__ID__'])) }};
    window.SCHEDULE_CLEAR_TEACHER_URL_TPL = {{ \Illuminate\Support\Js::from(url('/schedules/teacher/__TEACHER_ID__')) }};
</script>
<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
@vite('resources/js/schedule-importer.js')
@endsection

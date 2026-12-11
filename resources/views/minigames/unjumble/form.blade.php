@extends('layouts.lms')

@section('title', $isEdit ? 'Edit Set Unjumble' : 'Buat Set Unjumble')

@section('content')
@php
    $rows = old('sentences', $sentences ?? []);
    if (empty($rows)) {
        $rows = [
            ['sentence_text' => '', 'clue_text' => '', 'delimiter' => 'auto'],
            ['sentence_text' => '', 'clue_text' => '', 'delimiter' => 'auto'],
        ];
    }
@endphp

<div class="d-flex align-items-center justify-content-between gap-2 mb-3">
    <div>
        <h4 class="mb-1 fw-bold text-dark">{{ $isEdit ? 'Edit Set Unjumble' : 'Buat Set Unjumble Baru' }}</h4>
        <p class="text-muted small mb-0">Masukkan kalimat target berurutan dari kiri ke kanan (opsional pakai pemisah <code>|</code> untuk frasa kustom).</p>
    </div>
    <a href="{{ route('minigames.unjumble.index', [], false) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger small">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST"
      action="{{ $isEdit ? route('minigames.unjumble.update', $set, false) : route('minigames.unjumble.store', [], false) }}"
      enctype="multipart/form-data"
      class="card border-0 shadow-sm">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="card-body">
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label fw-semibold small">Judul Aktivitas <span class="text-danger">*</span></label>
                <input type="text" name="title" value="{{ old('title', $set->title) }}"
                       class="form-control" placeholder="Contoh: Susun Kalimat Perkenalan Dasar" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Bahasa <span class="text-danger">*</span></label>
                <select name="language" class="form-select" required>
                    <option value="">Pilih Bahasa</option>
                    @foreach ($languages as $lang)
                        <option value="{{ $lang }}" {{ old('language', $set->language) === $lang ? 'selected' : '' }}>
                            {{ $lang }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold small">Level / Sasaran <span class="text-danger">*</span></label>
                <select name="level" class="form-select" required>
                    @foreach ($levels as $key => $label)
                        <option value="{{ $key }}" {{ old('level', $set->level ?? 'general') === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold small">Deskripsi Singkat</label>
                <textarea name="description" rows="2" class="form-control"
                          placeholder="Catatan tata bahasa atau instruksi singkat untuk peserta...">{{ old('description', $set->description) }}</textarea>
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between mb-2">
            <h6 class="fw-bold mb-0">Daftar Kalimat</h6>
            <button type="button" id="addSentenceBtn" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-plus-lg me-1"></i> Tambah Kalimat
            </button>
        </div>

        <div id="sentencesContainer" class="d-flex flex-column gap-3">
            @foreach ($rows as $idx => $row)
                <div class="border rounded-3 p-3 bg-light sentence-row" data-index="{{ $idx }}">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-semibold small text-dark sentence-number">Kalimat #{{ $idx + 1 }}</span>
                        <button type="button" class="btn btn-sm btn-outline-danger remove-sentence-btn">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                    <input type="hidden" name="sentences[{{ $idx }}][id]" value="{{ $row['id'] ?? '' }}">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small mb-1">Kalimat Urutan Benar <span class="text-danger">*</span></label>
                            <input type="text" name="sentences[{{ $idx }}][sentence_text]"
                                   value="{{ $row['sentence_text'] ?? '' }}"
                                   class="form-control form-control-sm"
                                   placeholder="Contoh: Saya belajar bahasa Mandarin" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Petunjuk / Clue</label>
                            <input type="text" name="sentences[{{ $idx }}][clue_text]"
                                   value="{{ $row['clue_text'] ?? '' }}"
                                   class="form-control form-control-sm"
                                   placeholder="Contoh: 我学汉语">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Mode Pemecahan Kata</label>
                            <select name="sentences[{{ $idx }}][delimiter]" class="form-select form-select-sm">
                                <option value="auto" {{ ($row['delimiter'] ?? 'auto') === 'auto' ? 'selected' : '' }}>
                                    Otomatis (Spasi / Karakter)
                                </option>
                                <option value="pipe" {{ ($row['delimiter'] ?? '') === 'pipe' ? 'selected' : '' }}>
                                    Pemisah Tanda | (Frasa)
                                </option>
                            </select>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card-footer bg-white d-flex justify-content-end gap-2 py-3">
        <a href="{{ route('minigames.unjumble.index', [], false) }}" class="btn btn-sm btn-outline-secondary">Batal</a>
        <button type="submit" class="btn btn-sm btn-primary" style="background-color:#0E345A;border-color:#0E345A;color:#ffffff;">
            <i class="bi bi-check2 me-1"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Set Unjumble' }}
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script src="{{ asset('js/unjumble-form.js') }}"></script>
@endpush
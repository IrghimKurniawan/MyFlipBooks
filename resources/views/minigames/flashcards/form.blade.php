@extends('layouts.lms')

@section('title', $isEdit ? 'Edit Deck Flashcard' : 'Buat Deck Flashcard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/flashcard-game.css') }}">
@endpush

@section('content')
    <div class="fc-header-bar">
        <div>
            <h4 class="mb-1 fw-bold text-dark">{{ $isEdit ? 'Edit Deck Flashcard' : 'Buat Deck Flashcard Baru' }}</h4>
            <p class="text-muted small mb-0">
                Mendukung semua bahasa serta gambar ilustrasi di sisi depan kartu (JPG/PNG/WEBP, maks 2MB).
            </p>
        </div>

        <a href="{{ route('minigames.flashcards.index', [], false) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data"
        action="{{ $isEdit ? route('minigames.flashcards.update', $deck, false) : route('minigames.flashcards.store', [], false) }}">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="card mb-4">
            <h6 class="fw-bold mb-3">Informasi Deck</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Judul Deck <span class="text-danger">*</span></label>
                    <input type="text" name="title" value="{{ old('title', $deck->title) }}" class="form-control"
                        placeholder="Contoh: Mandarin Tone Pairs (Nada 1 vs 3 & 3 vs 4)" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Bahasa <span class="text-danger">*</span></label>
                    <select name="language" id="fcLanguageSelect" class="form-select" required>
                        <option value="">-- Pilih Bahasa --</option>
                        @foreach ($languages as $lang)
                            <option value="{{ $lang }}" @selected(old('language', $deck->language) === $lang)>{{$lang }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Kategori Latihan <span class="text-danger">*</span></label>
                    <select name="category" class="form-select" required>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected(old('category', $deck->category) === $key)>{{$label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-semibold">Deskripsi Singkat (Opsional)</label>
                    <input type="text" name="description" value="{{ old('description', $deck->description) }}"
                        class="form-control" placeholder="Catatan tujuan latihan untuk pengajar / peserta...">
                </div>
            </div>
        </div>

        {{-- KEYBOARD AKSARA LAYAR --}}
        @include('partials.virtual-keyboard')

        <div class="card">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Daftar Kartu Flashcard</h6>
                    <small class="text-muted">Isi sisi depan (soal/karakter/gambar) dan sisi belakang (jawaban/penjelasan).</small>
                </div>

                <button type="button" id="fcAddCardBtn" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Kartu
                </button>
            </div>

            <div id="fcCardsContainer">
                @foreach ($cards as $i => $card)
                    @php
                        $existingImg =$card['existing_image'] ?? '';
                    @endphp
                    <div class="fc-repeater-item">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-secondary fc-card-number">Kartu #{{ $i + 1 }}</span>
                            <button type="button" class="btn btn-sm btn-outline-danger fc-remove-card">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </div>

                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Depan - Teks Utama <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="cards[{{ $i }}][front_main]"
                                    value="{{ $card['front_main'] ?? '' }}" class="form-control"
                                    placeholder="Contoh: 妈 vs 马  atau  桌子" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Depan - Pelafalan / Pinyin (Opsional)</label>
                                <input type="text" name="cards[{{ $i }}][front_sub]"
                                    value="{{ $card['front_sub'] ?? '' }}" class="form-control"
                                    placeholder="Contoh: mā vs mǎ  atau  zhuōzi">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Depan - Gambar Kartu (Opsional)</label>
                                <input type="file" name="cards[{{ $i }}][image]"
                                    accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                                <input type="hidden" name="cards[{{ $i }}][existing_image]" value="{{ $existingImg }}">

                                @if ($existingImg)
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($existingImg) }}"
                                            alt="Preview" class="fc-form-thumb">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" value="1"
                                                name="cards[{{ $i }}][remove_image]" id="removeImg{{ $i }}">
                                            <label class="form-check-label small text-danger" for="removeImg{{ $i }}">
                                                Hapus gambar
                                            </label>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Belakang - Jawaban Inti <span
                                        class="text-danger">*</span></label>
                                <input type="text" name="cards[{{ $i }}][back_title]"
                                    value="{{ $card['back_title'] ?? '' }}" class="form-control"
                                    placeholder="Contoh: Meja / Nada ke-1 vs Nada ke-3" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Belakang - Penjelasan / Perbedaan</label>
                                <input type="text" name="cards[{{ $i }}][back_detail]"
                                    value="{{ $card['back_detail'] ?? '' }}" class="form-control"
                                    placeholder="Contoh: Kata benda (klasifier: 张)">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Belakang - Contoh Frasa / Kalimat</label>
                                <input type="text" name="cards[{{ $i }}][back_example]"
                                    value="{{ $card['back_example'] ?? '' }}" class="form-control"
                                    placeholder="Contoh: 一张桌子 (yì zhāng zhuōzi)">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex justify-content-end gap-2 mt-3">
                <a href="{{ route('minigames.flashcards.index', [], false) }}" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn fc-btn-primary px-4">
                    <i class="bi bi-save me-1"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Deck' }}
                </button>
            </div>
        </div>
    </form>

    <template id="fcCardTemplate">
        <div class="fc-repeater-item">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-secondary fc-card-number">Kartu Baru</span>
                <button type="button" class="btn btn-sm btn-outline-danger fc-remove-card">
                    <i class="bi bi-trash"></i> Hapus
                </button>
            </div>

            <div class="row g-2">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Depan - Teks Utama <span class="text-danger">*</span></label>
                    <input type="text" name="cards[__INDEX__][front_main]" class="form-control"
                        placeholder="Contoh: 椅子  atau  买 vs 卖" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Depan - Pelafalan / Pinyin (Opsional)</label>
                    <input type="text" name="cards[__INDEX__][front_sub]" class="form-control"
                        placeholder="Contoh: yǐzi  atau  mǎi vs mài">
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Depan - Gambar Kartu (Opsional)</label>
                    <input type="file" name="cards[__INDEX__][image]" accept="image/png,image/jpeg,image/webp"
                        class="form-control form-control-sm">
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Belakang - Jawaban Inti <span
                            class="text-danger">*</span></label>
                    <input type="text" name="cards[__INDEX__][back_title
" class="form-control"
                        placeholder="Contoh: Kursi / Nada ke-3 vs Nada ke-4" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Belakang - Penjelasan / Perbedaan</label>
                    <input type="text" name="cards[__INDEX__][back_detail]" class="form-control"
                        placeholder="Contoh: Kata benda (klasifier: 把)">
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Belakang - Contoh Frasa / Kalimat</label>
                    <input type="text" name="cards[__INDEX__][back_example]" class="form-control"
                        placeholder="Contoh: 一把椅子 (yì bǎ yǐzi)">
                </div>
            </div>
        </div>
    </template>
@endsection

@push('scripts')
    @vite('resources/js/flashcard-game.js')
@endpush

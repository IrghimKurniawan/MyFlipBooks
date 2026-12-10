@extends('layouts.lms')

@section('title', $isEdit ? 'Edit Set Match Up' : 'Buat Set Match Up')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/flashcard-game.css') }}">
@endpush

@section('content')
    @php
        $pairRows = old('pairs', $pairs ?? []);
        if (empty($pairRows)) {
            $pairRows = [
                ['left_text' => '', 'left_subtext' => '', 'right_text' => '', 'right_subtext' => ''],
                ['left_text' => '', 'left_subtext' => '', 'right_text' => '', 'right_subtext' => ''],
            ];
        }
    @endphp

    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="mb-1 fw-bold">{{ $isEdit ? 'Edit Set Match Up' : 'Buat Set Match Up Baru' }}</h4>
            <p class="text-muted small mb-0">
                Pasangan bisa berupa Tanya-Jawab, Pola Kalimat, Pecahan Kalimat, Partikel, atau Kosakata bergambar untuk Kids.
            </p>
        </div>

        <a href="{{ route('minigames.match-up.index', [], false) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Kembali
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
        action="{{ $isEdit ? route('minigames.match-up.update', $set, false) : route('minigames.match-up.store', [], false) }}">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="card mb-3">
            <h6 class="fw-bold mb-3">Informasi Set Match Up</h6>

            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Judul Set <span class="text-danger">*</span></label>
                    <input type="text" name="title" value="{{ old('title', $set->title) }}" class="form-control"
                        placeholder="Contoh: Tanya Jawab & Pola Kalimat (Kids)" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Bahasa <span class="text-danger">*</span></label>
                    <select name="language" class="form-select" required>
                        <option value="">-- Pilih Bahasa --</option>
                        @foreach ($languages as $lang)
                            <option value="{{ $lang }}" @selected(old('language', $set->language) === $lang)>
                                {{ $lang }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Tipe Pasangan <span class="text-danger">*</span></label>
                    <select name="topic_type" id="muTopicTypeSelect" class="form-select" required>
                        @foreach ($topicTypes as $key => $label)
                            <option value="{{ $key }}" @selected(old('topic_type', $set->topic_type) === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Target Peserta <span class="text-danger">*</span></label>
                    <select name="audience_level" class="form-select" required>
                        @foreach ($audienceLevels as $key => $label)
                            <option value="{{ $key }}" @selected(old('audience_level', $set->audience_level) === $key)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Catatan Singkat (Opsional)</label>
                    <input type="text" name="description" value="{{ old('description', $set->description) }}"
                        class="form-control" placeholder="Contoh: Jodohkan pertanyaan dengan jawaban atau pola kalimat">
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="muIsActive"
                            @checked(old('is_active', $set->is_active ?? true))>
                        <label class="form-check-label small fw-semibold" for="muIsActive">Aktif</label>
                    </div>
                </div>
            </div>

            <div class="mt-3">
                @include('partials.virtual-keyboard')
            </div>
        </div>

        <div class="card mb-3">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Daftar Pasangan (Kiri &harr; Kanan)</h6>
                    <div class="small text-muted" id="muTopicHint">
                        Kiri: <code>你叫什么名字？</code> &rarr; Kanan: <code>我叫……</code>
                    </div>
                </div>
                <button type="button" id="muAddPairBtn" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg"></i> Tambah Pasangan
                </button>
            </div>

            <div id="muPairsContainer">
                @foreach ($pairRows as $i => $pair)
                    <div class="border rounded p-3 mb-3 bg-light mu-pair-item" data-pair-index="{{ $i }}">
                        @if (!empty($pair['id']))
                            <input type="hidden" name="pairs[{{ $i }}][id]" value="{{ $pair['id'] }}">
                        @endif

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-secondary mu-pair-number">Pasangan #{{ $i + 1 }}</span>
                            <button type="button" class="btn btn-sm btn-outline-danger mu-remove-pair">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </div>

                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Kiri - Teks Utama <span class="text-danger">*</span></label>
                                <input type="text" name="pairs[{{ $i }}][left_text]"
                                    value="{{ $pair['left_text'] ?? '' }}" class="form-control"
                                    placeholder="Contoh: 你叫什么名字？ / 想 + [Kata Kerja] / 我喜欢 / 吗" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Kanan - Teks Utama <span class="text-danger">*</span></label>
                                <input type="text" name="pairs[{{ $i }}][right_text]"
                                    value="{{ $pair['right_text'] ?? '' }}" class="form-control"
                                    placeholder="Contoh: 我叫…… / Menyatakan keinginan / 喝咖啡和茶。" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Kiri - Pinyin / Catatan (Opsional)</label>
                                <input type="text" name="pairs[{{ $i }}][left_subtext]"
                                    value="{{ $pair['left_subtext'] ?? '' }}" class="form-control form-control-sm"
                                    placeholder="Contoh: nǐ jiào shénme míngzi?">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Kanan - Pinyin / Catatan (Opsional)</label>
                                <input type="text" name="pairs[{{ $i }}][right_subtext]"
                                    value="{{ $pair['right_subtext'] ?? '' }}" class="form-control form-control-sm"
                                    placeholder="Contoh: wǒ jiào ...">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Kiri - Gambar Kids (Opsional, maks 2MB)</label>
                                <input type="file" name="pairs[{{ $i }}][left_image]"
                                    accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                                @if (!empty($pair['left_image_url']))
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <img src="{{ $pair['left_image_url'] }}" alt=""
                                            style="height:56px;object-fit:contain;border-radius:6px;background:#fff;padding:2px;border:1px solid #ddd;">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox"
                                                name="pairs[{{ $i }}][remove_left_image]" value="1"
                                                id="rmLeft_{{ $i }}">
                                            <label class="form-check-label small text-danger"
                                                for="rmLeft_{{ $i }}">Hapus gambar</label>
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Kanan - Gambar Kids (Opsional, maks 2MB)</label>
                                <input type="file" name="pairs[{{ $i }}][right_image]"
                                    accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                                @if (!empty($pair['right_image_url']))
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <img src="{{ $pair['right_image_url'] }}" alt=""
                                            style="height:56px;object-fit:contain;border-radius:6px;background:#fff;padding:2px;border:1px solid #ddd;">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox"
                                                name="pairs[{{ $i }}][remove_right_image]" value="1"
                                                id="rmRight_{{ $i }}">
                                            <label class="form-check-label small text-danger"
                                                for="rmRight_{{ $i }}">Hapus gambar</label>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <template id="muPairTemplate">
            <div class="border rounded p-3 mb-3 bg-light mu-pair-item" data-pair-index="__INDEX__">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-secondary mu-pair-number">Pasangan Baru</span>
                    <button type="button" class="btn btn-sm btn-outline-danger mu-remove-pair">
                        <i class="bi bi-trash"></i> Hapus
                    </button>
                </div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kiri - Teks Utama <span class="text-danger">*</span></label>
                        <input type="text" name="pairs[__INDEX__][left_text]" class="form-control"
                            placeholder="Contoh: 你是哪国人？ / 想 + [Kata Kerja] / 我喜欢 / 吗" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kanan - Teks Utama <span class="text-danger">*</span></label>
                        <input type="text" name="pairs[__INDEX__][right_text]" class="form-control"
                            placeholder="Contoh: 我是印尼人。 / Menyatakan keinginan / 喝咖啡和茶。" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kiri - Pinyin / Catatan (Opsional)</label>
                        <input type="text" name="pairs[__INDEX__][left_subtext]" class="form-control form-control-sm"
                            placeholder="Contoh: nǐ shì nǎ guó rén?">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kanan - Pinyin / Catatan (Opsional)</label>
                        <input type="text" name="pairs[__INDEX__][right_subtext]" class="form-control form-control-sm"
                            placeholder="Contoh: wǒ shì Yìnní rén.">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kiri - Gambar Kids (Opsional, maks 2MB)</label>
                        <input type="file" name="pairs[__INDEX__][left_image]"
                            accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kanan - Gambar Kids (Opsional, maks 2MB)</label>
                        <input type="file" name="pairs[__INDEX__][right_image]"
                            accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm">
                    </div>
                </div>
            </div>
        </template>

        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('minigames.match-up.index', [], false) }}" class="btn btn-light border">Batal</a>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Set Match Up' }}
            </button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.getElementById('muPairsContainer');
            const template = document.getElementById('muPairTemplate');
            const addBtn = document.getElementById('muAddPairBtn');
            const topicSelect = document.getElementById('muTopicTypeSelect');
            const topicHint = document.getElementById('muTopicHint');

            const hints = {
                qa_pair: 'Kiri: <code>你叫什么名字？</code> &rarr; Kanan: <code>我叫……</code>',
                sentence_pattern: 'Kiri: <code>想 + [Kata Kerja]</code> &rarr; Kanan: <code>Menyatakan keinginan / mau melakukan sesuatu</code>',
                sentence_split: 'Kiri: <code>我喜欢</code> &rarr; Kanan: <code>喝咖啡和茶。</code>',
                particle: 'Kiri: <code>吗</code> &rarr; Kanan: <code>Partikel tanya: 你是老师吗？</code>',
                vocab: 'Kiri: <code>苹果 (píngguǒ)</code> + gambar &rarr; Kanan: <code>Apel</code>'
            };

            function updateHint() {
                if (!topicSelect || !topicHint) return;
                topicHint.innerHTML = hints[topicSelect.value] || hints.qa_pair;
            }

            function reindexPairs() {
                const items = container.querySelectorAll('.mu-pair-item');
                items.forEach((item, idx) => {
                    item.setAttribute('data-pair-index', idx);
                    const badge = item.querySelector('.mu-pair-number');
                    if (badge) badge.textContent = 'Pasangan #' + (idx + 1);

                    item.querySelectorAll('input, select, textarea, label').forEach((el) => {
                        if (el.name) el.name = el.name.replace(/pairs\[\d+\]/, `pairs[${idx}]`);
                        if (el.id) el.id = el.id.replace(/_\d+$/, `_${idx}`);
                        if (el.htmlFor) el.htmlFor = el.htmlFor.replace(/_\d+$/, `_${idx}`);
                    });
                });
            }

            addBtn?.addEventListener('click', function() {
                const nextIndex = container.querySelectorAll('.mu-pair-item').length;
                const html = template.innerHTML.replace(/__INDEX__/g, nextIndex);
                container.insertAdjacentHTML('beforeend', html);
                reindexPairs();
            });

            container?.addEventListener('click', function(e) {
                const btn = e.target.closest('.mu-remove-pair');
                if (!btn) return;
                if (container.querySelectorAll('.mu-pair-item').length <= 2) {
                    alert('Minimal 2 pasangan Match Up.');
                    return;
                }
                btn.closest('.mu-pair-item')?.remove();
                reindexPairs();
            });

            topicSelect?.addEventListener('change', updateHint);
            updateHint();
            reindexPairs();
        });
    </script>
@endpush

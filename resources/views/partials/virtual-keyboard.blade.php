@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/virtual-keyboard.css') }}">
    @endpush

    {{-- Bar Tombol Pemicu Keyboard Aksara --}}
    <div class="vk-trigger-bar">
        <div class="small text-dark">
            <i class="bi bi-keyboard-fill text-primary me-1"></i>
            <strong>Multilingual Keyboard :</strong> Ketik Hanzi Mandarin, Hiragana/Katakana, Hangul Korea, Arab, & Rusia langsung pakai klik mouse.
        </div>
        <button type="button" id="vkToggleOskBtn" class="btn btn-sm vk-btn-primary">
            <i class="bi bi-keyboard me-1"></i> Buka Keyboard 
        </button>
    </div>

    {{-- Floating On-Screen Keyboard --}}
    <div class="vk-osk-dock d-none" id="vkOskDock">
        <div class="vk-osk-header">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="fw-bold small text-white"><i class="bi bi-keyboard me-1"></i> Keyboard Aksara</span>
                <select id="vkImeLayoutSelect" class="form-select form-select-sm w-auto">
                    <option value="mandarin">Mandarin (Pinyin → Hanzi)</option>
                    <option value="pinyin_tone">Mandarin (Tanda Nada ā á ǎ à)</option>
                    <option value="hiragana">Jepang (Hiragana)</option>
                    <option value="katakana">Jepang (Katakana)</option>
                    <option value="hangul">Korea (Hangul)</option>
                    <option value="arab">Arab (Hijaiyah & Harakat)</option>
                    <option value="rusia">Rusia (Sirilik)</option>
                    <option value="europe">Eropa (Jerman / Prancis / Spanyol)</option>
                </select>
            </div>

            <div class="d-flex align-items-center gap-2">
                <span class="small text-light d-none d-md-inline" id="vkOskTargetLabel">Target: Klik kolom teks</span>
                <button type="button" id="vkOskCloseBtn" class="btn btn-sm btn-outline-light" title="Tutup Keyboard">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        {{-- Bar Kandidat Hanzi (Mandarin Pinyin -> Hanzi) --}}
        <div class="vk-osk-pinyin-bar d-none" id="vkOskPinyinBar">
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary">Pinyin:</span>
                <span class="fw-bold font-monospace text-dark" id="vkOskPinyinBuffer">_</span>
                <button type="button" id="vkOskClearBuffer" class="btn btn-sm btn-outline-secondary py-0 px-2 small">
                    Clear
                </button>
                <span class="small text-muted ms-auto">Klik huruf Pinyin di bawah lalu pilih karakter Hanzi:</span>
            </div>
            <div class="vk-osk-candidates" id="vkOskCandidates"></div>
        </div>

        {{-- Tombol Keyboard Layar --}}
        <div class="vk-osk-body" id="vkImeKeys"></div>
    </div>

    @push('scripts')
        @vite('resources/js/virtual-keyboard.js')
    @endpush
@endonce

<div class="tab-pane fade {{ $activePanel === 'share' ? 'show active' : '' }}" id="studioShare" role="tabpanel">

    <div class="panel-heading">

        <h6>Share & Embed</h6>

        <p>Manage access to your flipbook.</p>

    </div>

    @php

        $shareUrl = $book->share_enabled && $book->share_token ? route('share.show', $book->share_token) : null;

        $embedCode = $shareUrl
            ? '<iframe src="' .
                e($shareUrl) .
                '" width="100%" height="650"
    style="border:0;" allowfullscreen loading="lazy"></iframe>'
            : '';

    @endphp


    {{-- ==========================
        SHARE LINK STATUS
    ========================== --}}

    <div class="share-status-box">

        <form action="{{ route('books.share.update', $book) }}" method="POST">

            @csrf
            @method('PATCH')

            <input type="hidden" name="share_action" value="{{ $book->share_enabled ? 'disable' : 'enable' }}">

            <div class="d-flex align-items-center
                        justify-content-between gap-2">

                <strong class="small">

                    Enable Share Link

                </strong>

                <div class="form-check form-switch">

                    <input type="checkbox" class="form-check-input" aria-label="Enable Share Link"
                        onchange="this.form.submit()" @checked($book->share_enabled)>

                </div>

            </div>

        </form>

        <div class="mt-3">

            @if ($book->share_enabled)
                <span class="small text-success">

                    <i class="bi bi-check-circle-fill me-1"></i>

                    Link is active

                </span>

                <p class="text-muted small mt-2 mb-0">

                    Siapa pun yang memiliki link dan dapat
                    mengakses server bisa membuka buku ini.

                </p>
            @else
                <span class="small text-secondary">

                    <i class="bi bi-lock-fill me-1"></i>

                    Link is disabled

                </span>

                <p class="text-muted small mt-2 mb-0">

                    Buku tidak dapat diakses melalui share link.

                </p>
            @endif

        </div>

    </div>

    @error('share_action')
        <div class="text-danger small mt-2">
            {{ $message }}
        </div>
    @enderror


    {{-- ==========================
        SHARE URL
    ========================== --}}

    @if ($shareUrl)
        <hr class="my-4">

        <div class="mb-3">

            <label class="form-label fw-semibold">

                <i class="bi bi-link-45deg me-1"></i>

                Share Link

            </label>

            <input type="text" id="bookShareUrl" class="form-control form-control-sm" value="{{ $shareUrl }}"
                readonly>

            <div class="d-grid gap-2 mt-3">

                <button type="button" class="btn btn-primary btn-sm share-copy-btn" data-copy-target="bookShareUrl">

                    <i class="bi bi-copy me-1"></i>

                    Copy Link

                </button>

                <a href="{{ $shareUrl }}" target="_blank" rel="noopener noreferrer"
                    class="btn btn-outline-secondary btn-sm">

                    <i class="bi bi-box-arrow-up-right me-1"></i>

                    Open Shared Book

                </a>

            </div>

        </div>


        {{-- ==========================
            EMBED CODE
        ========================== --}}

        <hr class="my-4">

        <div class="mb-3">

            <label class="form-label fw-semibold">

                <i class="bi bi-code-slash me-1"></i>

                Embed Code

            </label>

            <p class="text-muted small">

                Gunakan kode iframe untuk menampilkan
                flipbook di halaman website kantor.

            </p>

            <textarea id="bookEmbedCode" class="form-control share-embed-code" rows="6" readonly>{{ $embedCode }}</textarea>

            <button type="button" class="btn btn-outline-primary btn-sm w-100 mt-3 share-copy-btn"
                data-copy-target="bookEmbedCode">

                <i class="bi bi-copy me-1"></i>

                Copy Embed Code

            </button>

        </div>


        <div id="shareCopyStatus" class="small mt-2" aria-live="polite">
        </div>


        {{-- ==========================
            ACCESS SETTINGS
        ========================== --}}

        <hr class="my-4">

        <h6 class="fw-bold mb-3">

            Access Settings

        </h6>

        <div class="share-access-list">

            <div class="share-access-item">

                <i class="bi bi-shield-lock"></i>

                <div class="flex-grow-1">

                    <strong>Password Protection</strong>

                    <small>

                        {{ $book->password ? 'Password required' : 'No password required' }}

                    </small>

                </div>

                <i
                    class="bi {{ $book->password ? 'bi-check-circle-fill text-success' : 'bi-dash-circle text-secondary' }}"></i>

            </div>

            <div class="share-access-item">

                <i class="bi bi-download"></i>

                <div class="flex-grow-1">

                    <strong>Allow Download</strong>

                    <small>

                        {{ $book->allow_download ? 'Download enabled' : 'Download disabled' }}

                    </small>

                </div>

                <i
                    class="bi {{ $book->allow_download ? 'bi-check-circle-fill text-success' : 'bi-dash-circle text-secondary' }}"></i>

            </div>

        </div>

        <p class="text-muted small mt-3">

            Ubah pengaturan password dan download melalui
            menu Security dan Download.

        </p>


        {{-- ==========================
            REGENERATE SHARE LINK
        ========================== --}}

        <hr class="my-4">

        <form action="{{ route('books.share.update', $book) }}" method="POST"
            onsubmit="return confirm('Generate link baru? Link lama akan berhenti berfungsi.')">

            @csrf

            @method('PATCH')

            <input type="hidden" name="share_action" value="regenerate">

            <button type="submit" class="btn btn-outline-danger btn-sm w-100">

                <i class="bi bi-arrow-repeat me-1"></i>

                Regenerate Link

            </button>

        </form>

        <small class="text-muted d-block mt-2">

            Link dan embed code lama tidak akan berlaku
            setelah link baru dibuat.

        </small>
    @else
        <div class="share-empty mt-4">

            <i class="bi bi-share"></i>

            <h6>Sharing Disabled</h6>

            <p>

                Aktifkan Share Link untuk mulai membagikan
                buku kepada pengguna lain.

            </p>

        </div>
    @endif

</div>


<script>
    document.addEventListener('click', async function(event) {

        const button = event.target.closest('.share-copy-btn');

        if (!button) return;

        const input = document.getElementById(
            button.dataset.copyTarget
        );

        const status = document.getElementById(
            'shareCopyStatus'
        );

        if (!input) return;

        let copied = false;

        try {

            if (navigator.clipboard && window.isSecureContext) {

                await navigator.clipboard.writeText(input.value);

                copied = true;

            }

        } catch (error) {

            console.warn('Clipboard API unavailable:', error);

        }

        if (!copied) {

            input.focus();

            input.select();

            input.setSelectionRange(0, input.value.length);

            try {

                copied = document.execCommand('copy');

            } catch (error) {

                copied = false;

            }

        }

        if (status) {

            status.textContent = copied ?
                'Berhasil disalin ke clipboard.' :
                'Tekan Ctrl + C untuk menyalin teks.';

            status.className = copied ?
                'small mt-2 text-success' :
                'small mt-2 text-warning';

        }

    });
</script>

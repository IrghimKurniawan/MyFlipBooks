<div class="tab-content">

    {{-- ==========================
         GENERAL SETTINGS
    =========================== --}}
    <div class="tab-pane fade {{ $activePanel === 'general' ? 'show active' : '' }}" id="studioGeneral" role="tabpanel">

        <div class="panel-heading">

            <h6>General Settings</h6>

            <p>Manage your book information.</p>

        </div>

        <form action="{{ route('books.update', $book) }}" method="POST">

            @csrf
            @method('PUT')

            {{-- TITLE --}}
            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Book Title
                </label>

                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                    value="{{ old('title', $book->title) }}" maxlength="255" required>

                @error('title')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror

            </div>

            {{-- FOLDER --}}
            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Folder
                </label>

                <select name="folder_id" class="form-select">

                    <option value="">
                        Tanpa Folder
                    </option>

                    @foreach ($folders as $folder)
                        <option value="{{ $folder->id }}"
                            {{ old('folder_id', $book->folder_id) == $folder->id ? 'selected' : '' }}>

                            {{ $folder->name }}

                        </option>
                    @endforeach

                </select>

                @error('folder_id')
                    <small class="text-danger">
                        {{ $message }}
                    </small>
                @enderror

            </div>

            {{-- DESCRIPTION --}}
            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Description
                </label>

                <textarea name="description" class="form-control" rows="5" maxlength="1000">{{ old('description', $book->description) }}</textarea>

                @error('description')
                    <small class="text-danger">
                        {{ $message }}
                    </small>
                @enderror

            </div>

            <button type="submit" class="btn btn-primary w-100">

                <i class="bi bi-save me-1"></i>
                Save Changes

            </button>

        </form>

        {{-- BOOK INFORMATION --}}
        <div class="book-information mt-4">

            <h6>Book Information</h6>

            <div class="info-row">

                <span>Total Pages</span>

                <strong>
                    {{ $book->total_pages ?: '-' }}
                </strong>

            </div>

            <div class="info-row">

                <span>File Size</span>

                <strong>
                    {{ number_format($book->file_size / 1048576, 2) }} MB
                </strong>

            </div>

            <div class="info-row">

                <span>Visibility</span>

                <strong>
                    {{ ucfirst($book->visibility ?? 'private') }}
                </strong>

            </div>

        </div>

    </div>


    {{-- ==========================
         SECURITY SETTINGS
    =========================== --}}
    <div class="tab-pane fade {{ $activePanel === 'security' ? 'show active' : '' }}" id="studioSecurity"
        role="tabpanel">

        <div class="panel-heading">

            <h6>Book Security</h6>

            <p>Protect your flipbook with a password.</p>

        </div>

        <div class="security-status mb-4">

            @if ($book->password)
                <i class="bi bi-shield-check text-success fs-4"></i>

                <div>

                    <strong>Protected</strong>

                    <small>
                        Password protection is enabled.
                    </small>

                </div>
            @else
                <i class="bi bi-shield text-secondary fs-4"></i>

                <div>

                    <strong>Unprotected</strong>

                    <small>
                        No password is configured.
                    </small>

                </div>
            @endif

        </div>

        {{-- PASSWORD FORM --}}
        <form action="{{ route('books.password.update', $book) }}" method="POST">

            @csrf
            @method('PUT')

            <div class="mb-3">

                <label class="form-label fw-semibold">

                    {{ $book->password ? 'New Password' : 'Book Password' }}

                </label>

                <div class="input-group">

                    <input type="password" name="password" id="studioPassword" class="form-control"
                        placeholder="Min. 6 characters" minlength="6" maxlength="64" autocomplete="new-password"
                        required>

                    <button type="button" class="btn btn-outline-secondary" aria-label="Show or hide password"
                        onclick="toggleStudioPassword('studioPassword', this)">

                        <i class="bi bi-eye"></i>

                    </button>

                </div>

                @error('password')
                    <small class="text-danger">
                        {{ $message }}
                    </small>
                @enderror

            </div>

            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Confirm Password
                </label>

                <input type="password" name="password_confirmation" class="form-control" placeholder="Confirm password"
                    minlength="6" maxlength="64" autocomplete="new-password" required>

            </div>

            <button type="submit" class="btn btn-primary w-100">

                <i class="bi bi-shield-check me-1"></i>

                {{ $book->password ? 'Change Password' : 'Set Password' }}

            </button>

        </form>

        {{-- REMOVE PASSWORD --}}
        @if ($book->password)
            <hr class="my-4">

            <h6 class="text-danger">
                Remove Protection
            </h6>

            <p class="small text-muted">

                Hapus password agar buku dapat dibuka
                tanpa memasukkan password.

            </p>

            <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal"
                data-bs-target="#studioRemovePassword">

                <i class="bi bi-unlock me-1"></i>
                Remove Password

            </button>
        @endif

    </div>


    {{-- ==========================
         DOWNLOAD SETTINGS
    =========================== --}}
    <div class="tab-pane fade {{ $activePanel === 'download' ? 'show active' : '' }}" id="studioDownload"
        role="tabpanel">

        <div class="panel-heading">

            <h6>Download Settings</h6>

            <p>Manage PDF download permissions.</p>

        </div>

        <form action="{{ route('books.download.settings', $book) }}" method="POST">

            @csrf
            @method('PATCH')

            <div class="download-setting-box">

                <div class="d-flex justify-content-between
                            align-items-center gap-2">

                    <strong>Allow Download</strong>

                    <input type="hidden" name="allow_download" value="0">

                    <div class="form-check form-switch">

                        <input type="checkbox" class="form-check-input" name="allow_download" id="studioAllowDownload"
                            value="1" aria-label="Allow Download" {{ $book->allow_download ? 'checked' : '' }}>

                    </div>

                </div>

                <small class="text-muted">

                    Izinkan pengguna yang memiliki akses
                    untuk mengunduh file PDF asli.

                </small>

            </div>

            @error('allow_download')
                <small class="text-danger">
                    {{ $message }}
                </small>
            @enderror

            <button type="submit" class="btn btn-primary w-100 mt-3">

                <i class="bi bi-save me-1"></i>
                Save Settings

            </button>

        </form>

        @if ($book->allow_download && $isUnlocked)
            <a href="{{ route('books.download', $book) }}" class="btn btn-outline-primary w-100 mt-3">

                <i class="bi bi-download me-1"></i>
                Download PDF

            </a>
        @endif

    </div>
    @include('books.partials.audio_settings')

    @include('books.partials.video-settings')

    @include('books.partials.share-settings')

</div>


{{-- ==========================
     REMOVE PASSWORD MODAL
=========================== --}}
@if ($book->password)
    <div class="modal fade" id="studioRemovePassword" tabindex="-1" aria-labelledby="studioRemovePasswordTitle"
        aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content studio-modal">

                <div class="modal-header border-0 pb-0">

                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                    </button>

                </div>

                <div class="modal-body text-center p-4">

                    <div class="remove-icon">

                        <i class="bi bi-unlock"></i>

                    </div>

                    <h4 class="fw-bold mt-3" id="studioRemovePasswordTitle">

                        Remove Password?

                    </h4>

                    <p class="text-muted">

                        Perlindungan password untuk buku
                        <strong>{{ $book->title }}</strong>
                        akan dihapus.

                    </p>

                    <div class="d-flex gap-2 mt-4">

                        <button type="button" class="btn btn-light flex-fill" data-bs-dismiss="modal">

                            Cancel

                        </button>

                        <form action="{{ route('books.password.remove', $book) }}" method="POST" class="flex-fill">

                            @csrf
                            @method('DELETE')

                            <button type="submit" class="btn btn-danger w-100">

                                Remove Password

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>
@endif


@push('scripts')
    <script>
        function toggleStudioPassword(id, button) {

            const input = document.getElementById(id);
            const icon = button.querySelector('i');

            const show = input.type === 'password';

            input.type = show ? 'text' : 'password';

            icon.className = show ?
                'bi bi-eye-slash' :
                'bi bi-eye';

        }
    </script>
@endpush

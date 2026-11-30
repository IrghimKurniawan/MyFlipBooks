@extends('layouts.main')

@section('title', 'Edit Book - MyFlipbook')

@section('content')

    <div class="container-fluid py-4">

        {{-- PAGE HEADER --}}
        <div class="mb-4">

            <a href="{{ route('books.index') }}" class="text-decoration-none text-muted">

                <i class="bi bi-arrow-left"></i>
                Kembali ke My Books

            </a>

            <h3 class="fw-bold mt-3">Edit Book</h3>

            <p class="text-secondary">
                Perbarui informasi buku.
            </p>

        </div>

        {{-- SUCCESS MESSAGE --}}
        @if (session('success'))
            <div class="alert alert-success" style="max-width: 800px;">

                <i class="bi bi-check-circle me-1"></i>

                {{ session('success') }}

            </div>
        @endif

        {{-- EDIT BOOK --}}
        <div class="card main-card p-4" style="max-width: 800px;">

            <form action="{{ route('books.update', $book) }}" method="POST">

                @csrf
                @method('PUT')

                {{-- JUDUL --}}
                <div class="mb-3">

                    <label class="form-label fw-semibold">
                        Judul Buku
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

                        <i class="bi bi-folder me-1"></i>
                        Folder Buku

                    </label>

                    <select name="folder_id" class="form-select @error('folder_id') is-invalid @enderror">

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
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                    <small class="text-muted">
                        Pilih folder untuk mengatur lokasi buku.
                    </small>

                </div>

                {{-- DESKRIPSI --}}
                <div class="mb-4">

                    <label class="form-label fw-semibold">
                        Deskripsi
                    </label>

                    <textarea name="description" rows="4" maxlength="1000"
                        class="form-control @error('description') is-invalid @enderror">{{ old('description', $book->description) }}</textarea>

                    @error('description')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

                {{-- ACTION --}}
                <div class="d-flex justify-content-end gap-2">

                    <a href="{{ route('books.index') }}" class="btn btn-light">

                        Batal

                    </a>

                    <button type="submit" class="btn btn-primary">

                        <i class="bi bi-save me-1"></i>
                        Simpan Perubahan

                    </button>

                </div>

            </form>

        </div>


        {{-- BOOK SECURITY SETTINGS --}}
        <div class="card main-card border-0 shadow-sm mt-4" style="max-width: 800px;">

            {{-- SECURITY HEADER --}}
            <div class="card-header bg-white py-3">

                <h5 class="mb-1 fw-semibold">

                    <i class="bi bi-shield-lock text-primary me-2"></i>

                    Book Security

                </h5>

                <small class="text-muted">
                    Atur keamanan akses buku.
                </small>

            </div>

            <div class="card-body p-4">

                {{-- PASSWORD STATUS --}}
                <div class="d-flex align-items-center justify-content-between mb-4">

                    <div>

                        <strong>Password Protection</strong>

                        <div class="text-muted small">
                            Status keamanan buku
                        </div>

                    </div>

                    @if ($book->password)
                        <span class="badge bg-success">

                            <i class="bi bi-lock-fill me-1"></i>
                            Protected

                        </span>
                    @else
                        <span class="badge bg-secondary">

                            <i class="bi bi-unlock me-1"></i>
                            Unprotected

                        </span>
                    @endif

                </div>

                {{-- SET / CHANGE PASSWORD --}}
                <form action="{{ route('books.password.update', $book) }}" method="POST">

                    @csrf
                    @method('PUT')

                    {{-- PASSWORD --}}
                    <div class="mb-3">

                        <label for="bookPassword" class="form-label fw-semibold">

                            {{ $book->password ? 'New Password' : 'Book Password' }}

                        </label>

                        <div class="input-group">

                            <input type="password" name="password" id="bookPassword"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Minimal 6 karakter" autocomplete="new-password" minlength="6" maxlength="64"
                                required>

                            <button type="button" class="btn btn-outline-secondary"
                                onclick="toggleBookPassword('bookPassword', 'passwordIcon')"
                                aria-label="Tampilkan atau sembunyikan password">

                                <i class="bi bi-eye" id="passwordIcon"></i>

                            </button>

                        </div>

                        @error('password')
                            <small class="text-danger">
                                {{ $message }}
                            </small>
                        @enderror

                        <small class="text-muted d-block mt-1">
                            Gunakan password yang sulit ditebak.
                        </small>

                    </div>

                    {{-- CONFIRM PASSWORD --}}
                    <div class="mb-4">

                        <label for="passwordConfirmation" class="form-label fw-semibold">

                            Confirm Password

                        </label>

                        <div class="input-group">

                            <input type="password" name="password_confirmation" id="passwordConfirmation"
                                class="form-control" placeholder="Ulangi password" autocomplete="new-password"
                                minlength="6" maxlength="64" required>

                            <button type="button" class="btn btn-outline-secondary"
                                onclick="toggleBookPassword('passwordConfirmation', 'confirmationIcon')"
                                aria-label="Tampilkan atau sembunyikan konfirmasi password">

                                <i class="bi bi-eye" id="confirmationIcon"></i>

                            </button>

                        </div>

                    </div>

                    {{-- SAVE PASSWORD --}}
                    <button type="submit" class="btn btn-primary">

                        <i class="bi bi-shield-check me-1"></i>

                        {{ $book->password ? 'Change Password' : 'Set Password' }}

                    </button>

                </form>

                {{-- REMOVE PASSWORD --}}
                @if ($book->password)
                    <hr class="my-4">

                    <div class="mb-3">

                        <h6 class="fw-semibold text-danger">
                            Remove Password
                        </h6>

                        <small class="text-muted">
                            Buku dapat dibuka tanpa memasukkan password
                            setelah perlindungan password dihapus.
                        </small>

                    </div>

                    <form action="{{ route('books.password.remove', $book) }}" method="POST"
                        onsubmit="return confirm('Yakin ingin menghapus password buku ini?')">

                        @csrf
                        @method('DELETE')

                        <button type="submit" class="btn btn-outline-danger">

                            <i class="bi bi-unlock me-1"></i>
                            Remove Password

                        </button>

                    </form>
                @endif

            </div>

        </div>

    </div>

@endsection


@push('scripts')
    <script>
        function toggleBookPassword(inputId, iconId) {

            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);

            if (!input || !icon) return;

            if (input.type === 'password') {

                input.type = 'text';
                icon.className = 'bi bi-eye-slash';

            } else {

                input.type = 'password';
                icon.className = 'bi bi-eye';

            }

        }
    </script>
@endpush

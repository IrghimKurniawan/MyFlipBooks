@extends('layouts.main')

@section('title', 'Unlock Book - MyFlipbook')

@section('content')

    <div class="unlock-wrapper">

        <div class="unlock-card">

            <div class="lock-icon">
                <i class="bi bi-lock-fill"></i>
            </div>

            <h3>Protected Book</h3>

            <h6 class="book-title">
                {{ $book->title }}
            </h6>

            <p class="text-muted">
                Buku ini dilindungi password.
                Masukkan password untuk melanjutkan membaca.
            </p>

            <form action="{{ route('books.unlock.process', $book) }}" method="POST">

                @csrf

                <div class="mb-3 text-start">

                    <label class="form-label">
                        Password Buku
                    </label>

                    <div class="input-group">

                        <input type="password" name="password" id="bookPassword"
                            class="form-control @error('password') is-invalid @enderror" placeholder="Masukkan password"
                            required autofocus>

                        <button type="button" class="btn btn-outline-secondary" id="togglePassword">

                            <i class="bi bi-eye" id="passwordIcon"></i>

                        </button>

                    </div>

                    @error('password')
                        <small class="text-danger">
                            {{ $message }}
                        </small>
                    @enderror

                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">

                    <i class="bi bi-unlock me-1"></i>
                    Unlock Book

                </button>

            </form>

            <a href="{{ route('books.index') }}" class="back-link">

                <i class="bi bi-arrow-left"></i>
                Kembali ke My Library

            </a>

        </div>

    </div>

@endsection

@push('styles')
    <style>
        .unlock-wrapper {
            min-height: calc(100vh - 150px);
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f1f5f9;
            border-radius: 15px;
            padding: 25px;
        }

        .unlock-card {
            background: white;
            width: 100%;
            max-width: 430px;
            padding: 35px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 10px 35px rgba(0, 0, 0, .07);
        }

        .lock-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            border-radius: 50%;
            background: #e8efff;
            color: #0d6efd;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 32px;
        }

        .unlock-card h3 {
            font-weight: 700;
        }

        .book-title {
            margin: 12px 0;
            color: #333;
        }

        .unlock-card p {
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .back-link {
            display: inline-block;
            margin-top: 22px;
            text-decoration: none;
            font-size: 14px;
            color: #64748b;
        }

        .back-link:hover {
            color: #0d6efd;
        }
    </style>
@endpush

@push('scripts')
    <script>
        const passwordInput =
            document.getElementById('bookPassword');

        const togglePassword =
            document.getElementById('togglePassword');

        const passwordIcon =
            document.getElementById('passwordIcon');

        togglePassword.addEventListener('click', () => {

            const isHidden =
                passwordInput.type === 'password';

            passwordInput.type =
                isHidden ? 'text' : 'password';

            passwordIcon.className =
                isHidden ?
                'bi bi-eye-slash' :
                'bi bi-eye';

        });
    </script>
@endpush

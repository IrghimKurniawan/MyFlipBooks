<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="referrer" content="no-referrer">

    <meta name="robots" content="noindex, nofollow">

    <title>Protected Book - MyFlipbook</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    @vite('resources/js/shared-reader.js')

    <link rel="stylesheet" href="{{ asset('css/shared-reader.css') }}">

</head>

<body class="shared-unlock-body">

    <div class="shared-unlock-card">

        <div class="shared-brand mb-4">

            <i class="bi bi-book-half"></i>

            <span>MyFlipbook</span>

        </div>

        <div class="unlock-book-icon">

            <i class="bi bi-shield-lock"></i>

        </div>

        <h3 class="fw-bold mt-4">

            Protected Book

        </h3>

        <p class="text-muted mb-2">

            Buku ini dilindungi dengan password.

        </p>

        <p class="fw-semibold mb-4">

            {{ $book->title }}

        </p>

        <form action="{{ route('share.unlock', $token) }}" method="POST">

            @csrf

            <div class="mb-3 text-start">

                <label class="form-label fw-semibold" for="password">

                    Book Password

                </label>

                <div class="input-group">

                    <input type="password" name="password" id="password"
                        class="form-control @error('password') is-invalid @enderror" placeholder="Enter book password"
                        maxlength="64" autocomplete="off" required autofocus>

                    <button type="button" class="btn btn-outline-secondary" id="togglePassword"
                        aria-label="Show or hide password">

                        <i class="bi bi-eye"></i>

                    </button>

                </div>

                @error('password')
                    <div class="text-danger small mt-2">

                        {{ $message }}

                    </div>
                @enderror

            </div>

            <button type="submit" class="btn btn-primary w-100 py-2">

                <i class="bi bi-unlock me-1"></i>

                Unlock Book

            </button>

        </form>

        <div class="small text-muted mt-4">

            <i class="bi bi-shield-check me-1"></i>

            Secure access powered by MyFlipbook

        </div>

    </div>

    <script>
        const toggle = document.getElementById('togglePassword');

        const password = document.getElementById('password');

        toggle.addEventListener('click', function() {

            const visible = password.type === 'password';

            password.type = visible ? 'text' : 'password';

            toggle.innerHTML = visible ?
                '<i class="bi bi-eye-slash"></i>' :
                '<i class="bi bi-eye"></i>';

        });
    </script>

</body>

</html>

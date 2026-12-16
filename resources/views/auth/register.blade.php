<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - MyFlipbook</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="card border-0 shadow-sm p-4" style="width: 100%; max-width: 420px; border-radius: 16px;">
        <div class="text-center mb-4">
            <h3 class="fw-bold">MyFlipbook</h3>
            <p class="text-muted mb-0">Buat akun baru</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $languages = [
                'Jerman',
                'Korea',
                'Spanyol',
                'Indonesia/BIPA',
                'Rusia',
                'Mandarin',
                'Arab',
                'Prancis',
                'Italia',
                'Belanda',
                'Inggris',
                'Jepang',
            ];
        @endphp

        <form action="{{ route('register.process') }}" method="POST">
            @csrf

            <div class="mb-3">
                <label class="form-label">Nama</label>
                <input type="text" name="name"
                    class="form-control"
                    value="{{ old('name') }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email"
                    class="form-control"
                    value="{{ old('email') }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Bahasa</label>
                <select name="language" class="form-select" required>
                    <option value="">-- Pilih Bahasa --</option>
                    @foreach($languages as $lang)
                        <option value="{{ $lang }}" {{ old('language') === $lang ? 'selected' : '' }}>
                            {{ $lang }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password"
                    class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Konfirmasi Password</label>
                <input type="password" name="password_confirmation"
                    class="form-control" required>
            </div>

            <button type="submit" class="btn btn-dark w-100 py-2">
                Buat Akun
            </button>
        </form>

        <p class="text-center mt-4 mb-0 text-muted">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="text-dark fw-semibold">
                Login
            </a>
        </p>
    </div>
</div>

</body>
</html>

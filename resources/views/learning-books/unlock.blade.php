@extends('layouts.lms')
@section('title', 'Buka Buku')
@section('content')
<div class="card p-4 mx-auto" style="max-width:480px">
    <h4><i class="bi bi-lock me-2"></i>{{ $book->title }}</h4>
    <p class="text-muted">Masukkan password buku untuk melanjutkan.</p>
    <form method="POST" action="{{ route('learning.books.unlock', $book, false) }}">
        @csrf
        <label for="book-password" class="form-label">Password buku</label>
        <input id="book-password" type="password" name="password" maxlength="64" required class="form-control @error('password') is-invalid @enderror">
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <button type="submit" class="btn btn-primary mt-3">Buka Buku</button>
        <a href="{{ route('learning.books.index', [], false) }}" class="btn btn-outline-secondary mt-3">Kembali</a>
    </form>
</div>
@endsection

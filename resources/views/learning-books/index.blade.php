@extends('layouts.lms')
@section('title', 'Buku Pembelajaran')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/assigned-books.css') }}">
@endpush
@section('content')
    <div class="ab-page">
        <div class="ab-heading">
            <div>
                <h3>Buku Pembelajaran</h3>
                <p>Daftar buku yang dapat kamu akses.</p>
            </div>
            @if (auth()->user()->role !== 'murid')
                <a href="{{ route('book-assignments.index', [], false) }}" class="btn btn-outline-primary">Assign Buku</a>
            @endif
        </div>
        <form class="d-flex gap-2 mb-4" method="GET" action="{{ route('learning.books.index', [], false) }}">
            <input type="search" name="search" value="{{ request('search') }}" class="form-control"
                placeholder="Cari judul buku..." maxlength="255">
            <button type="submit" class="btn btn-dark">Cari</button>
            <a href="{{ route('learning.books.index', [], false) }}" class="btn btn-outline-secondary">Reset</a>
        </form>
        <div class="ab-grid">
            @forelse($books as $book)
                <article class="ab-book">
                    <div class="ab-cover"><i class="bi bi-book-half"></i></div>
                    <div class="ab-book-body">
                        <h5>{{ $book->title }}</h5>
                        <p class="small text-muted">{{ \Illuminate\Support\Str::limit($book->description ?? '', 90) }}</p>
                        <div class="d-flex gap-2 flex-wrap small text-muted mb-3"><span>{{ $book->total_pages ?? 0 }}
                                halaman</span>
                            @if ($book->password)
                                <span><i class="bi bi-lock"></i> Terkunci</span>
                            @endif
                        </div>
                        @if (auth()->user()->role === 'pengajar')
                            <a href="{{ route('learning.books.show', $book, false) }}"
                                class="btn btn-primary w-100 mt-auto">

                                <i class="bi bi-person-video3 me-1"></i>

                                Teaching Mode

                            </a>
                        @else
                            <a href="{{ route('learning.books.show', $book, false) }}"
                                class="btn btn-primary w-100 mt-auto">

                                <i class="bi bi-book-half me-1"></i>

                                Baca Buku

                            </a>
                        @endif
                    </div>
                </article>
            @empty<div class="ab-panel ab-empty text-muted">Belum ada buku yang tersedia untuk akun ini.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $books->links('pagination::bootstrap-5') }}</div>
    </div>
@endsection

@extends('layouts.lms')

@section('title', 'Dashboard Murid')

@section('content')

    <h1>Dashboard Murid</h1>

    <div class="card">

        <h3>Selamat datang, {{ auth()->user()->name }}</h3>

        <p>Selamat belajar di MyFlipbook LMS.</p>

    </div>

    <div class="card">

        <h3>Daftar Tugas</h3>

        <p>Modul tugas belum tersedia.</p>

    </div>
    <div class="row g-3 mb-4">

        <div class="col-md-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body p-4">

                    <div class="text-primary mb-3">
                        <i class="bi bi-book-half fs-2"></i>
                    </div>

                    <h5 class="fw-bold">
                        Buku Pembelajaran
                    </h5>

                    <p class="text-muted small">
                        Baca buku yang telah diberikan oleh
                        administrator atau pengajar.
                    </p>

                    <a href="{{ route('learning.books.index', [], false) }}" class="btn btn-primary">

                        Buka Koleksi Buku

                        <i class="bi bi-arrow-right ms-1"></i>

                    </a>

                </div>

            </div>

        </div>

    </div>
@endsection

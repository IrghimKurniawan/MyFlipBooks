@extends('layouts.lms')

@section('title', 'Dashboard Pengajar')

@section('content')

    <h1>Dashboard Pengajar</h1>

    <div class="card">

        <h3>Selamat datang, {{ auth()->user()->name }}</h3>

        <p>Kelola aktivitas pembelajaran peserta.</p>

    </div>
    <div class="row g-3 mb-4">

        {{-- BUKU PEMBELAJARAN --}}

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
                        Akses buku yang diberikan oleh WRM dan AA.
                    </p>

                    <a href="{{ route('learning.books.index', [], false) }}" class="btn btn-primary">

                        Lihat Buku

                        <i class="bi bi-arrow-right ms-1"></i>

                    </a>

                </div>

            </div>

        </div>


        {{-- ASSIGN BUKU --}}

        <div class="col-md-6">

            <div class="card border-0 shadow-sm h-100">

                <div class="card-body p-4">

                    <div class="text-success mb-3">
                        <i class="bi bi-bookmark-plus fs-2"></i>
                    </div>

                    <h5 class="fw-bold">
                        Assign Buku
                    </h5>

                    <p class="text-muted small">
                        Berikan buku pembelajaran kepada murid.
                    </p>

                    <a href="{{ route('book-assignments.index', [], false) }}" class="btn btn-success">

                        Assign Buku

                        <i class="bi bi-arrow-right ms-1"></i>

                    </a>

                </div>

            </div>

        </div>

    </div>

@endsection

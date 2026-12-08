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

        <div class="row g-3 mb-4">

            {{-- BUKU PEMBELAJARAN --}}

            <div class="col-md-6">

                <div class="teacher-card">

                    <div class="teacher-card-icon">
                        <i class="bi bi-book-half"></i>
                    </div>

                    <h5>Buku Pembelajaran</h5>

                    <p>
                        Akses buku yang diberikan oleh WRM dan AA.
                    </p>

                    <a href="{{ route('learning.books.index', [], false) }}" class="btn teacher-card-btn">

                        Lihat Buku
                        <i class="bi bi-arrow-right ms-1"></i>

                    </a>

                </div>

            </div>


            {{-- ASSIGN BUKU --}}

            <div class="col-md-6">

                <div class="teacher-card">

                    <div class="teacher-card-icon">
                        <i class="bi bi-bookmark-plus"></i>
                    </div>

                    <h5>Assign Buku</h5>

                    <p>
                        Berikan buku pembelajaran kepada murid.
                    </p>

                    <a href="{{ route('book-assignments.index', [], false) }}" class="btn teacher-card-btn">

                        Assign Buku
                        <i class="bi bi-arrow-right ms-1"></i>

                    </a>

                </div>

            </div>

        </div>

    </div>

@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/teacher-dashboard.css') }}">
@endpush

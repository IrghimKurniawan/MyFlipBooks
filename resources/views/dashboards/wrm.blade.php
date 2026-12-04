@extends('layouts.lms')

@section('title', 'Dashboard WRM')

@section('content')

    <h1>Dashboard WRM</h1>

    <p>Selamat datang, {{ auth()->user()->name }}.</p>

    <div class="modules">

        <div class="card">

            <h3>List Buku</h3>

            <p>Kelola buku digital dan folder pembelajaran.</p>

            <a href="{{ route('books.index', [], false) }}">

                Buka List Buku

            </a>

        </div>

        <div class="card">

            <h3>My Folders</h3>

            <a href="{{ route('folders.index', [], false) }}">
                Buka Folder
            </a>

        </div>

        <div class="card">

            <h3>Library Statistics</h3>

            <a href="{{ route('wrm.library.dashboard', [], false) }}">
                Lihat Statistik
            </a>

        </div>

    </div>

@endsection

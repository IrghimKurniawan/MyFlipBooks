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

@endsection

@extends('layouts.lms')

@section('title', 'Dashboard Pengajar')

@section('content')

    <h1>Dashboard Pengajar</h1>

    <div class="card">

        <h3>Selamat datang, {{ auth()->user()->name }}</h3>

        <p>Kelola aktivitas pembelajaran peserta.</p>

    </div>

@endsection

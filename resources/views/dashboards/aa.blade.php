@extends('layouts.lms')

@section('title', 'Dashboard Staff')

@section('content')

    <h1>Dashboard Staff</h1>

    <div class="card">

        <h3>Selamat datang, {{ auth()->user()->name }}</h3>

        <p>Halaman dashboard Staff / AA.</p>

    </div>

@endsection

@extends('layouts.lms')

@section('title', 'Dashboard ' . $roleName)

@section('content')

    <h1>Dashboard {{ $roleName }}</h1>

    <div class="card">

        <p>Selamat datang, {{ auth()->user()->name }}.</p>

        <p>Modul sedang dalam pengembangan.</p>

    </div>

@endsection
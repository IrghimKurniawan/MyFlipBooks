@extends('layouts.lms')

@section('title', 'Dashboard')

@section('content')

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">

            <h4 class="fw-bold mb-2">
                Selamat datang, {{ auth()->user()->name }}!
            </h4>

            <p class="text-muted mb-0">
                Dashboard PrinceCPP
            </p>

        </div>
    </div>


@include('partials.peserta-baru-completeness-table', ['targetRole' => 'cpp'])
@endsection

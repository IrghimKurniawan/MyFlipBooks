@extends('layouts.lms')

@section('title', 'Profil Saya')

@section('content')

    @php
        $status = $student->accessStatus();

        $statusLabels = [
            'active' => 'Aktif',
            'inactive' => 'Nonaktif',
            'expired' => 'Kedaluwarsa',
        ];

        $statusColors = [
            'active' => 'success',
            'inactive' => 'secondary',
            'expired' => 'danger',
        ];

        $initial = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($student->name, 0, 1));
    @endphp

    <div class="container-fluid py-3" style="max-width: 1100px;">

        {{-- HEADING --}}

        <div class="mb-4">

            <h3 class="fw-bold mb-1">Profil Saya</h3>

            <p class="text-muted small mb-0">
                Informasi akun dan keanggotaan pembelajaran Anda.
            </p>

        </div>

        <div class="row g-4">

            {{-- PROFILE CARD --}}

            <div class="col-12 col-lg-4">

                <div class="bg-white border rounded-4 shadow-sm p-4 text-center">

                    <div class="d-flex justify-content-center mb-3">

                        <div class="rounded-circle bg-primary-subtle text-primary
                            d-flex align-items-center justify-content-center
                            fw-bold fs-2"
                            style="width: 90px; height: 90px;">

                            {{ $initial }}

                        </div>

                    </div>

                    <h5 class="fw-bold mb-1">
                        {{ $student->name }}
                    </h5>

                    <div class="text-muted small text-break mb-3">
                        {{ $student->email }}
                    </div>

                    <span class="badge rounded-pill bg-{{ $statusColors[$status] ?? 'secondary' }}">
                        {{ $statusLabels[$status] ?? '-' }}
                    </span>

                    <hr class="my-4">

                    <div class="text-start">

                        <div class="d-flex align-items-center gap-3 mb-3">

                            <i class="bi bi-mortarboard fs-5 text-primary"></i>

                            <div>
                                <small class="text-muted d-block">Role</small>
                                <span class="fw-semibold small">Peserta</span>
                            </div>

                        </div>

                        <div class="d-flex align-items-center gap-3">

                            <i class="bi bi-translate fs-5 text-primary"></i>

                            <div>
                                <small class="text-muted d-block">
                                    Program Bahasa
                                </small>

                                <span class="fw-semibold small">
                                    {{ $languageName }}
                                </span>
                            </div>

                        </div>

                    </div>

                </div>

            </div>

            {{-- ACCOUNT INFORMATION --}}

            <div class="col-12 col-lg-8">

                <div class="bg-white border rounded-4 shadow-sm p-4 mb-4">

                    <h5 class="fw-bold mb-4">
                        <i class="bi bi-person-vcard me-2 text-primary"></i>
                        Informasi Pribadi
                    </h5>

                    <div class="row g-4">

                        <div class="col-md-6">

                            <label class="form-label text-muted small">
                                Nama Lengkap
                            </label>

                            <div class="fw-semibold">
                                {{ $student->name }}
                            </div>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label text-muted small">
                                Email
                            </label>

                            <div class="fw-semibold text-break">
                                {{ $student->email }}
                            </div>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label text-muted small">
                                Program Bahasa
                            </label>

                            <div class="fw-semibold">
                                {{ $languageName }}
                            </div>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label text-muted small">
                                Terdaftar Sejak
                            </label>

                            <div class="fw-semibold">
                                {{ $student->created_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y') ?? '-' }}
                            </div>

                        </div>

                    </div>

                </div>

                {{-- MEMBERSHIP INFORMATION --}}

                <div class="bg-white border rounded-4 shadow-sm p-4">

                    <h5 class="fw-bold mb-4">

                        <i class="bi bi-shield-check me-2 text-primary"></i>

                        Informasi Keanggotaan

                    </h5>

                    <div class="row g-4">

                        <div class="col-md-6">

                            <label class="form-label small text-muted">
                                Status Akses
                            </label>

                            <div>

                                <span class="badge bg-{{ $statusColors[$status] ?? 'secondary' }}">
                                    {{ $statusLabels[$status] ?? '-' }}
                                </span>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label small text-muted">
                                Akses Berlaku Sampai
                            </label>

                            <div class="fw-semibold">

                                {{ $student->access_expires_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') ??
                                    ($student->is_active ? 'Tanpa batas waktu' : 'Belum ditetapkan') }}

                            </div>

                        </div>

                    </div>

                    <div class="bg-light border rounded-3 p-3 mt-4 small text-muted">

                        <i class="bi bi-info-circle me-1"></i>

                        Hubungi administrator apabila terdapat kesalahan
                        informasi akun atau masa berlaku akses.

                    </div>

                </div>

            </div>

        </div>

    </div>

@endsection

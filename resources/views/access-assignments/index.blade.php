@extends('layouts.lms')

@section('title', 'Assign Pengajar')

@section('content')

    @php
        $isTeacher = $role === 'pengajar';

        $indexRoute = $isTeacher ? 'access-assignments.teachers' : 'access-assignments.students';
    @endphp

    <div class="container-fluid py-4">

        <div class="mb-4">
            <h3 class="fw-bold">Assign Pengajar</h3>
            <p class="text-muted">
                Kelola hubungan pengajar dan murid.
            </p>
        </div>

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- TABS --}}
        <div class="nav nav-pills gap-2 mb-4">

            <a href="{{ route('access-assignments.students', [], false) }}"
                class="nav-link {{ !$isTeacher ? 'active' : '' }}">
                <i class="bi bi-mortarboard me-2"></i>
                Daftar Murid
            </a>

            <a href="{{ route('access-assignments.teachers', [], false) }}"
                class="nav-link {{ $isTeacher ? 'active' : '' }}">
                <i class="bi bi-person-video3 me-2"></i>
                Daftar Pengajar
            </a>

        </div>

        <div class="row g-4">

            {{-- DAFTAR PENGGUNA --}}
            <div class="col-xl-4">

                <div class="card border-0 shadow-sm rounded-4">

                    <div class="card-body">

                        <h6 class="fw-bold mb-3">
                            {{ $isTeacher ? 'Pengajar' : 'Murid' }}
                        </h6>

                        <form method="GET" action="{{ route($indexRoute, [], false) }}" class="mb-3">

                            <div class="input-group">

                                <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                                    placeholder="Cari nama atau email...">

                                <button class="btn btn-outline-primary">
                                    <i class="bi bi-search"></i>
                                </button>

                            </div>

                        </form>

                        <div class="list-group list-group-flush">

                            @forelse ($accounts as $account)
                                <a href="{{ route($indexRoute, array_merge(request()->only(['search', 'page']), ['user_id' => $account->id]), false) }}"
                                    class="list-group-item list-group-item-action rounded-3 mb-1
                                    {{ $selectedAccount?->id === $account->id ? 'bg-primary-subtle' : '' }}">

                                    <div class="d-flex align-items-center gap-3">

                                        <i class="bi bi-person-circle fs-3"></i>

                                        <div class="text-break">

                                            <div class="fw-semibold">
                                                {{ $account->name }}
                                            </div>

                                            <small class="text-muted">
                                                {{ $account->email }}
                                            </small>

                                            <div class="small">
                                                {{ $languages[$account->language] ?? ($account->language ?? '-') }}
                                            </div>

                                        </div>

                                    </div>

                                </a>

                            @empty

                                <p class="text-muted text-center">
                                    Tidak ada pengguna.
                                </p>
                            @endforelse

                        </div>

                        <div class="mt-3">
                            {{ $accounts->links() }}
                        </div>

                    </div>

                </div>

            </div>

            {{-- DETAIL ASSIGNMENT --}}
            <div class="col-xl-8">

                @if ($selectedAccount)

                    <div class="card border-0 shadow-sm rounded-4 mb-4">

                        <div class="card-body p-4">

                            <div class="d-flex align-items-center gap-3">

                                <i class="bi bi-person-circle fs-1 text-primary"></i>

                                <div>
                                    <h5 class="fw-bold mb-1">
                                        {{ $selectedAccount->name }}
                                    </h5>

                                    <div class="text-muted">
                                        {{ $selectedAccount->email }}
                                    </div>

                                    <span
                                        class="badge bg-{{ $selectedAccount->hasActiveAccess() ? 'success' : 'secondary' }}">
                                        {{ $selectedAccount->hasActiveAccess() ? 'Aktif' : 'Tidak Aktif' }}
                                    </span>
                                </div>

                            </div>

                        </div>

                    </div>

                    {{-- FORM ASSIGN PENGAJAR --}}
                    @unless ($isTeacher)
                        @php
                            $availableTeachers = $teachers->reject(
                                fn($teacher) => $relatedUsers->contains('id', $teacher->id),
                            );
                        @endphp

                        <div class="card border-0 shadow-sm rounded-4 mb-4">

                            <div class="card-body p-4">

                                <h6 class="fw-bold mb-3">
                                    Assign Pengajar Pembimbing
                                </h6>

                                <form method="POST"
                                    action="{{ route('access-assignments.teacher.store', ['account' => $selectedAccount->id], false) }}">

                                    @csrf

                                    <div class="row g-3">

                                        <div class="col-md-8">

                                            <select name="teacher_id" class="form-select" required>

                                                <option value="">
                                                    Pilih pengajar
                                                </option>

                                                @foreach ($availableTeachers as $teacher)
                                                    <option value="{{ $teacher->id }}">

                                                        {{ $teacher->name }}

                                                        @if ($teacher->language)
                                                            — {{ $languages[$teacher->language] ?? $teacher->language }}
                                                        @endif

                                                    </option>
                                                @endforeach

                                            </select>

                                        </div>

                                        <div class="col-md-4">

                                            <button type="submit" class="btn btn-primary w-100" @disabled(!$selectedAccount->hasActiveAccess() || $availableTeachers->isEmpty())>

                                                <i class="bi bi-person-plus me-1"></i>
                                                Assign

                                            </button>

                                        </div>

                                    </div>

                                </form>

                                @if ($availableTeachers->isEmpty())
                                    <small class="text-muted d-block mt-3">
                                        Tidak ada pengajar aktif tambahan yang tersedia.
                                    </small>
                                @endif

                            </div>

                        </div>
                    @endunless

                    {{-- DAFTAR RELASI --}}
                    <div class="card border-0 shadow-sm rounded-4">

                        <div class="card-body p-4">

                            <h6 class="fw-bold mb-4">

                                {{ $isTeacher ? 'Murid Bimbingan' : 'Pengajar Pembimbing' }}

                                <span class="badge bg-primary ms-2">
                                    {{ $relatedUsers->count() }}
                                </span>

                            </h6>

                            <div class="table-responsive">

                                <table class="table align-middle">

                                    <thead>
                                        <tr>
                                            <th>Nama</th>
                                            <th>Bahasa</th>
                                            <th>Status</th>

                                            @unless ($isTeacher)
                                                <th>Aksi</th>
                                            @endunless
                                        </tr>
                                    </thead>

                                    <tbody>

                                        @forelse ($relatedUsers as $related)
                                            <tr>

                                                <td>
                                                    <div class="fw-semibold">
                                                        {{ $related->name }}
                                                    </div>

                                                    <small class="text-muted">
                                                        {{ $related->email }}
                                                    </small>
                                                </td>

                                                <td>
                                                    {{ $languages[$related->language] ?? ($related->language ?? '-') }}
                                                </td>

                                                <td>
                                                    <span
                                                        class="badge bg-{{ $related->hasActiveAccess() ? 'success' : 'secondary' }}">
                                                        {{ $related->hasActiveAccess() ? 'Aktif' : 'Tidak Aktif' }}
                                                    </span>
                                                </td>

                                                @unless ($isTeacher)
                                                    <td>

                                                        <form method="POST"
                                                            action="{{ route(
                                                                'access-assignments.teacher.destroy',
                                                                [
                                                                    'account' => $selectedAccount->id,
                                                                    'teacherId' => $related->id,
                                                                ],
                                                                false,
                                                            ) }}"
                                                            onsubmit="return confirm('Cabut hubungan pengajar dan murid ini?')">

                                                            @csrf
                                                            @method('DELETE')

                                                            <button class="btn btn-outline-danger btn-sm">
                                                                <i class="bi bi-trash"></i>
                                                            </button>

                                                        </form>

                                                    </td>
                                                @endunless

                                            </tr>

                                        @empty

                                            <tr>
                                                <td colspan="{{ $isTeacher ? 3 : 4 }}" class="text-center text-muted py-4">

                                                    Belum ada pengguna yang di-assign.

                                                </td>
                                            </tr>
                                        @endforelse

                                    </tbody>

                                </table>

                            </div>

                        </div>

                    </div>
                @else
                    <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                        Pilih pengguna terlebih dahulu.
                    </div>

                @endif

            </div>

        </div>

    </div>

@endsection

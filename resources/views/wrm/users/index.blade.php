@extends('layouts.lms')

@section('title', 'Kelola Akses')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/lms-users.css') }}">
@endpush

@section('content')

    @php

        $filterLanguages = $languages ?? [
            'Jerman',
            'Korea',
            'Spanyol',
            'Indonesia/BIPA',
            'Rusia',
            'Mandarin',
            'Arab',
            'Prancis',
            'Italia',
            'Belanda',
            'Inggris',
            'Jepang',
        ];

    @endphp


    <div class="user-page-heading">

        <div>

            <h1>Kelola Akses</h1>

            <p>Kelola akun dan hak akses pengguna LMS.</p>

        </div>

        <a href="{{ route('wrm.users.create', [], false) }}" class="user-btn user-btn-primary">

            <i class="bi bi-plus-lg"></i>

            Tambah Akun

        </a>

    </div>


    {{-- STATISTICS --}}

    <div class="user-stat-grid">

        <div class="card">

            <p>Total Akun</p>

            <h2>{{ $totalUsers }}</h2>

        </div>

        <div class="card">

            <p>Akun Aktif</p>

            <h2 class="user-text-success">

                {{ $activeUsers }}

            </h2>

        </div>

        <div class="card">

            <p>Akun Nonaktif</p>

            <h2 class="user-text-danger">

                {{ $inactiveUsers }}

            </h2>

        </div>

    </div>


    {{-- USER TABLE --}}

    <div class="card">

        <form action="{{ route('wrm.users.index', [], false) }}" method="GET" class="user-filter">

            <input type="search" name="search" class="user-input" placeholder="Cari nama atau email..."
                value="{{ request('search') }}">


            <select name="role" class="user-input">

                <option value="">Semua Role</option>

                @php
                    $roleLabels = [
                        'wrm' => 'WRM',
                        'aa' => 'Staff / AA',
                        'princecpp' => 'CPP',
                        'pengajar' => 'Pengajar',
                        'murid' => 'Murid',
                    
        'manager_marketing' => 'Manager_marketing',
        'marketing_so' => 'Marketing_so',
        'marketing_sc' => 'Marketing_sc',
        'marketing_sosmed' => 'Marketing_sosmed',
    ];
                @endphp

                @foreach ($allowedRoles as $value)
                    <option value="{{ $value }}" @selected(request('role') === $value)>

                        {{ $roleLabels[$value] ?? strtoupper($value) }}

                    </option>
                @endforeach

            </select>


            <select name="language" class="user-input">

                <option value="">Semua Bahasa</option>

                @foreach ($filterLanguages as $lang)
                    <option value="{{ $lang }}" @selected(request('language') === $lang)>

                        {{ $lang }}

                    </option>
                @endforeach

            </select>


            <select name="status" class="user-input">

                <option value="">Semua Status</option>

                <option value="active" @selected(request('status') === 'active')>

                    Aktif

                </option>

                <option value="inactive" @selected(request('status') === 'inactive')>

                    Nonaktif

                </option>

            </select>


            <button type="submit" class="user-btn user-btn-primary">

                <i class="bi bi-search"></i>

                Filter

            </button>


            <a href="{{ route('wrm.users.index', [], false) }}" class="user-btn user-btn-secondary">

                Reset

            </a>

        </form>


        {{-- VALIDATION ERRORS --}}

        @if ($errors->any())

            <div class="user-error-box">

                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach

            </div>

        @endif


        {{-- TABLE --}}

        <div class="user-table-responsive">

            <table class="user-table">

                <thead>

                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Bahasa</th>
                        <th>Status</th>
                        <th>Masa Berlaku</th>
                        <th>Sisa Akses</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse ($users as $account)
                        @php

                            $isSelf = (int) auth()->id() === (int) $account->id;

                        @endphp

                        <tr>

                            <td>
                                {{ $users->firstItem() + $loop->index }}
                            </td>

                            <td>

                                <strong>
                                    {{ $account->name }}
                                </strong>

                                @if ($isSelf)
                                    <small>(Anda)</small>
                                @endif

                            </td>

                            <td>
                                {{ $account->email }}
                            </td>

                            <td>

                                <span class="user-role role-{{ $account->role }}">
                                    {{ match($account->role) { 'manager_marketing' => 'Manager_marketing', 'marketing_so' => 'Marketing_so', 'marketing_sc' => 'Marketing_sc', 'marketing_sosmed' => 'Marketing_sosmed', 'princecpp' => 'CPP','spv' => 'SPV', default => \Illuminate\Support\Str::title(str_replace('_', ' ', $account->role)) } }}
                                    </span>

                            </td>


                            {{-- BAHASA --}}

                            <td>

                                {{ $languageCodes[$account->language ?? ''] ?? ($account->language ?: '-') }}

                            </td>


                            {{-- STATUS --}}

                            <td>

                                @switch($account->accessStatus())
                                    @case('active')
                                        <span class="user-status status-active">
                                            Aktif
                                        </span>
                                    @break

                                    @case('expired')
                                        <span class="user-status status-inactive">
                                            Expired
                                        </span>
                                    @break

                                    @default
                                        <span class="user-status status-inactive">
                                            Nonaktif
                                        </span>
                                @endswitch

                            </td>


                            {{-- MASA BERLAKU --}}

                            <td>

                                @if ($account->access_expires_at)
                                    {{ $account->access_expires_at->copy()->timezone('Asia/Jakarta')->format('d M Y') }}

                                    <br>

                                    <small>
                                        {{ $account->access_expires_at->copy()->timezone('Asia/Jakarta')->format('H:i') }}
                                        WIB
                                    </small>
                                @elseif ($account->hasActiveAccess())
                                    Permanen
                                @else
                                    -
                                @endif

                            </td>


                            {{-- SISA AKSES --}}

                            <td>

                                @if (!$account->is_active)
                                    <span class="user-text-danger">
                                        Nonaktif
                                    </span>
                                @elseif (!$account->hasActiveAccess())
                                    <span class="user-text-danger">
                                        Habis
                                    </span>
                                @elseif (!$account->access_expires_at)
                                    Permanen
                                @else
                                    @php

                                        $remainingSeconds = max(
                                            0,
                                            $account->access_expires_at->timestamp - now()->timestamp,
                                        );

                                        $remainingDays = ceil($remainingSeconds / 86400);

                                    @endphp

                                    <strong class="{{ $remainingDays <= 7 ? 'user-text-danger' : 'user-text-success' }}">

                                        {{ $remainingDays }} hari

                                    </strong>
                                @endif

                            </td>


                            <td>

                                <div class="user-actions">

                                    {{-- EDIT --}}

                                    <a href="{{ route('wrm.users.edit', $account, false) }}"
                                        class="user-btn user-btn-edit">

                                        <i class="bi bi-pencil-square"></i>

                                        Edit

                                    </a>


                                    @unless ($isSelf)
                                        {{-- UPDATE ACCESS --}}

                                        <form action="{{ route('wrm.users.access', $account, false) }}" method="POST"
                                            onsubmit="return confirm('Ubah status akses akun ini?')">

                                            @csrf

                                            @method('PATCH')

                                            <input type="hidden" name="is_active"
                                                value="{{ $account->hasActiveAccess() ? 0 : 1 }}">

                                            <button type="submit"
                                                class="user-btn {{ $account->hasActiveAccess() ? 'user-btn-warning' : 'user-btn-success' }}">

                                                <i class="bi {{ $account->hasActiveAccess() ? 'bi-lock' : 'bi-unlock' }}"></i>

                                                {{ $account->hasActiveAccess() ? 'Cabut Akses' : 'Berikan Akses' }}

                                            </button>

                                        </form>


                                        {{-- DELETE ACCOUNT --}}

                                        <form action="{{ route('wrm.users.destroy', $account, false) }}" method="POST"
                                            onsubmit="return confirm('Arsipkan akun ini? Pengguna tidak akan bisa login.')">

                                            @csrf

                                            @method('DELETE')

                                            <button type="submit" class="user-btn user-btn-danger">

                                                <i class="bi bi-trash"></i>

                                                Hapus

                                            </button>

                                        </form>
                                    @endunless

                                </div>

                            </td>

                        </tr>

                        @empty

                            <tr>

                                <td colspan="9" class="user-empty">

                                    Tidak ada data pengguna.

                                </td>

                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>


            {{-- PAGINATION --}}

            <div class="user-pagination">

                <span>

                    Total {{ $users->total() }} pengguna

                </span>

                <div class="user-actions">

                    @if ($users->onFirstPage())
                        <span class="user-btn user-btn-disabled">
                            Previous
                        </span>
                    @else
                        <a href="{{ $users->previousPageUrl() }}" class="user-btn user-btn-secondary">

                            Previous

                        </a>
                    @endif


                    <span>

                        {{ $users->currentPage() }}
                        /
                        {{ $users->lastPage() }}

                    </span>


                    @if ($users->hasMorePages())
                        <a href="{{ $users->nextPageUrl() }}" class="user-btn user-btn-secondary">

                            Next

                        </a>
                    @else
                        <span class="user-btn user-btn-disabled">
                            Next
                        </span>
                    @endif

                </div>

            </div>

        </div>

    @endsection

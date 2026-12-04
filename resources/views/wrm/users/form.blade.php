@extends('layouts.lms')

@section('title', $account ? 'Edit Akun' : 'Tambah Akun')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/lms-users.css') }}">
@endpush

@section('content')

    @php

        $isEdit = $account !== null;

        $isSelf = $isEdit && (int) auth()->id() === (int) $account->id;

    @endphp


    <div class="user-page-heading">

        <div>

            <h1>
                {{ $isEdit ? 'Edit Akun' : 'Tambah Akun' }}
            </h1>

            <p>Lengkapi informasi pengguna LMS.</p>

        </div>

        <a href="{{ route('wrm.users.index', [], false) }}" class="user-btn user-btn-secondary">

            <i class="bi bi-arrow-left"></i>

            Kembali

        </a>

    </div>


    <div class="card user-form-card">

        @if ($errors->any())

            <div class="user-error-box">

                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach

            </div>

        @endif


        <form action="{{ $isEdit ? route('wrm.users.update', $account, false) : route('wrm.users.store', [], false) }}"
            method="POST">

            @csrf

            @if ($isEdit)
                @method('PUT')
            @endif


            {{-- NAME --}}

            <div class="user-form-group">

                <label for="name">

                    Nama Lengkap

                </label>

                <input type="text" id="name" name="name" class="user-input" maxlength="255"
                    value="{{ old('name', $account?->name) }}" placeholder="Masukkan nama lengkap" required>

            </div>


            {{-- EMAIL --}}

            <div class="user-form-group">

                <label for="email">

                    Email

                </label>

                <input type="email" id="email" name="email" class="user-input" maxlength="255"
                    value="{{ old('email', $account?->email) }}" placeholder="Masukkan email" required>

            </div>


            {{-- ROLE --}}

            <div class="user-form-group">

                <label for="role">

                    Role Pengguna

                </label>

                @if ($isSelf)

                    <input type="text" class="user-input" value="WRM" disabled>

                    <input type="hidden" name="role" value="wrm">

                    <small>
                        Role akun sendiri tidak dapat diubah.
                    </small>
                @else
                    <select name="role" id="role" class="user-input" required>

                        @foreach ([
            'wrm' => 'WRM - Super Administrator',
            'aa' => 'Staff / AA',
            'pengajar' => 'Pengajar',
            'murid' => 'Murid / Peserta',
        ] as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', $account?->role ?? 'murid') === $value)>

                                {{ $label }}

                            </option>
                        @endforeach

                    </select>

                @endif

            </div>

            @if ($isEdit && !$isSelf)

                <hr style="margin: 25px 0; border: 0;
        border-top: 1px solid #ddd;">

                <h3>Hak Akses Website</h3>

                {{-- Status akses saat ini --}}

                <div class="user-form-group">

                    <label>Status Akses Saat Ini</label>

                    @switch($account->accessStatus())
                        @case('active')
                            <span class="user-status status-active">
                                Aktif
                            </span>
                        @break

                        @case('expired')
                            <span class="user-status status-inactive">
                                Masa Akses Habis
                            </span>
                        @break

                        @default
                            <span class="user-status status-inactive">
                                Nonaktif
                            </span>
                    @endswitch

                </div>


                {{-- Masa berlaku sebelumnya --}}

                <div class="user-form-group">

                    <label>Masa Berlaku Saat Ini</label>

                    <p>

                        @if ($account->access_expires_at)
                            {{ $account->access_expires_at->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                            WIB
                        @elseif ($account->is_active)
                            Permanen
                        @else
                            Belum memiliki akses aktif
                        @endif

                    </p>

                </div>


                {{-- Pengaturan akses --}}

                <div class="user-form-group">

                    <label for="access_action">
                        Pengaturan Hak Akses
                    </label>

                    <select name="access_action" id="access_action" class="user-input" required>

                        <option value="keep" @selected(old('access_action') === 'keep')>

                            Pertahankan Akses Saat Ini

                        </option>

                        <option value="grant" @selected(old('access_action') === 'grant')>

                            Berikan / Perbarui Akses

                        </option>

                        <option value="revoke" @selected(old('access_action') === 'revoke')>

                            Cabut Akses

                        </option>

                    </select>

                </div>


                {{-- Durasi akses --}}


                {{-- DURASI AKSES --}}

                <div class="user-form-group" id="durationGroup">

                    <label for="duration_preset">

                        Lama Waktu Akses Website

                    </label>

                    @php
                        $presets = [
                            1 => '1 Hari',
                            7 => '7 Hari',
                            14 => '14 Hari',
                            30 => '1 Bulan (30 Hari)',
                            60 => '2 Bulan (60 Hari)',
                            90 => '3 Bulan (90 Hari)',
                            180 => '6 Bulan (180 Hari)',
                            365 => '1 Tahun (365 Hari)',
                        ];

                        $selectedDays = (int) old('access_duration', 30);

                        $isCustom = !array_key_exists($selectedDays, $presets);
                    @endphp

                    <select id="duration_preset" class="user-input">

                        @foreach ($presets as $days => $label)
                            <option value="{{ $days }}" @selected($selectedDays === $days)>

                                {{ $label }}

                            </option>
                        @endforeach

                        <option value="custom" @selected($isCustom)>

                            Custom Durasi

                        </option>

                    </select>


                    {{-- CUSTOM DURATION --}}

                    <div id="customDurationGroup" style="margin-top: 15px;">

                        <label for="access_duration">

                            Jumlah Hari

                        </label>

                        <input type="number" name="access_duration" id="access_duration" class="user-input" min="1"
                            max="365" step="1" value="{{ $selectedDays }}" placeholder="Contoh: 45">

                        <small>

                            Masukkan jumlah hari antara 1 sampai 365.

                        </small>

                    </div>


                    {{-- PREVIEW MASA AKSES --}}

                    <div class="access-duration-preview">

                        <i class="bi bi-clock-history"></i>

                        <span id="durationPreview"></span>

                    </div>

                    @error('access_duration')
                        <small class="user-text-danger">

                            {{ $message }}

                        </small>
                    @enderror

                </div>
            @else
                <input type="hidden" name="access_action" value="keep">

            @endif



            {{-- PASSWORD --}}

            <div class="user-form-group">

                <label for="password">

                    {{ $isEdit ? 'Password Baru' : 'Password' }}

                </label>

                <input type="password" name="password" id="password" class="user-input" minlength="8" maxlength="72"
                    autocomplete="new-password" placeholder="Minimal 8 karakter" @required(!$isEdit)>

                @if ($isEdit)
                    <small>
                        Kosongkan jika tidak ingin mengubah password.
                    </small>
                @endif

            </div>


            {{-- CONFIRM PASSWORD --}}

            <div class="user-form-group">

                <label for="password_confirmation">

                    Konfirmasi Password

                </label>

                <input type="password" name="password_confirmation" id="password_confirmation" class="user-input"
                    autocomplete="new-password" placeholder="Ulangi password" @required(!$isEdit)>

            </div>


            {{-- BUTTONS --}}

            <div class="user-actions">

                <button type="submit" class="user-btn user-btn-primary">

                    <i class="bi bi-check-lg"></i>

                    Simpan

                </button>

                <a href="{{ route('wrm.users.index', [], false) }}" class="user-btn user-btn-secondary">

                    Batal

                </a>

            </div>

        </form>

    </div>

@endsection
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const role = document.getElementById('role');

            const action = document.getElementById('access_action');

            const duration = document.getElementById('access_duration');

            const durationGroup = document.getElementById('durationGroup');

            if (!role || !action || !duration || !durationGroup) {
                return;
            }

            function updateDurationVisibility() {

                const showDuration =
                    action.value === 'grant' &&
                    role.value !== 'wrm';

                durationGroup.style.display =
                    showDuration ? 'block' : 'none';

                duration.disabled = !showDuration;

                duration.required = showDuration;
            }

            role.addEventListener(
                'change',
                updateDurationVisibility
            );

            action.addEventListener(
                'change',
                updateDurationVisibility
            );

            updateDurationVisibility();

        });
    </script>
@endpush

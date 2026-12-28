@extends('layouts.lms')

@section('title', $account ? 'Edit Akun' : 'Tambah Akun')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/lms-users.css') }}">
@endpush

@section('content')

    @php

        $isEdit = $account !== null;

        $isSelf = $isEdit && (int) auth()->id() === (int) $account->id;

        $selectedRole = old('role', $account?->role ?? 'murid');
        $roleLabels = [
            'wrm' => 'WRM - Super Administrator',
            'aa' => 'Staff / AA',
            'princecpp' => 'CPP',
            'pengajar' => 'Pengajar',
            'murid' => 'Murid / Peserta',
            'spv' => 'SPV',
        
        'manager_marketing' => 'Manager_Marketing',
        'marketing_so' => 'Marketing_SO',
        'marketing_sc' => 'Marketing_SC',
        'marketing_sosmed' => 'Marketing_Sosmed',
    ];
        $selectedLanguage = old('language', $languageCodes[$account?->language ?? ''] ?? $account?->language);
        $requiresLanguage = !$isSelf && in_array($selectedRole, ['pengajar', 'murid'], true);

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

                        @foreach ($allowedRoles as $value)
                            <option value="{{ $value }}" @selected($selectedRole === $value)>

                                {{ $roleLabels[$value] ?? strtoupper($value) }}

                            </option>
                        @endforeach

                    </select>

                @endif

            </div>


            {{-- BAHASA --}}

            <div class="user-form-group" id="languageGroup" @if (!$requiresLanguage) style="display: none;" @endif>

                <label for="language">

                    Bahasa

                </label>

                <select name="language" id="language" class="user-input" @required($requiresLanguage) @disabled(!$requiresLanguage)>

                    <option value="">-- Pilih Bahasa --</option>

                    @foreach ($languages as $lang)
                        <option value="{{ $lang }}" @selected($selectedLanguage === $lang)>

                            {{ $lang }}

                        </option>
                    @endforeach

                </select>

                <small id="languageHint">

                    Wajib diisi untuk Pengajar dan Murid.

                </small>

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



                {{-- ACCESS EXPIRATION CALENDAR --}}

                @php

                    $today = now('Asia/Jakarta');

                    $currentExpiry = $account->access_expires_at
                        ? $account->access_expires_at->copy()->timezone('Asia/Jakarta')->subSecond()
                        : null;

                    $defaultExpiry =
                        $currentExpiry && $currentExpiry->toDateString() >= $today->toDateString()
                            ? $currentExpiry->toDateString()
                            : $today->copy()->addDays(29)->toDateString();

                @endphp

                <div class="user-form-group" id="durationGroup">

                    <label for="access_expiry_date">

                        Tanggal Berakhir Akses

                    </label>

                    <div class="access-calendar-wrapper">

                        <input type="date" name="access_expiry_date" id="access_expiry_date" class="user-input"
                            min="{{ $today->toDateString() }}" max="{{ $today->copy()->addDays(364)->toDateString() }}"
                            value="{{ old('access_expiry_date', $defaultExpiry) }}">

                    </div>

                    <small>

                        Pilih tanggal terakhir pengguna dapat
                        mengakses website.

                    </small>


                    {{-- ACCESS PREVIEW --}}

                    <div class="access-calendar-preview">

                        <div class="access-calendar-title">

                            <i class="bi bi-calendar-check"></i>

                            Informasi Masa Akses

                        </div>

                        <div class="access-calendar-row">

                            <span>Akses diberikan</span>

                            <strong>
                                {{ $today->format('d M Y') }}
                            </strong>

                        </div>

                        <div class="access-calendar-row">

                            <span>Akses berakhir</span>

                            <strong id="expiryPreview">-</strong>

                        </div>

                        <div class="access-calendar-row">

                            <span>Durasi akses</span>

                            <strong id="durationPreview">-</strong>

                        </div>

                    </div>

                    @error('access_expiry_date')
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

    @if ($isEdit && in_array($account->role, ['pengajar', 'murid'], true))
        <div class="card mt-3">
            <h5 class="fw-bold mb-2">
                <i class="bi bi-people me-2"></i>
                {{ $account->role === 'murid' ? 'Pengajar Pembimbing' : 'Murid Bimbingan' }}
            </h5>
            <p class="text-muted small">Relasi pembimbing tidak memberikan akses buku secara otomatis.</p>

            @if ($account->role === 'murid')
                @if (!$account->hasActiveAccess())
                    <div class="alert alert-warning">Aktifkan akun murid terlebih dahulu untuk menambah pembimbing.</div>
                @elseif ($teachers->isEmpty())
                    <p class="text-muted small">Tidak ada pengajar aktif lain yang tersedia.</p>
                @else
                    <form method="POST" action="{{ route('wrm.users.teacher.store', $account, false) }}"
                        class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-md-8">
                            <label for="teacher_id" class="form-label">Pilih Pengajar</label>
                            <select id="teacher_id" name="teacher_id" class="form-select" required>
                                <option value="">-- Pilih Pengajar --</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>
                                        {{ $teacher->name }} —
                                        {{ $languageCodes[$teacher->language ?? ''] ?? ($teacher->language ?: '-') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-person-plus me-1"></i>
                                Tambah Pembimbing</button>
                        </div>
                    </form>
                @endif
            @endif

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama</th>
                            <th>Bahasa</th>
                            <th>Status</th>
                            @if ($account->role === 'murid')
                                <th>Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($relatedUsers as $related)
                            <tr>
                                <td>{{ $related->name }}<br><small class="text-muted">{{ $related->email }}</small></td>
                                <td>{{ $languageCodes[$related->language ?? ''] ?? ($related->language ?: '-') }}</td>
                                <td><span
                                        class="badge {{ $related->hasActiveAccess() ? 'bg-success' : 'bg-secondary' }}">{{ $related->hasActiveAccess() ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                @if ($account->role === 'murid')
                                    <td>
                                        <form method="POST"
                                            action="{{ route('wrm.users.teacher.destroy', ['account' => $account->id, 'teacherId' => $related->id], false) }}"
                                            onsubmit="return confirm('Cabut relasi pembimbing ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Cabut</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $account->role === 'murid' ? 4 : 3 }}"
                                    class="text-center text-muted py-3">Belum ada relasi pembimbing.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // ==========================
            // SHOW / HIDE PASSWORD
            // ==========================

            document.querySelectorAll('.password-toggle')
                .forEach(function(button) {

                    button.addEventListener('click', function() {

                        const input = document.getElementById(
                            button.dataset.passwordTarget
                        );

                        const icon = button.querySelector('i');

                        if (!input || !icon) return;

                        const show = input.type === 'password';

                        input.type = show ?
                            'text' :
                            'password';

                        icon.classList.toggle('bi-eye', !show);

                        icon.classList.toggle('bi-eye-slash', show);

                        button.setAttribute(
                            'aria-pressed',
                            String(show)
                        );

                        button.setAttribute(
                            'aria-label',
                            show ?
                            'Sembunyikan password' :
                            'Tampilkan password'
                        );

                    });

                });


            // ==========================
            // ROLE & LANGUAGE REQUIRED
            // ==========================

            const role = document.getElementById('role');
            const languageSelect = document.getElementById('language');
            const languageGroup = document.getElementById('languageGroup');

            function syncLanguageRequirement() {
                if (!languageGroup || !languageSelect) return;

                const currentRole = role ? role.value : @json($isSelf ? 'wrm' : $selectedRole);
                const needsLanguage = ['pengajar', 'murid'].includes(currentRole);

                languageGroup.style.display = needsLanguage ? '' : 'none';
                languageSelect.required = needsLanguage;
                languageSelect.disabled = !needsLanguage;

                if (!needsLanguage) {
                    languageSelect.value = '';
                }
            }

            syncLanguageRequirement();
            role?.addEventListener('change', syncLanguageRequirement);


            // ==========================
            // ACCESS CALENDAR
            // ==========================

            const action = document.getElementById('access_action');

            const expiry = document.getElementById('access_expiry_date');

            const durationGroup =
                document.getElementById('durationGroup');

            const expiryPreview =
                document.getElementById('expiryPreview');

            const durationPreview =
                document.getElementById('durationPreview');


            if (
                !action ||
                !expiry ||
                !durationGroup ||
                !expiryPreview ||
                !durationPreview
            ) {
                return;
            }


            function formatDate(value) {

                const date = new Date(value + 'T00:00:00Z');

                return new Intl.DateTimeFormat('id-ID', {

                    day: 'numeric',

                    month: 'long',

                    year: 'numeric',

                    timeZone: 'UTC'

                }).format(date);

            }


            function updatePreview() {

                if (!expiry.value || !expiry.validity.valid) {

                    expiryPreview.textContent = '-';

                    durationPreview.textContent =
                        'Pilih tanggal yang valid';

                    return;
                }

                const start = new Date(
                    expiry.min + 'T00:00:00Z'
                );

                const end = new Date(
                    expiry.value + 'T00:00:00Z'
                );

                const days = Math.round(
                    (end - start) / 86400000
                ) + 1;


                expiryPreview.textContent =
                    formatDate(expiry.value) + ', 23:59 WIB';

                durationPreview.textContent =
                    days + ' hari kalender';

            }


            function updateVisibility() {

                const currentRole = role ? role.value : @json($selectedRole);

                const showCalendar =
                    action.value === 'grant' &&
                    currentRole !== 'wrm';

                durationGroup.style.display =
                    showCalendar ? 'block' : 'none';

                expiry.disabled = !showCalendar;

                expiry.required = showCalendar;

                if (showCalendar) {

                    updatePreview();

                }

            }


            expiry.addEventListener('change', updatePreview);

            expiry.addEventListener('input', updatePreview);

            if (role) {
                role.addEventListener('change', updateVisibility);
            }

            action.addEventListener('change', updateVisibility);


            updateVisibility();

        });
    </script>
@endpush

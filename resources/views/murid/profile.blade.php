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
                Informasi akun dan data pribadi pembelajaran Anda.
            </p>
        </div>

        @if(session('info'))
            <div class="alert alert-info border-0 shadow-sm rounded-3 small">
                <i class="bi bi-info-circle me-1"></i> {{ session('info') }}
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success border-0 shadow-sm rounded-3 small">
                <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger border-0 shadow-sm rounded-3 small">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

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
                                <small class="text-muted d-block">Program Bahasa</small>
                                <span class="fw-semibold small">{{ $languageName }}</span>
                            </div>
                        </div>

                    </div>

                </div>

            </div>

            {{-- RIGHT COLUMN --}}
            <div class="col-12 col-lg-8">

                {{-- FORM DATA PRIBADI (BAGIAN 1) --}}
                <div class="bg-white border rounded-4 shadow-sm p-4 mb-4">

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-bold mb-0">
                            <i class="bi bi-person-vcard me-2 text-primary"></i>
                            Informasi Pribadi
                        </h5>
                        @if(!empty($needsOnboarding) && $needsOnboarding)
                            <span class="badge bg-warning text-dark">Wajib Dilengkapi</span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('murid.profile.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">

                            <div class="col-md-6">
                                <label class="form-label small text-muted">First Name <span class="text-danger">*</span></label>
                                <input type="text" name="first_name" class="form-control" required
                                    value="{{ old('first_name', $marketingRecord->first_name ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted">Last Name <span class="text-danger">*</span></label>
                                <input type="text" name="last_name" class="form-control" required
                                    value="{{ old('last_name', $marketingRecord->last_name ?? '') }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small text-muted">Gender <span class="text-danger">*</span></label>
                                @php $g = old('gender', $marketingRecord->gender ?? ''); @endphp
                                <select name="gender" class="form-select" required>
                                    <option value="">-- Pilih --</option>
                                    <option value="Laki-laki" @selected($g === 'Laki-laki')>Laki-laki</option>
                                    <option value="Perempuan" @selected($g === 'Perempuan')>Perempuan</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small text-muted">Mobile <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" class="form-control" required
                                    value="{{ old('mobile', $marketingRecord->phone ?? '') }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small text-muted">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required
                                    value="{{ old('email', $marketingRecord->email ?? $student->email) }}">
                            </div>

                            <div class="col-12">
                                <label class="form-label small text-muted">Address <span class="text-danger">*</span></label>
                                <textarea name="address" rows="2" class="form-control" required>{{ old('address', $marketingRecord->address ?? '') }}</textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted">City <span class="text-danger">*</span></label>
                                <input type="text" name="city" class="form-control" required
                                    value="{{ old('city', $marketingRecord->city ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted">Post code</label>
                                <input type="text" name="post_code" class="form-control"
                                    value="{{ old('post_code', $marketingRecord->post_code ?? '') }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small text-muted">Date of Birth <span class="text-danger">*</span></label>
                                <input type="date" id="birth_date" name="birth_date" class="form-control" required
                                    value="{{ old('birth_date', isset($marketingRecord->birth_date) ? \Illuminate\Support\Carbon::parse($marketingRecord->birth_date)->format('Y-m-d') : '') }}">
                            </div>

                            <div class="col-md-2">
                                <label class="form-label small text-muted">Age</label>
                                <input type="text" id="age_preview" class="form-control bg-light" readonly
                                    value="{{ $marketingRecord->age ?? '' }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted">Place of Birth <span class="text-danger">*</span></label>
                                <input type="text" name="place_of_birth" class="form-control" required
                                    value="{{ old('place_of_birth', $marketingRecord->place_of_birth ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted">National identification number <span class="text-danger">*</span></label>
                                <input type="text" name="national_id" class="form-control" required
                                    value="{{ old('national_id', $marketingRecord->national_id ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted">Religion</label>
                                <input type="text" name="religion" class="form-control"
                                    value="{{ old('religion', $marketingRecord->religion ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted">School / University / Company</label>
                                <input type="text" name="institution_name" class="form-control"
                                    value="{{ old('institution_name', $marketingRecord->institution_name ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted">Parent's Name</label>
                                <input type="text" name="parent_name" class="form-control"
                                    value="{{ old('parent_name', $marketingRecord->parent_name ?? '') }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small text-muted">Parent's Number</label>
                                <input type="text" name="parent_number" class="form-control"
                                    value="{{ old('parent_number', $marketingRecord->parent_number ?? '') }}">
                            </div>

                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="activate_parent_account"
                                        value="1" id="activate_parent_account"
                                        @checked(old('activate_parent_account', $marketingRecord->activate_parent_account ?? false))>
                                    <label class="form-check-label small" for="activate_parent_account">
                                        Activate the parent's account WhatsApp number
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                            <label class="form-label small text-muted d-block mb-1">
                             Who handles administration? <span class="text-danger">*</span>
                            </label>
                            @php $adminPic = old('administration_responsible', $marketingRecord->administration_responsible ?? ''); @endphp
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="administration_responsible"
                                        id="admin_self" value="self" required @checked($adminPic === 'self')>
                                    <label class="form-check-label small" for="admin_self">
                                        Myself
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="administration_responsible"
                                        id="admin_parent" value="parent" required @checked($adminPic === 'parent')>
                                    <label class="form-check-label small" for="admin_parent">
                                        Parent or guardian
                                    </label>
                                </div>
                            </div>
                        </div>

                           <div class="col-md-4 d-flex flex-column justify-content-end">
                            <label class="form-label small text-muted">Prior language study?</label>
                            <input type="text" name="any_basics" class="form-control"
                                placeholder="e.g., Course, Self-study, or No"
                                value="{{ old('any_basics', $marketingRecord->any_basics ?? '') }}">
                        </div>

                        <div class="col-md-4 d-flex flex-column justify-content-end">
                            <label class="form-label small text-muted">Current / last level</label>
                            <input type="text" name="last_level" class="form-control"
                                placeholder="e.g., Beginner, A1, N5"
                                value="{{ old('last_level', $marketingRecord->last_level ?? '') }}">
                        </div>

                        <div class="col-md-4 d-flex flex-column justify-content-end">
                            <label class="form-label small text-muted">Report card or certificate?</label>
                            @php $hasCert = old('has_certificate', $marketingRecord->has_certificate ?? ''); @endphp
                            <select name="has_certificate" class="form-select">
                                <option value="">-- Select --</option>
                                <option value="1" @selected((string)$hasCert === '1')>Yes</option>
                                <option value="0" @selected((string)$hasCert === '0')>No</option>
                            </select>
                        </div>

                        <div class="col-md-6 d-flex flex-column justify-content-end">
                            <label class="form-label small text-muted">Purpose of study</label>
                            <input type="text" name="purpose_of_study" class="form-control"
                                value="{{ old('purpose_of_study', $marketingRecord->purpose_of_study ?? '') }}">
                        </div>

                        <div class="col-md-6 d-flex flex-column justify-content-end">
                            <label class="form-label small text-muted">Why you choose Kukche Languages?</label>
                            <input type="text" name="why_choose_kukche" class="form-control"
                                value="{{ old('why_choose_kukche', $marketingRecord->why_choose_kukche ?? '') }}">
                        </div>

                        </div>

                        <div class="mt-4 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-save me-1"></i> Simpan Profil
                            </button>
                        </div>

                    </form>

                </div>

                {{-- INFO KURSUS & PENEMPATAN (READ-ONLY DARI MARKETING) --}}
                @if(!empty($marketingRecord) && ($marketingRecord->language_1 || $marketingRecord->registered_branch_1 || $marketingRecord->schedule))
                    <div class="bg-white border rounded-4 shadow-sm p-4 mb-4">
                        <h5 class="fw-bold mb-4">
                            <i class="bi bi-journal-bookmark me-2 text-primary"></i>
                            Informasi Program & Penempatan
                        </h5>
                        <div class="row g-3 small">
                            <div class="col-md-6">
                                <label class="text-muted d-block">Bahasa / Program</label>
                                <span class="fw-semibold">{{ $marketingRecord->language_1 ?? '-' }} / {{ $marketingRecord->program_1 ?? '-' }}</span>
                            </div>
                            <div class="col-md-6">
                                <label class="text-muted d-block">Cabang</label>
                                <span class="fw-semibold">{{ $marketingRecord->registered_branch_1 ?? '-' }}</span>
                            </div>
                            <div class="col-md-6">
                                <label class="text-muted d-block">Level</label>
                                <span class="fw-semibold">{{ $marketingRecord->level ?? '-' }}</span>
                            </div>
                            <div class="col-md-6">
                                <label class="text-muted d-block">Jadwal</label>
                                <span class="fw-semibold">{{ $marketingRecord->schedule ?? '-' }}</span>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- MEMBERSHIP INFORMATION --}}
                <div class="bg-white border rounded-4 shadow-sm p-4">

                    <h5 class="fw-bold mb-4">
                        <i class="bi bi-shield-check me-2 text-primary"></i>
                        Informasi Keanggotaan
                    </h5>

                    <div class="row g-4">

                        <div class="col-md-6">
                            <label class="form-label small text-muted">Status Akses</label>
                            <div>
                                <span class="badge bg-{{ $statusColors[$status] ?? 'secondary' }}">
                                    {{ $statusLabels[$status] ?? '-' }}
                                </span>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small text-muted">Akses Berlaku Sampai</label>
                            <div class="fw-semibold">
                                {{ $student->access_expires_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') ??
                                    ($student->is_active ? 'Tanpa batas waktu' : 'Belum ditetapkan') }}
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small text-muted">Terdaftar Sejak</label>
                            <div class="fw-semibold">
                                {{ $student->created_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y') ?? '-' }}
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

    <script src="{{ asset('js/murid-profile-age.js') }}"></script>

@endsection

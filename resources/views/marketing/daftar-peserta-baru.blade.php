@extends('layouts.lms')

@php
    $editing = !empty($isEdit) && !empty($peserta);
    $pageHeading = $editing ? 'Edit Peserta Baru (Student Academic System)' : 'Daftar Peserta Baru (Student Academic System)';
    $actionUrl = $editing ? route('marketing.peserta-baru.update', $peserta->id) : route('marketing.peserta-baru.store');
@endphp

@section('title', $editing ? 'Edit Peserta Baru' : 'Daftar Peserta Baru')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="mb-1 fw-bold">{{ $pageHeading }}</h4>
            <p class="text-muted small mb-0">Tanda <span class="text-danger fw-bold">*</span> wajib diisi.</p>
        </div>
        <a href="{{ route('marketing.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            Kembali ke Dashboard
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1">Periksa kembali inputan yang wajib diisi:</div>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form action="{{ $actionUrl }}" method="POST">
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" class="form-control form-control-sm" value="{{ old('first_name', $peserta->first_name ?? '') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" class="form-control form-control-sm" value="{{ old('last_name', $peserta->last_name ?? '') }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Gender <span class="text-danger">*</span></label>
                        <select name="gender" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Gender --</option>
                            <option value="Male" @selected(old('gender', $peserta->gender ?? '') === 'Male')>Male</option>
                            <option value="Female" @selected(old('gender', $peserta->gender ?? '') === 'Female')>Female</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mobile (HP Utama) <span class="text-danger">*</span></label>
                        <input type="text" name="mobile" class="form-control form-control-sm" value="{{ old('mobile', $peserta->phone ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email', $peserta->email ?? '') }}" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Address <span class="text-danger">*</span></label>
                        <textarea name="address" rows="2" class="form-control form-control-sm" required>{{ old('address', $peserta->address ?? '') }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">City <span class="text-danger">*</span></label>
                        <input type="text" name="city" class="form-control form-control-sm" value="{{ old('city', $peserta->city ?? '') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Post code <span class="text-danger">*</span></label>
                        <input type="text" name="post_code" class="form-control form-control-sm" value="{{ old('post_code', $peserta->post_code ?? '') }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Date of Birth <span class="text-danger">*</span></label>
                        <input type="date" name="birth_date" class="form-control form-control-sm" value="{{ old('birth_date', optional($peserta->birth_date ?? null)->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Place of Birth <span class="text-danger">*</span></label>
                        <input type="text" name="place_of_birth" class="form-control form-control-sm" value="{{ old('place_of_birth', $peserta->place_of_birth ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">National identification number <span class="text-danger">*</span></label>
                        <input type="text" name="national_id" class="form-control form-control-sm" value="{{ old('national_id', $peserta->national_id ?? '') }}" required>
                    </div>

                    <div class="col-md-6">
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="activate_parent_account" value="1" id="activateParentAccount" @checked(old('activate_parent_account', $peserta->activate_parent_account ?? false))>
                            <label class="form-check-label small fw-semibold" for="activateParentAccount">
                                Activate the parent's account
                            </label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">WhatsApp number <span class="text-muted fw-normal">(kosongkan jika sama dengan Mobile)</span></label>
                        <input type="text" name="whatsapp_number" class="form-control form-control-sm" value="{{ old('whatsapp_number', $peserta->whatsapp_number ?? '') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Where do you know about Kukche Languages</label>
                        <input type="text" name="known_from" class="form-control form-control-sm" value="{{ old('known_from', $peserta->known_from ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Purpose of study</label>
                        <input type="text" name="purpose_of_study" class="form-control form-control-sm" value="{{ old('purpose_of_study', $peserta->purpose_of_study ?? '') }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Why you choose Kukche Languages?</label>
                        <textarea name="why_choose_kukche" rows="2" class="form-control form-control-sm">{{ old('why_choose_kukche', $peserta->why_choose_kukche ?? '') }}</textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Any basics?</label>
                        <input type="text" name="any_basics" class="form-control form-control-sm" value="{{ old('any_basics', $peserta->any_basics ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Age <span class="text-danger">*</span></label>
                        <input type="number" name="age" min="1" max="120" class="form-control form-control-sm" value="{{ old('age', $peserta->age ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Online / Offline <span class="text-danger">*</span></label>
                        <select name="learning_mode" class="form-select form-select-sm" required>
                            <option value="">-- Pilih --</option>
                            <option value="Online" @selected(old('learning_mode', $peserta->learning_mode ?? '') === 'Online')>Online</option>
                            <option value="Offline" @selected(old('learning_mode', $peserta->learning_mode ?? '') === 'Offline')>Offline</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Reguler/Premiere <span class="text-danger">*</span></label>
                        <select name="class_tier" class="form-select form-select-sm" required>
                            <option value="">-- Pilih --</option>
                            <option value="Reguler" @selected(old('class_tier', $peserta->class_tier ?? '') === 'Reguler')>Reguler</option>
                            <option value="Premiere" @selected(old('class_tier', $peserta->class_tier ?? '') === 'Premiere')>Premiere</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Registration Date <span class="text-danger">*</span></label>
                        <input type="date" name="registration_date" class="form-control form-control-sm" value="{{ old('registration_date', optional($peserta->registration_date ?? null)->format('Y-m-d') ?: now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">School / University / Company</label>
                        <input type="text" name="institution_name" class="form-control form-control-sm" value="{{ old('institution_name', $peserta->institution_name ?? '') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Languages 1 <span class="text-danger">*</span></label>
                        <input type="text" name="language_1" class="form-control form-control-sm" value="{{ old('language_1', $peserta->language_1 ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Program 1 <span class="text-danger">*</span></label>
                        <input type="text" name="program_1" class="form-control form-control-sm" value="{{ old('program_1', $peserta->program_1 ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Speed 1 <span class="text-danger">*</span></label>
                        <input type="text" name="speed_1" class="form-control form-control-sm" value="{{ old('speed_1', $peserta->speed_1 ?? '') }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Package Type 1 <span class="text-danger">*</span></label>
                        <input type="text" name="package_type_1" class="form-control form-control-sm" value="{{ old('package_type_1', $peserta->package_type_1 ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Registered Branch 1 <span class="text-danger">*</span></label>
                        <select name="registered_branch_1" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Cabang --</option>
                            <option value="Pajajaran" @selected(old('registered_branch_1', $peserta->registered_branch_1 ?? '') === 'Pajajaran')>Pajajaran</option>
                            <option value="Sholeh Iskandar" @selected(old('registered_branch_1', $peserta->registered_branch_1 ?? '') === 'Sholeh Iskandar')>Sholeh Iskandar</option>
                            <option value="Pondok Indah" @selected(old('registered_branch_1', $peserta->registered_branch_1 ?? '') === 'Pondok Indah')>Pondok Indah</option>
                            <option value="Fatmawati" @selected(old('registered_branch_1', $peserta->registered_branch_1 ?? '') === 'Fatmawati')>Fatmawati</option>
                            <option value="Taman Palem" @selected(old('registered_branch_1', $peserta->registered_branch_1 ?? '') === 'Taman Palem')>Taman Palem</option>
                            <option value="Kelapa Gading" @selected(old('registered_branch_1', $peserta->registered_branch_1 ?? '') === 'Kelapa Gading')>Kelapa Gading</option>
                            <option value="Riau" @selected(old('registered_branch_1', $peserta->registered_branch_1 ?? '') === 'Riau')>Riau</option>
                            <option value="Paskal" @selected(old('registered_branch_1', $peserta->registered_branch_1 ?? '') === 'Paskal')>Paskal</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Level <span class="text-danger">*</span></label>
                        <input type="text" name="level" class="form-control form-control-sm" value="{{ old('level', $peserta->level ?? '') }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control form-control-sm" value="{{ old('start_date', optional($peserta->start_date ?? null)->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Schedule <span class="text-danger">*</span></label>
                        <input type="text" name="schedule" class="form-control form-control-sm" value="{{ old('schedule', $peserta->schedule ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Source Information</label>
                        <input type="text" name="source_information" class="form-control form-control-sm" value="{{ old('source_information', $peserta->source_information ?? '') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Religion <span class="text-danger">*</span></label>
                        <input type="text" name="religion" class="form-control form-control-sm" value="{{ old('religion', $peserta->religion ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Parent's Name <span class="text-danger">*</span></label>
                        <input type="text" name="parent_name" class="form-control form-control-sm" value="{{ old('parent_name', $peserta->parent_name ?? '') }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Parent's Number <span class="text-danger">*</span></label>
                        <input type="text" name="parent_number" class="form-control form-control-sm" value="{{ old('parent_number', $peserta->parent_number ?? '') }}" required>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a href="{{ route('marketing.dashboard') }}" class="btn btn-light border btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        {{ $editing ? 'Simpan Perubahan' : 'Simpan Peserta Baru' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
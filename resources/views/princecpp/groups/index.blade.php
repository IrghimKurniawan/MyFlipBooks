@extends('layouts.lms')

@section('title', 'Kelola Grup')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
@endpush

@section('content')

    <div class="cpp-module">

        <div class="cpp-page-heading">

            <div>
                <h1>Kelola Grup</h1>
                <p>{{ $groups->total() }} grup pembelajaran</p>
            </div>

            <a href="{{ route('princecpp.groups.create', [], false) }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Buat Grup
            </a>

        </div>

        @php
            $languageLabels = config('folder.languages', []);
            $recordsByEmail = $studentRecordsByEmail ?? collect();
        @endphp

        <section class="cpp-surface cpp-list">

            @if ($errors->any())
                <div class="alert alert-danger m-3">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="cpp-table-scroll">

                <table class="cpp-data-table cpp-group-table">

                    <thead>
                        <tr>
                            <th>Nama Grup</th>
                            <th>Pengajar</th>
                            <th>Peserta</th>
                            <th>Bahasa Peserta</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($groups as $group)
                            @php
                                $studentEmailKey = strtolower(trim((string) ($group->student?->email ?? '')));
                                $record = $recordsByEmail[$studentEmailKey] ?? null;
                            @endphp
                            <tr>

                                <td class="cpp-book-title">
                                    {{ $group->name }}
                                </td>

                                <td>
                                    <strong>
                                        {{ $group->teacher?->name ?? 'Akun tidak tersedia' }}
                                    </strong>

                                    <small class="cpp-email">
                                        {{ $group->teacher?->email }}
                                    </small>
                                </td>

                                <td>
                                    <strong>
                                        {{ $group->student?->name ?? 'Akun tidak tersedia' }}
                                    </strong>

                                    <small class="cpp-email">
                                        {{ $group->student?->email }}
                                    </small>
                                </td>

                                <td>
                                    {{ $languageLabels[$group->student?->language ?? ''] ?? ($group->student?->language ?: '-') }}
                                </td>

                                <td>
                                    {{ $group->created_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y') ?? '-' }}
                                </td>

                                <td>

                                    <div class="cpp-row-actions">

                                        @if ($record)
                                            <button type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#detailGrupPesertaModal{{ $group->id }}"
                                                title="Detail Lengkap">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        @endif

                                        <a href="{{ route('princecpp.groups.edit', $group, false) }}"
                                            class="btn btn-sm btn-outline-secondary" title="Edit Grup">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form method="POST"
                                            action="{{ route('princecpp.groups.destroy', $group, false) }}"
                                            onsubmit="return confirm('Hapus grup ini? Akun pengajar dan peserta tidak ikut dihapus.')">

                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Grup">
                                                <i class="bi bi-trash"></i>
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="cpp-empty-state">
                                    <i class="bi bi-people"></i>
                                    Belum ada grup pembelajaran.
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                </table>

            </div>

            @if ($groups->hasPages())
                <div class="cpp-pagination">
                    {{ $groups->links('pagination::bootstrap-5') }}
                </div>
            @endif

        </section>

    </div>

    @foreach ($groups as $group)
        @php
            $studentEmailKey = strtolower(trim((string) ($group->student?->email ?? '')));
            $row = $recordsByEmail[$studentEmailKey] ?? null;
        @endphp
        @if ($row)
            @php
                $fullName = $row->full_name ?: trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')) ?: ($group->student?->name ?? '-');
                $rolesText = $row->sent_to_role ?: (is_array($row->assigned_roles) ? implode(', ', $row->assigned_roles) : ($row->assigned_roles ?? '-'));
            @endphp
            <div class="modal fade" id="detailGrupPesertaModal{{ $group->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h6 class="modal-title fw-bold">Detail Lengkap: {{ $fullName }}</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body small">
                            <h6 class="fw-bold text-primary border-bottom pb-1 mb-3">Bagian 1: Data Personal (Profil Murid)</h6>
                            <div class="row g-2 mb-4">
                                <div class="col-md-4"><span class="text-muted d-block">First Name</span><span class="fw-semibold">{{ $row->first_name ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Last Name</span><span class="fw-semibold">{{ $row->last_name ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Gender / Usia</span><span class="fw-semibold">{{ $row->gender ?? '-' }} / {{ $row->age ? $row->age . ' th' : '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Mobile (HP Utama)</span><span class="fw-semibold">{{ $row->phone ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">WhatsApp Number</span><span class="fw-semibold">{{ $row->whatsapp_number ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Email</span><span class="fw-semibold">{{ $row->email ?? '-' }}</span></div>
                                <div class="col-md-8"><span class="text-muted d-block">Address</span><span class="fw-semibold">{{ $row->address ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">City / Post Code</span><span class="fw-semibold">{{ $row->city ?? '-' }} {{ $row->post_code ?? '' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Place / Date of Birth</span><span class="fw-semibold">{{ $row->place_of_birth ?? '-' }}, {{ optional($row->birth_date)->format('d/m/Y') ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">National ID (NIK)</span><span class="fw-semibold">{{ $row->national_id ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Religion</span><span class="fw-semibold">{{ $row->religion ?? '-' }}</span></div>
                                <div class="col-md-6"><span class="text-muted d-block">School / University / Company</span><span class="fw-semibold">{{ $row->institution_name ?? '-' }}</span></div>
                                <div class="col-md-6"><span class="text-muted d-block">Parent's Name / Number</span><span class="fw-semibold">{{ $row->parent_name ?? '-' }} / {{ $row->parent_number ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Any Basics?</span><span class="fw-semibold">{{ $row->any_basics ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Purpose of Study</span><span class="fw-semibold">{{ $row->purpose_of_study ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Why Choose Kukche</span><span class="fw-semibold">{{ $row->why_choose_kukche ?? '-' }}</span></div>
                            </div>

                            <h6 class="fw-bold text-primary border-bottom pb-1 mb-3">Bagian 2: Data Kursus, Cabang &amp; Atribusi Marketing</h6>
                            <div class="row g-2">
                                <div class="col-md-6"><span class="text-muted d-block">Where do you know about Kukche Languages</span><span class="fw-semibold">{{ $row->known_from ?? '-' }}</span></div>
                                <div class="col-md-6"><span class="text-muted d-block">Source Information</span><span class="fw-semibold">{{ $row->source_information ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Online / Offline</span><span class="fw-semibold">{{ $row->learning_mode ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Reguler / Premiere</span><span class="fw-semibold">{{ $row->class_tier ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Registration Date</span><span class="fw-semibold">{{ optional($row->registration_date)->format('d/m/Y') ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Languages 1</span><span class="fw-semibold">{{ $row->language_1 ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Program 1</span><span class="fw-semibold">{{ $row->program_1 ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Speed 1</span><span class="fw-semibold">{{ $row->speed_1 ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Package Type 1</span><span class="fw-semibold">{{ $row->package_type_1 ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Registered Branch 1</span><span class="fw-semibold">{{ $row->registered_branch_1 ?? ($row->branch ?? '-') }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Level</span><span class="fw-semibold">{{ $row->level ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Start Date</span><span class="fw-semibold">{{ optional($row->start_date)->format('d/m/Y') ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Schedule</span><span class="fw-semibold">{{ $row->schedule ?? '-' }}</span></div>
                                <div class="col-md-4"><span class="text-muted d-block">Status / Role Tujuan</span><span class="fw-semibold">{{ $row->status ?? '-' }} ({{ $rolesText ?: '-' }})</span></div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endforeach

@endsection
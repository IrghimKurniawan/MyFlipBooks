<div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="mb-0 fw-bold">
                <i class="bi bi-person-lines-fill me-2 text-primary"></i>
                Detail Profil & Data Kursus Peserta Baru
            </h6>
            <div class="text-muted small">Semua isian profil murid dan data kursus/atribusi dari Marketing.</div>
        </div>
        <span class="badge bg-primary-subtle text-primary">{{ ($assignedStudents ?? collect())->count() }} data</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Nama Peserta</th>
                    <th>No. HP / WA</th>
                    <th>Usia / NIK</th>
                    <th>Cabang</th>
                    <th>Program & Level</th>
                    <th>Jadwal & Mulai</th>
                    <th>Status</th>
                    <th>Role Tujuan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse (($assignedStudents ?? collect()) as $row)
                    @php
                        $fullName = $row->full_name ?: trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')) ?: '-';
                        $isComplete = ($row->status ?? '') === 'siap_assign' && !empty($row->language_1) && !empty($row->registered_branch_1);
                        $rolesText = $row->sent_to_role ?: (is_array($row->assigned_roles) ? implode(', ', $row->assigned_roles) : ($row->assigned_roles ?? '-'));
                    @endphp
                    <tr>
                        <td class="fw-semibold">
                            {{ $fullName }}
                            <div class="text-muted fw-normal">{{ $row->email ?? '-' }}</div>
                        </td>
                        <td>
                            {{ $row->phone ?? '-' }}
                            @if (!empty($row->whatsapp_number) && $row->whatsapp_number !== $row->phone)
                                <div class="text-muted">WA: {{ $row->whatsapp_number }}</div>
                            @endif
                        </td>
                        <td>
                            {{ $row->age ? $row->age . ' th' : '-' }}
                            <div class="text-muted">{{ $row->national_id ?? '-' }}</div>
                        </td>
                        <td>{{ $row->registered_branch_1 ?? ($row->branch ?? '-') }}</td>
                        <td>
                            {{ $row->language_program ?? trim(($row->language_1 ?? '') . ' ' . ($row->program_1 ?? '')) ?: '-' }}
                            <div class="text-muted">Level: {{ $row->level ?? '-' }}</div>
                        </td>
                        <td>
                            {{ $row->schedule ?? '-' }}
                            <div class="text-muted">Mulai: {{ optional($row->start_date)->format('d/m/Y') ?? '-' }}</div>
                        </td>
                        <td>
                            @if ($isComplete)
                                <span class="badge bg-success">Lengkap / Siap Assign</span>
                            @else
                                <span class="badge bg-warning text-dark">{{ $row->status ?? 'menunggu_marketing' }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary">{{ $rolesText ?: '-' }}</span>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailPesertaModal{{ $row->id }}">
                                Detail Lengkap
                            </button>
                        </td>
                    </tr>

                    {{-- MODAL DETAIL LENGKAP SEMUA PERTANYAAN MARKETING & PROFIL --}}
                    <div class="modal fade" id="detailPesertaModal{{ $row->id }}" tabindex="-1" aria-hidden="true">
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

                                    <h6 class="fw-bold text-primary border-bottom pb-1 mb-3">Bagian 2: Data Kursus, Cabang & Atribusi Marketing</h6>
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
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            Belum ada data peserta baru dari Marketing.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
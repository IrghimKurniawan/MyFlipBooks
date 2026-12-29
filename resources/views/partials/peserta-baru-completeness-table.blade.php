@php
    $roleKey = strtolower((string) ($targetRole ?? 'aa'));
    $roleLabel = strtoupper($roleKey);

    $hasAssignedRoles = \Illuminate\Support\Facades\Schema::hasColumn('marketing_records', 'assigned_roles');
    $hasAssignedRole  = \Illuminate\Support\Facades\Schema::hasColumn('marketing_records', 'assigned_role');
    $hasSentToRole    = \Illuminate\Support\Facades\Schema::hasColumn('marketing_records', 'sent_to_role');
    $hasEventDate     = \Illuminate\Support\Facades\Schema::hasColumn('marketing_records', 'event_date');

    $query = \App\Models\MarketingRecord::query()
        ->where('record_type', 'student_registration');

    if ($hasAssignedRoles || $hasAssignedRole || $hasSentToRole) {
        $query->where(function ($q) use ($roleKey, $hasAssignedRoles, $hasAssignedRole, $hasSentToRole) {
            $applied = false;
            if ($hasAssignedRoles) {
                $q->whereNull('assigned_roles')
                  ->orWhere('assigned_roles', '')
                  ->orWhere('assigned_roles', 'like', '%' . $roleKey . '%');
                $applied = true;
            }
            if ($hasAssignedRole) {
                $method = $applied ? 'orWhere' : 'where';
                $q->$method('assigned_role', $roleKey)->orWhere('assigned_role', 'auto');
                $applied = true;
            }
            if ($hasSentToRole) {
                $method = $applied ? 'orWhere' : 'where';
                $q->$method('sent_to_role', 'like', '%' . $roleKey . '%');
            }
        });
    }

    if ($hasEventDate) {
        $query->latest('event_date');
    }

    $students = $query->latest('id')->limit(100)->get();

    $completeCount = 0;
    $incompleteCount = 0;
    $rowsWithStatus = $students->map(function ($s) use (&$completeCount, &$incompleteCount) {
        $required = [
            'Nama' => $s->full_name ?? null,
            'WA/HP' => $s->phone ?? null,
            'Email' => $s->email ?? null,
            'Cabang' => $s->branch ?? ($s->registered_branch_1 ?? null),
            'Program' => $s->language_program ?? ($s->program_1 ?? null),
            'Tanggal Masuk' => $s->event_date ?? $s->registration_date ?? null,
        ];
        $missing = [];
        foreach ($required as $label => $val) {
            if (blank($val)) {
                $missing[] = $label;
            }
        }
        $isComplete = count($missing) === 0;
        if ($isComplete) {
            $completeCount++;
        } else {
            $incompleteCount++;
        }
        return [
            'student' => $s,
            'missing' => $missing,
            'is_complete' => $isComplete,
        ];
    });
@endphp

<div class="card border-0 shadow-sm rounded-4 mt-4 mb-3">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h6 class="fw-bold mb-0">Detail Profil Peserta Baru ({{ $roleLabel }})</h6>
                <div class="text-muted small">
                    Cek kelengkapan data profil peserta baru sebelum ditindaklanjuti (tanpa data transaksi/closing).
                </div>
            </div>
            <div class="d-flex gap-2 small">
                <span class="badge bg-light text-dark border rounded-pill px-2 py-1">
                    Total: {{ $rowsWithStatus->count() }}
                </span>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">
                    Lengkap: {{ $completeCount }}
                </span>
                <span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-2 py-1">
                    Belum Lengkap: {{ $incompleteCount }}
                </span>
            </div>
        </div>

        <div class="table-responsive" style="max-height: 360px; overflow: auto;">
            <table class="table table-sm table-bordered table-hover align-middle mb-0" style="font-size: 0.8rem;">
                <thead class="table-light">
                    <tr>
                        <th>Nama Peserta</th>
                        <th>No. HP / WA</th>
                        <th>Email</th>
                        <th>Cabang</th>
                        <th>Program / Bahasa</th>
                        <th>Tanggal Masuk</th>
                        <th>Status Kelengkapan</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rowsWithStatus as $item)
                        @php
                            $s = $item['student'];
                            $missing = $item['missing'];
                            $fullName = $s->full_name ?: trim(($s->first_name ?? '') . ' ' . ($s->last_name ?? '')) ?: '-';
                            $rolesText = $s->sent_to_role ?: (is_array($s->assigned_roles) ? implode(', ', $s->assigned_roles) : ($s->assigned_roles ?? '-'));
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $fullName }}</td>
                            <td>{{ $s->phone ?: '-' }}</td>
                            <td>{{ $s->email ?: '-' }}</td>
                            <td>{{ $s->branch ?? ($s->registered_branch_1 ?? '-') }}</td>
                            <td>{{ $s->language_program ?? ($s->program_1 ?? '-') }}</td>
                            <td>{{ optional($s->event_date ?? $s->registration_date ?? $s->created_at)->format('d M Y') ?: '-' }}</td>
                            <td>
                                @if ($item['is_complete'])
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        Lengkap
                                    </span>
                                @else
                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle" title="{{ implode(', ', $missing) }}">
                                        Kurang: {{ implode(', ', $missing) }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-center text-nowrap">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2"
                                        data-bs-toggle="modal" data-bs-target="#detailPesertaModal{{ $roleKey }}_{{ $s->id }}">
                                        Detail Lengkap
                                    </button>

                                    @if ($roleKey === 'cpp')
                                        @if ($item['is_complete'])
                                            <form method="POST"
                                                action="{{ route('princecpp.groups.generate-from-student', $s->id, false) }}"
                                                class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-sm py-0 px-2">
                                                    <i class="bi bi-magic me-1"></i> Kelola Grup
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" class="btn btn-secondary btn-sm py-0 px-2" disabled
                                                title="Lengkapi data dulu sebelum generate grup">
                                                Kelola Grup
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-3">
                                Belum ada profil peserta baru untuk {{ $roleLabel }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach ($rowsWithStatus as $item)
    @php
        $row = $item['student'];
        $fullName = $row->full_name ?: trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')) ?: '-';
        $rolesText = $row->sent_to_role ?: (is_array($row->assigned_roles) ? implode(', ', $row->assigned_roles) : ($row->assigned_roles ?? '-'));
    @endphp
    <div class="modal fade" id="detailPesertaModal{{ $roleKey }}_{{ $row->id }}" tabindex="-1" aria-hidden="true">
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
@endforeach

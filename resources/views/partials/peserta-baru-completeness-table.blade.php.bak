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
                $q->$method('sent_to_role', $roleKey);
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
            'Tanggal Masuk' => $s->event_date ?? null,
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
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rowsWithStatus as $item)
                        @php
                            $s = $item['student'];
                            $missing = $item['missing'];
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $s->full_name ?: '-' }}</td>
                            <td>{{ $s->phone ?: '-' }}</td>
                            <td>{{ $s->email ?: '-' }}</td>
                            <td>{{ $s->branch ?? ($s->registered_branch_1 ?? '-') }}</td>
                            <td>{{ $s->language_program ?? ($s->program_1 ?? '-') }}</td>
                            <td>{{ optional($s->event_date ?? $s->created_at)->format('d M Y') ?: '-' }}</td>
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-3">
                                Belum ada profil peserta baru untuk {{ $roleLabel }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
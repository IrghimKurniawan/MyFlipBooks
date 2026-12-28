@extends('layouts.lms')

@section('title', 'Dashboard SC Marketing')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1">Dashboard SC Marketing</h4>
            <div class="text-muted small">Penerimaan dan kelengkapan data peserta baru sebelum dikirim ke Manager Marketing.</div>
        </div>
        <div class="d-flex gap-2">
            @if (Route::has('marketing.peserta-baru.create'))
                <a href="{{ route('marketing.peserta-baru.create', ['manual' => 1]) }}" class="btn btn-primary btn-sm">
                    + Input Peserta Baru
                </a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Peserta</div>
                    <div class="fs-4 fw-bold">{{ $total }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Draft SC</div>
                    <div class="fs-4 fw-bold text-secondary">{{ $draftSc }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Menunggu Manager</div>
                    <div class="fs-4 fw-bold text-warning">{{ $pendingMarketing }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Di CPP / Approved</div>
                    <div class="fs-4 fw-bold text-success">{{ $assignedCpp + $approvedCpp }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <form method="GET" action="{{ route('sc-marketing.dashboard') }}" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama, WA, atau email...">
                </div>
                <div class="col-md-3">
                    <select name="branch" class="form-select form-select-sm">
                        <option value="">Semua Cabang</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b }}" @selected(request('branch') === $b)>{{ $b }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-auto">
                    <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                    <a href="{{ route('sc-marketing.dashboard') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Nama Peserta</th>
                        <th>No. HP / WA</th>
                        <th>Email</th>
                        <th>Cabang</th>
                        <th>Status Alur</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $row)
                        @php
                            $st = $row->workflow_status ?? 'draft_sc';
                            $badgeMap = [
                                'draft_sc' => ['bg-secondary', 'Draft SC'],
                                'pending_marketing' => ['bg-warning text-dark', 'Menunggu Manager'],
                                'assigned_cpp' => ['bg-info text-dark', 'Di CPP'],
                                'approved_cpp' => ['bg-success', 'Approved CPP'],
                            ];
                            [$badgeClass, $badgeLabel] = $badgeMap[$st] ?? ['bg-light text-dark', ucfirst($st)];
                        @endphp
                        <tr>
                            <td class="fw-semibold">{{ $row->name ?? '-' }}</td>
                            <td>{{ $row->phone ?? '-' }}</td>
                            <td>{{ $row->email ?? '-' }}</td>
                            <td>{{ $row->branch ?? '-' }}</td>
                            <td><span class="badge {{ $badgeClass }}">{{ $badgeLabel }}</span></td>
                            <td class="text-end">
                                @if (Route::has('marketing.peserta-baru.edit'))
                                    <a href="{{ route('marketing.peserta-baru.edit', $row->id) }}" class="btn btn-sm btn-outline-primary">
                                        Lengkapi
                                    </a>
                                @endif
                                @if ($st === 'draft_sc')
                                    <form method="POST" action="{{ route('sc-marketing.peserta-baru.send-manager', $row->id) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-success">
                                            Kirim ke Manager
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Belum ada data peserta baru.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

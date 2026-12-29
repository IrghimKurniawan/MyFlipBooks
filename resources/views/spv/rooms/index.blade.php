@extends('layouts.lms')

@section('title', 'Daftar Ruangan')

@section('content')

    <div class="container-fluid py-3">

        {{-- HEADER --}}
        <div class="mb-4">

            <h3 class="fw-bold mb-1">Daftar Ruangan</h3>

            <p class="text-muted mb-0">
                Daftar ruangan Kukche Languages berdasarkan cabang.
            </p>

        </div>

        {{-- FILTER --}}
        <div class="card border-0 shadow-sm rounded-4 mb-4">

            <div class="card-body p-4">

                <form action="{{ route('spv.rooms.index', [], false) }}" method="GET">

                    <div class="row g-3 align-items-end">

                        <div class="col-md-5">

                            <label class="form-label fw-semibold" for="branch_id">
                                Cabang
                            </label>

                            <select name="branch_id" id="branch_id" class="form-select">

                                <option value="">Semua Cabang</option>

                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((string) $selectedBranch === (string) $branch->id)>

                                        {{ $branch->name }}

                                    </option>
                                @endforeach

                            </select>

                            @error('branch_id')
                                <small class="text-danger">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                        <div class="col-md-auto">

                            <button class="btn btn-primary" type="submit">

                                <i class="bi bi-funnel me-1"></i>
                                Filter

                            </button>

                            <a href="{{ route('spv.rooms.index', [], false) }}" class="btn btn-outline-secondary">
                                Reset
                            </a>

                        </div>

                    </div>

                </form>

            </div>

        </div>

        {{-- DAFTAR RUANGAN --}}
        <div class="card border-0 shadow-sm rounded-4">

            <div class="card-body p-4">

                <div class="d-flex justify-content-between align-items-center mb-4">

                    <h5 class="fw-bold mb-0">
                        <i class="bi bi-door-open me-2"></i>
                        Daftar Ruangan
                    </h5>

                    <span class="badge bg-light text-dark border">
                        {{ $rooms->total() }} Ruangan
                    </span>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>No.</th>
                                <th>Kode Ruangan</th>
                                <th>Nama Ruangan</th>
                                <th>Cabang</th>
                                <th>Kapasitas</th>
                                <th>Status</th>
                            </tr>

                        </thead>

                        <tbody>

                            @forelse ($rooms as $room)
                                <tr>

                                    <td>
                                        {{ $rooms->firstItem() + $loop->index }}
                                    </td>

                                    <td class="fw-semibold text-primary">
                                        {{ $room->code }}
                                    </td>

                                    <td class="fw-semibold">
                                        {{ $room->name }}
                                    </td>

                                    <td>
                                        {{ $room->branch?->name ?? '-' }}
                                    </td>

                                    <td>
                                        <i class="bi bi-people me-1 text-muted"></i>
                                        {{ $room->capacity }} Orang
                                    </td>

                                    <td>

                                        @if ($room->is_active)
                                            <span class="badge bg-success-subtle text-success">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">
                                                Nonaktif
                                            </span>
                                        @endif

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="6" class="text-center text-muted py-5">

                                        <i class="bi bi-door-closed fs-1"></i>

                                        <p class="mt-3 mb-0">
                                            Belum ada data ruangan.
                                        </p>

                                    </td>

                                </tr>
                            @endforelse

                        </tbody>

                    </table>

                </div>

                @if ($rooms->hasPages())
                    <div class="mt-3">
                        {{ $rooms->links('pagination::bootstrap-5') }}
                    </div>
                @endif

            </div>

        </div>

    </div>

@endsection

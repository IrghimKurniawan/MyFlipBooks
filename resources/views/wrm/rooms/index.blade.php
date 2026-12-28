@extends('layouts.lms')

@section('title', 'Master Data Ruangan')

@section('content')

    <div class="container-fluid py-3">

        {{-- HEADER --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

            <div>
                <h3 class="fw-bold mb-1">Master Data Ruangan</h3>
                <p class="text-muted mb-0">
                    Kelola data ruangan berdasarkan cabang.
                </p>
            </div>

            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#roomModal"
                @disabled($branches->isEmpty())>

                <i class="bi bi-plus-lg me-1"></i>
                Tambah Ruangan

            </button>

        </div>

        {{-- VALIDATION ERROR --}}
        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Periksa kembali inputan.</strong>

                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($branches->isEmpty())
            <div class="alert alert-warning">
                Belum ada data cabang.
                <a href="{{ route('wrm.cpp-group-options.index') }}">
                    Tambahkan cabang terlebih dahulu.
                </a>
            </div>
        @endif

        {{-- TABLE --}}
        <div class="card border-0 shadow-sm rounded-4">

            <div class="card-body p-4">

                <div class="d-flex justify-content-between align-items-center mb-4">

                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-door-open me-2 text-primary"></i>
                        Daftar Ruangan
                    </h6>

                    <span class="badge bg-light text-dark border">
                        {{ $rooms->total() }} Ruangan
                    </span>

                </div>

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th>No.</th>
                                <th>Kode</th>
                                <th>Nama Ruangan</th>
                                <th>Cabang</th>
                                <th>Kapasitas</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse ($rooms as $room)
                                <tr>

                                    <td>
                                        {{ $rooms->firstItem() + $loop->index }}
                                    </td>

                                    <td>
                                        <span class="fw-semibold text-primary">
                                            {{ $room->code }}
                                        </span>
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

                                    <td>

                                        <div class="d-flex justify-content-end gap-2">

                                            {{-- EDIT --}}
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal" data-bs-target="#roomModal"
                                                data-id="{{ $room->id }}" data-code="{{ $room->code }}"
                                                data-name="{{ $room->name }}" data-branch="{{ $room->branch_id }}"
                                                data-capacity="{{ $room->capacity }}"
                                                data-active="{{ $room->is_active ? 1 : 0 }}"
                                                data-action="{{ route('wrm.rooms.update', ['room' => $room->id], false) }}"
                                                aria-label="Edit ruangan">

                                                <i class="bi bi-pencil-square"></i>

                                            </button>

                                            {{-- DELETE --}}
                                            <form action="{{ route('wrm.rooms.destroy', ['room' => $room->id], false) }}"
                                                method="POST"
                                                onsubmit="return confirm('Yakin ingin menghapus ruangan ini?')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    aria-label="Hapus ruangan">

                                                    <i class="bi bi-trash"></i>

                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">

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
                    <div class="mt-4">
                        {{ $rooms->links('pagination::bootstrap-5') }}
                    </div>
                @endif

            </div>

        </div>

    </div>

    {{-- MODAL TAMBAH & EDIT --}}
    <div class="modal fade" id="roomModal" tabindex="-1" aria-labelledby="roomModalTitle" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content border-0 rounded-4">

                <form id="roomForm" action="{{ route('wrm.rooms.store', [], false) }}" method="POST">

                    @csrf

                    <input type="hidden" name="_method" id="roomMethod" value="PATCH" disabled>

                    <input type="hidden" name="_room_form" value="1">

                    <input type="hidden" name="_room_id" id="roomId">

                    <div class="modal-header">

                        <h5 class="modal-title fw-bold" id="roomModalTitle">
                            Tambah Ruangan
                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup">
                        </button>

                    </div>

                    <div class="modal-body p-4">

                        <div class="mb-3">

                            <label for="branch_id" class="form-label">
                                Cabang
                            </label>

                            <select name="branch_id" id="branch_id" class="form-select" required>

                                <option value="">Pilih Cabang</option>

                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">
                                        {{ $branch->name }}
                                    </option>
                                @endforeach

                            </select>

                        </div>

                        <div class="mb-3">

                            <label for="code" class="form-label">
                                Kode Ruangan
                            </label>

                            <input type="text" name="code" id="code" class="form-control" maxlength="50"
                                placeholder="Contoh: R01" required>

                        </div>

                        <div class="mb-3">

                            <label for="name" class="form-label">
                                Nama Ruangan
                            </label>

                            <input type="text" name="name" id="name" class="form-control" maxlength="100"
                                placeholder="Masukkan nama ruangan" required>

                        </div>

                        <div class="mb-3">

                            <label for="capacity" class="form-label">
                                Kapasitas
                            </label>

                            <input type="number" name="capacity" id="capacity" class="form-control" min="1"
                                step="1" placeholder="Jumlah orang" required>

                        </div>

                        <div>

                            <label for="is_active" class="form-label">
                                Status
                            </label>

                            <select name="is_active" id="is_active" class="form-select" required>

                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>

                            </select>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            Batal
                        </button>

                        <button type="submit" class="btn btn-primary">

                            <i class="bi bi-check-lg me-1"></i>
                            Simpan

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

@endsection

@push('scripts')
    @php
        $oldRoomForm =
            $errors->any() && old('_room_form') === '1'
                ? [
                    'id' => old('_room_id'),
                    'branch' => old('branch_id'),
                    'code' => old('code'),
                    'name' => old('name'),
                    'capacity' => old('capacity'),
                    'active' => old('is_active'),
                ]
                : null;
    @endphp

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const modal = document.getElementById('roomModal');
            const form = document.getElementById('roomForm');

            const title = document.getElementById('roomModalTitle');
            const method = document.getElementById('roomMethod');
            const roomId = document.getElementById('roomId');

            const storeUrl = {{ \Illuminate\Support\Js::from(route('wrm.rooms.store', [], false)) }};

            const branch = document.getElementById('branch_id');
            const code = document.getElementById('code');
            const name = document.getElementById('name');
            const capacity = document.getElementById('capacity');
            const active = document.getElementById('is_active');

            const oldInput = {{ \Illuminate\Support\Js::from($oldRoomForm) }};

            let restoreInput = false;

            modal.addEventListener('show.bs.modal', function(event) {

                const button = event.relatedTarget;
                const data = button?.dataset ?? {};

                form.reset();

                if (data.id) {

                    // MODE EDIT
                    title.textContent = 'Edit Ruangan';

                    form.action = data.action;
                    method.disabled = false;
                    roomId.value = data.id;

                    branch.value = data.branch;
                    code.value = data.code;
                    name.value = data.name;
                    capacity.value = data.capacity;
                    active.value = data.active;

                } else {

                    // MODE TAMBAH
                    title.textContent = 'Tambah Ruangan';

                    form.action = storeUrl;
                    method.disabled = true;
                    roomId.value = '';

                    branch.value = '';
                    active.value = '1';
                }

                // Kembalikan input jika validasi gagal
                if (restoreInput && oldInput) {

                    branch.value = oldInput.branch ?? '';
                    code.value = oldInput.code ?? '';
                    name.value = oldInput.name ?? '';
                    capacity.value = oldInput.capacity ?? '';
                    active.value = oldInput.active ?? '1';

                    restoreInput = false;
                }

            });

            // Buka kembali modal setelah validasi gagal
            if (oldInput) {

                const buttons = Array.from(
                    document.querySelectorAll(
                        '[data-bs-target="#roomModal"]'
                    )
                );

                const trigger = buttons.find(button =>
                    String(button.dataset.id ?? '') ===
                    String(oldInput.id ?? '')
                );

                if (trigger) {
                    restoreInput = true;
                    bootstrap.Modal.getOrCreateInstance(modal).show(trigger);
                }
            }

        });
    </script>
@endpush

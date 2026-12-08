@extends('layouts.lms')
@section('title', 'Assign Buku')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/assigned-books.css') }}">
@endpush
@section('content')
    <div class="ab-page">
        <div class="ab-heading">
            <div>
                <h3>Assign Buku</h3>
                <p>Berikan akses buku pembelajaran kepada {{ $admin ? 'pengajar dan peserta' : 'peserta' }}.</p>
            </div>
            <a href="{{ route('learning.books.index', [], false) }}" class="btn btn-outline-primary"><i
                    class="bi bi-book me-1"></i> Buku Pembelajaran</a>
        </div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        <div class="ab-panel mb-4">
            <h5 class="mb-3"><i class="bi bi-book me-2"></i>Assignment Baru</h5>
            @if ($books->isEmpty())
                <p class="text-muted">
                    {{ $admin ? 'Belum ada buku yang tersedia.' : 'Belum ada buku yang diberikan oleh WRM atau AA.' }}</p>
            @endif
            <form action="{{ route('book-assignments.store', [], false) }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="book_id">Pilih Buku *</label>
                    <select class="form-select" name="book_id" id="book_id" required>
                        <option value="">-- Pilih buku --</option>
                        @foreach ($books as $book)
                            <option value="{{ $book->id }}" @selected((string) old('book_id') === (string) $book->id)>{{ $book->title }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="form-label">Pilih Penerima *</label>
                <p class="small text-muted mb-2">Bisa memilih beberapa akun aktif sekaligus (maks. 200).</p>
                <div class="ab-recipients mb-3">
                    @foreach ($recipients->groupBy('role') as $role => $members)
                        <div class="ab-group-label">{{ $role === 'pengajar' ? 'Pengajar' : 'Murid / Peserta' }}</div>
                        @foreach ($members as $member)
                            <label class="ab-recipient" for="recipient-{{ $member->id }}">
                                <input type="checkbox" name="recipient_ids[]" class="form-check-input"
                                    value="{{ $member->id }}" id="recipient-{{ $member->id }}"
                                    @checked(in_array((string) $member->id, array_map('strval', (array) old('recipient_ids', [])), true))>
                                <span>{{ $member->name }}</span>
                            </label>
                        @endforeach
                    @endforeach
                    @if ($recipients->isEmpty())
                        <p class="text-muted m-2">Belum ada penerima aktif.</p>
                    @endif
                </div>

                {{-- DURASI AKSES BUKU --}}

                <div class="mb-3">
                    <label for="expires_at" class="form-label fw-semibold">
                        <i class="bi bi-calendar-event me-1"></i> Tanggal Berakhir Akses Buku <span
                            class="text-danger">*</span>
                    </label>

                    <div class="input-group">
                        <span class="input-group-text bg-white">
                            <i class="bi bi-calendar3 text-primary"></i>
                        </span>
                        <input type="date" id="expires_at" name="expires_at"
                            class="form-control @error('expires_at') is-invalid @enderror"
                            value="{{ old('expires_at', now()->addDays(30)->format('Y-m-d')) }}"
                            min="{{ now()->addDay()->format('Y-m-d') }}" max="{{ now()->addDays(365)->format('Y-m-d') }}"
                            required>
                    </div>

                    @error('expires_at')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror

                    <div class="form-text text-muted mt-1" id="duration-helper">
                        <i class="bi bi-info-circle me-1"></i>
                        Akses berlaku hingga pukul 23:59 WIB pada tanggal yang dipilih (<span id="duration-days-count"
                            class="fw-semibold text-primary">30 hari</span> dari hari ini).
                    </div>
                </div>

                <button class="btn btn-primary" type="submit" @disabled($books->isEmpty() || $recipients->isEmpty())><i
                        class="bi bi-person-plus me-1"></i> Assign Buku</button>
            </form>
        </div>
        <div class="ab-panel">
            <h5 class="mb-3">Daftar Assignment</h5>
            <p class="small text-muted">Assignment dari pengajar mengikuti assignment asal. Jika assignment asal dicabut,
                turunannya ikut dicabut.</p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>

                        <tr>

                            <th>Buku</th>

                            <th>Penerima</th>

                            <th>Role</th>

                            <th>Diberikan oleh</th>

                            <th>Sumber</th>

                            <th>Tanggal Assign</th>

                            <th>Berlaku Sampai</th>

                            <th>Status Durasi</th>

                            <th>Aksi</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse ($assignments as $assignment)
                            @php

                                $expiry = $assignment->expires_at
                                    ? \Illuminate\Support\Carbon::parse($assignment->expires_at)
                                    : null;

                                $expired = $expiry && $expiry->isPast();

                            @endphp

                            <tr>

                                {{-- BOOK --}}

                                <td>
                                    {{ $assignment->title }}
                                </td>


                                {{-- RECIPIENT --}}

                                <td>
                                    {{ $assignment->recipient_name }}
                                </td>


                                {{-- ROLE --}}

                                <td>

                                    <span class="badge bg-light text-dark">

                                        {{ ucfirst($assignment->recipient_role) }}

                                    </span>

                                </td>


                                {{-- ASSIGNED BY --}}

                                <td>
                                    {{ $assignment->grantor_name }}
                                </td>


                                {{-- SOURCE --}}

                                <td>

                                    {{ $assignment->parent_id ? 'Diteruskan Pengajar' : 'Staff' }}

                                </td>


                                {{-- CREATED AT --}}

                                <td>

                                    {{ \Illuminate\Support\Carbon::parse($assignment->created_at)->timezone('Asia/Jakarta')->format('d M Y, H:i') }}

                                </td>


                                {{-- EXPIRATION --}}

                                <td>

                                    @if ($expiry)
                                        <div class="ab-expiry">

                                            <i class="bi bi-calendar-event me-1"></i>

                                            {{ $expiry->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') }}

                                        </div>

                                        @unless ($expired)
                                            <small class="text-muted">

                                                Berakhir {{ $expiry->diffForHumans() }}

                                            </small>
                                        @endunless
                                    @else
                                        <span class="text-muted">

                                            Tanpa batas durasi

                                        </span>
                                    @endif

                                </td>


                                {{-- STATUS DURASI --}}

                                <td>

                                    @if ($expired)
                                        <span class="badge bg-danger">

                                            <i class="bi bi-clock-history me-1"></i>

                                            Expired

                                        </span>
                                    @else
                                        <span class="badge bg-success">

                                            <i class="bi bi-check-circle me-1"></i>

                                            Berlaku

                                        </span>
                                    @endif

                                </td>


                                {{-- ACTION --}}

                                <td>

                                    <form
                                        action="{{ route('book-assignments.destroy', ['assignmentId' => $assignment->id], false) }}"
                                        method="POST"
                                        onsubmit="return confirm(
                          'Cabut akses buku ini? Assignment turunannya juga akan dicabut.'
                      )">

                                        @csrf

                                        @method('DELETE')

                                        <button type="submit" class="btn btn-outline-danger btn-sm">

                                            <i class="bi bi-trash me-1"></i>

                                            {{ $expired ? 'Hapus' : 'Cabut Akses' }}

                                        </button>

                                    </form>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="9" class="text-center text-muted py-4">

                                    Belum ada assignment buku.

                                </td>

                            </tr>
                        @endforelse

                    </tbody>

                </table>
            </div>
            {{ $assignments->links('pagination::bootstrap-5') }}
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const expiresInput = document.getElementById('expires_at');
            const daysCountEl = document.getElementById('duration-days-count');

            if (expiresInput && daysCountEl) {
                const updateDurationLabel = () => {
                    if (!expiresInput.value) return;

                    const today = new Date();
                    today.setHours(0, 0, 0, 0);

                    const selectedDate = new Date(expiresInput.value + 'T00:00:00');
                    const diffTime = selectedDate - today;
                    const diffDays = Math.round(diffTime / (1000 * 60 * 60 * 24));

                    if (diffDays > 0) {
                        daysCountEl.textContent = `${diffDays} hari`;
                    } else {
                        daysCountEl.textContent = 'tanggal tidak valid';
                    }
                };

                expiresInput.addEventListener('change', updateDurationLabel);
                updateDurationLabel();
            }
        });
    </script>
@endsection

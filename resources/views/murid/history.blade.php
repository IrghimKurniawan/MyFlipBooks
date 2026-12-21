@extends('layouts.lms')

@section('title', 'History — Sudah Dikerjakan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/student-dashboard.css') }}">
@endpush

@section('content')
    @php
        $completedItems = collect($completedItems ?? ($completedTasks ?? []));
    @endphp

    <div class="student-dashboard">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-1">History — Sudah Dikerjakan</h4>
                <small class="text-muted">Riwayat tugas atau ujian yang sudah selesai dikerjakan.</small>
            </div>
            <a href="{{ route('murid.dashboard', [], false) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
        </div>

        <div class="student-panel">
            <div class="student-section-header">
                <div>
                    <h5>Sudah Dikerjakan</h5>
                    <p>Tugas atau ujian yang sudah selesai.</p>
                </div>

                <span class="badge bg-success-subtle text-success">
                    {{ $completedItems->count() }} Selesai
                </span>
            </div>

            @forelse ($completedItems as $item)
                @php
                    $itemTitle = data_get($item, 'title') ?? (data_get($item, 'name') ?? 'Tugas / Ujian');
                    $itemCategory = strtoupper((string) (data_get($item, 'type') ?? (data_get($item, 'category') ?? 'TUGAS')));
                    $completedAt = data_get($item, 'completed_at') ?? (data_get($item, 'submitted_at') ?? data_get($item, 'updated_at'));
                @endphp

                <div class="student-list-item">
                    <div class="student-list-icon green">
                        <i class="bi bi-check2-circle"></i>
                    </div>

                    <div class="student-list-content">
                        <h6>{{ $itemTitle }}</h6>

                        <small class="text-muted">
                            {{ $itemCategory }}
                            @if ($completedAt)
                                &bull; {{ \Illuminate\Support\Carbon::parse($completedAt)->timezone('Asia/Jakarta')->format('d M Y') }}
                            @endif
                        </small>
                    </div>

                    <span class="badge bg-success-subtle text-success">
                        Selesai
                    </span>
                </div>
            @empty
                <div class="student-empty">
                    <i class="bi bi-journal-check"></i>

                    <h6>Belum ada yang dikerjakan</h6>

                    <p>
                        Riwayat tugas atau ujian yang sudah selesai akan tampil di sini.
                    </p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
@extends('layouts.lms')

@section('title', 'Riwayat Aktivitas')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/cpp-module.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cpp-activity.css') }}">
@endpush

@section('content')

    @php
        $labels = [
            'code' => 'Kode Buku',
            'book_name' => 'Nama Buku',
            'minimum_stock' => 'Minimum Stock',
            'type' => 'Jenis Buku',
            'opening_stock' => 'Stok Awal',
            'stock_in' => 'Stok Masuk',
            'stock_out' => 'Stok Keluar',
            'ending_stock' => 'Stok Akhir',
            'selling_price' => 'Harga Jual',
            'total_selling_price' => 'Total Harga Jual',
            'vendor' => 'Vendor',
            'name' => 'Nama Grup',
            'branch' => 'Cabang',
            'language' => 'Bahasa',
            'class_type' => 'Jenis Kelas',
            'start_date' => 'Tanggal Mulai',
            'teacher_id' => 'ID Pengajar',
            'student_id' => 'ID Peserta',
            'book_created' => 'Buku Baru',
            'book_updated' => 'Buku Diperbarui',
            'book_unchanged' => 'Tidak Berubah',
        ];

        $formatValue = function ($key, $value) {
            if ($value === null || $value === '') {
                return '-';
            }

            if (in_array($key, ['selling_price', 'total_selling_price'], true) && is_numeric($value)) {
                return 'Rp ' . number_format((float) $value, (float) $value == floor((float) $value) ? 0 : 2, ',', '.');
            }

            if ($key === 'language') {
                return config('folder.languages', [])[$value] ?? $value;
            }

            return $value;
        };

        $changesByLog = [];

        foreach ($logs as $log) {
            $before = $log->old_values ?? [];
            $after = $log->new_values ?? [];

            $keys = array_unique(array_merge(array_keys($before), array_keys($after)));

            $changesByLog[$log->id] = array_values(
                array_filter($keys, fn($key) => ($before[$key] ?? null) !== ($after[$key] ?? null)),
            );
        }
    @endphp

    <div class="cpp-module cpp-activity-page">

        <div class="cpp-page-heading">
            <div>
                <h1>Riwayat Aktivitas</h1>
                <p>{{ $logs->total() }} aktivitas tercatat</p>
            </div>
        </div>

        <section class="cpp-surface">

            {{-- SEARCH DAN FILTER --}}

            <div class="activity-filter">

                <form method="GET" action="{{ route('princecpp.activities.index') }}" class="activity-filter-form">

                    <div class="activity-search">
                        <i class="bi bi-search"></i>

                        <input type="search" name="search" class="form-control"
                            placeholder="Cari buku, grup, atau pengguna..." value="{{ $search }}">
                    </div>

                    <select name="module" class="form-select">

                        <option value="">Semua Modul</option>

                        @foreach ($modules as $key => $label)
                            <option value="{{ $key }}" @selected($module === $key)>
                                {{ $label }}
                            </option>
                        @endforeach

                    </select>

                    <select name="action" class="form-select">

                        <option value="">Semua Aktivitas</option>

                        @foreach ($actions as $key => $label)
                            <option value="{{ $key }}" @selected($action === $key)>
                                {{ $label }}
                            </option>
                        @endforeach

                    </select>

                    <button type="submit" class="btn btn-primary">
                        Cari
                    </button>

                    <a href="{{ route('princecpp.activities.index') }}" class="btn btn-outline-secondary">
                        Reset
                    </a>

                </form>

            </div>

            {{-- TABEL AKTIVITAS --}}

            <div class="cpp-table-scroll">

                <table class="cpp-data-table cpp-activity-table">

                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Modul</th>
                            <th>Aktivitas</th>
                            <th>Data</th>
                            <th>Perubahan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($logs as $log)

                            @php
                                $before = $log->old_values ?? [];
                                $after = $log->new_values ?? [];
                                $changes = $changesByLog[$log->id];

                                $priority = ['stock_out', 'stock_in', 'ending_stock', 'opening_stock'];

                                $mainField =
                                    collect($priority)->first(fn($key) => in_array($key, $changes)) ??
                                    ($changes[0] ?? null);
                            @endphp

                            <tr>

                                <td class="text-nowrap">

                                    <span class="activity-date">
                                        {{ $log->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y') }}
                                    </span>

                                    <small class="activity-muted">
                                        {{ $log->created_at->copy()->timezone('Asia/Jakarta')->format('H:i') }}
                                        WIB
                                    </small>

                                </td>

                                <td>
                                    <span class="activity-user">
                                        {{ $log->actor_name }}
                                    </span>
                                </td>

                                <td>
                                    {{ $modules[$log->module] ?? $log->module }}

                                    @if ($log->source === 'excel')
                                        <small class="activity-muted">
                                            Via Excel
                                        </small>
                                    @endif
                                </td>

                                <td>

                                    <span class="activity-badge activity-{{ $log->action }}">

                                        {{ $actions[$log->action] ?? $log->action }}

                                    </span>

                                </td>

                                <td class="activity-subject">
                                    {{ $log->subject_label }}
                                </td>

                                <td>

                                    @if ($log->action === 'update' && $mainField)
                                        <small class="activity-muted">
                                            {{ $labels[$mainField] ?? $mainField }}
                                        </small>

                                        <div class="activity-change">

                                            <span class="activity-before">
                                                {{ $formatValue($mainField, $before[$mainField] ?? null) }}
                                            </span>

                                            <i class="bi bi-arrow-right"></i>

                                            <span class="activity-after">
                                                {{ $formatValue($mainField, $after[$mainField] ?? null) }}
                                            </span>

                                        </div>

                                        @if (count($changes) > 1)
                                            <small class="activity-muted">
                                                +{{ count($changes) - 1 }} perubahan lainnya
                                            </small>
                                        @endif
                                    @elseif ($log->action === 'create')
                                        <span>Data baru ditambahkan</span>
                                    @elseif ($log->action === 'delete')
                                        <span>Data dihapus</span>
                                    @elseif ($log->action === 'import')
                                        <span>
                                            {{ $after['book_created'] ?? 0 }} baru,
                                            {{ $after['book_updated'] ?? 0 }} diperbarui
                                        </span>
                                    @else
                                        <span>-</span>
                                    @endif

                                </td>

                                <td>

                                    <button type="button" class="activity-detail-btn" data-bs-toggle="modal"
                                        data-bs-target="#activityModal{{ $log->id }}">

                                        <i class="bi bi-eye"></i>
                                        Detail

                                    </button>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="7" class="cpp-empty-state">

                                    <i class="bi bi-clock-history"></i>
                                    Belum ada aktivitas yang ditemukan.

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            @if ($logs->hasPages())
                <div class="cpp-pagination">
                    {{ $logs->links('pagination::bootstrap-5') }}
                </div>
            @endif

        </section>

    </div>

    {{-- MODAL DETAIL --}}

    @foreach ($logs as $log)
        @php
            $before = $log->old_values ?? [];
            $after = $log->new_values ?? [];
            $changes = $changesByLog[$log->id];
        @endphp

        <div class="modal fade cpp-activity-modal" id="activityModal{{ $log->id }}" tabindex="-1"
            aria-labelledby="activityTitle{{ $log->id }}" aria-hidden="true">

            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

                <div class="modal-content">

                    <div class="modal-header">

                        <h5 class="modal-title" id="activityTitle{{ $log->id }}">
                            Detail Aktivitas
                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup">
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="activity-info">

                            <span class="activity-badge activity-{{ $log->action }}">
                                {{ $actions[$log->action] ?? $log->action }}
                            </span>

                            <h5>{{ $log->subject_label }}</h5>

                            <div class="activity-info-meta">

                                <span>
                                    <i class="bi bi-person"></i>
                                    {{ $log->actor_name }}
                                </span>

                                <span>
                                    <i class="bi bi-clock"></i>
                                    {{ $log->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                    WIB
                                </span>

                            </div>

                        </div>

                        <div class="table-responsive">

                            <table class="activity-compare-table">

                                <thead>
                                    <tr>
                                        <th>Field</th>
                                        <th>Data Sebelum</th>
                                        <th>Data Sesudah</th>
                                    </tr>
                                </thead>

                                <tbody>

                                    @forelse ($changes as $key)
                                        <tr>

                                            <td>
                                                {{ $labels[$key] ?? $key }}
                                            </td>

                                            <td class="activity-before">
                                                {{ $formatValue($key, $before[$key] ?? null) }}
                                            </td>

                                            <td class="activity-after">
                                                {{ $formatValue($key, $after[$key] ?? null) }}
                                            </td>

                                        </tr>

                                    @empty

                                        <tr>
                                            <td colspan="3" class="text-center text-muted">
                                                Tidak ada detail perubahan.
                                            </td>
                                        </tr>
                                    @endforelse

                                </tbody>

                            </table>

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">

                            Tutup

                        </button>

                    </div>

                </div>

            </div>

        </div>
    @endforeach

@endsection

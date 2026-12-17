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

@endsection

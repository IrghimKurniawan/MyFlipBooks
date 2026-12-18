@extends('layouts.lms')

@section('title', 'Master Data CPP')

@section('content')

    <div class="container-fluid py-3">

        <div class="mb-4">
            <h3 class="fw-bold mb-1">Master Data CPP</h3>
            <p class="text-muted">
                Kelola cabang dan jenis kelas pembelajaran.
            </p>
        </div>

        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="row g-4">

            @foreach ($categories as $category => $label)
                <div class="col-lg-6">

                    <div class="card border shadow-sm">

                        <div class="card-body p-4">

                            <h5 class="fw-bold mb-3">
                                {{ $label }}
                            </h5>

                            {{-- TAMBAH DATA --}}

                            <form method="POST" action="{{ route('wrm.cpp-group-options.store') }}"
                                class="d-flex gap-2 mb-4">

                                @csrf

                                <input type="hidden" name="category" value="{{ $category }}">

                                <input type="text" name="name" class="form-control"
                                    placeholder="Tambah {{ strtolower($label) }}" maxlength="80" required>

                                <button type="submit" class="btn btn-primary text-nowrap">

                                    <i class="bi bi-plus-lg"></i>
                                    Tambah

                                </button>

                            </form>

                            {{-- DAFTAR DATA --}}

                            @forelse ($options->get($category, collect()) as $option)
                                <div class="d-flex gap-2 align-items-center mb-2">

                                    {{-- EDIT --}}

                                    <form method="POST" action="{{ route('wrm.cpp-group-options.update', $option) }}"
                                        class="d-flex gap-2 flex-grow-1">

                                        @csrf
                                        @method('PUT')

                                        <input type="text" name="name" class="form-control"
                                            value="{{ $option->name }}" maxlength="80" required>

                                        <button type="submit" class="btn btn-outline-primary" title="Simpan perubahan">

                                            <i class="bi bi-check-lg"></i>

                                        </button>

                                    </form>

                                    {{-- HAPUS --}}

                                    <form method="POST" action="{{ route('wrm.cpp-group-options.destroy', $option) }}"
                                        onsubmit="return confirm('Hapus pilihan ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-outline-danger" title="Hapus">

                                            <i class="bi bi-trash"></i>

                                        </button>

                                    </form>

                                </div>

                            @empty

                                <div class="text-center text-muted py-4">
                                    Belum ada data {{ strtolower($label) }}.
                                </div>
                            @endforelse

                        </div>

                    </div>

                </div>
            @endforeach

        </div>

    </div>

@endsection

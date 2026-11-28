@extends('layouts.main')

@section('title', 'My Folders - MyFlipbook')

@section('content')

    <div class="container-fluid py-4">

        {{-- HEADER --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1">My Folders</h3>
                <p class="text-muted mb-0">
                    Organize your books into folders.
                </p>
            </div>

            <button class="btn btn-primary px-3" data-bs-toggle="modal" data-bs-target="#createFolderModal">
                <i class="bi bi-plus-lg me-1"></i>
                New Folder
            </button>
        </div>

        {{-- NOTIFICATION --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- VALIDATION ERROR --}}
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- FOLDER LIST --}}
        <div class="row g-4">

            @forelse($folders as $folder)
                <div class="col-md-6 col-lg-4 col-xl-3">
                    <div class="card border-0 shadow-sm h-100 folder-card">

                        <div class="card-body p-4">

                            <div class="d-flex justify-content-between align-items-start mb-3">

                                <div class="folder-icon">
                                    <i class="bi bi-folder-fill"></i>
                                </div>

                                <div class="dropdown">
                                    <button class="btn btn-light btn-sm" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots"></i>
                                    </button>

                                    <ul class="dropdown-menu dropdown-menu-end">

                                        <li>
                                            <button class="dropdown-item" data-bs-toggle="modal"
                                                data-bs-target="#editFolder{{ $folder->id }}">
                                                <i class="bi bi-pencil me-2"></i>
                                                Edit Folder
                                            </button>
                                        </li>

                                        <li>
                                            <hr class="dropdown-divider">
                                        </li>

                                        <li>
                                            <form action="{{ route('folders.destroy', $folder) }}" method="POST"
                                                onsubmit="return confirm('Yakin ingin menghapus folder ini? Buku di dalamnya tidak akan ikut terhapus.')">
                                                @csrf
                                                @method('DELETE')

                                                <button class="dropdown-item text-danger">
                                                    <i class="bi bi-trash me-2"></i>
                                                    Delete Folder
                                                </button>
                                            </form>
                                        </li>

                                    </ul>
                                </div>
                            </div>

                            <a href="{{ route('folders.show', $folder) }}" class="text-decoration-none text-dark">

                                <h5 class="fw-bold mb-1 folder-title">
                                    {{ $folder->name }}
                                </h5>

                            </a>

                            <p class="text-muted small mb-3">
                                {{ $folder->description ?: 'No description' }}
                            </p>

                            <div class="d-flex align-items-center justify-content-between">
                                <span class="text-muted small">
                                    <i class="bi bi-book me-1"></i>
                                    {{ $folder->books_count }} Books
                                </span>

                                <a href="{{ route('folders.show', $folder) }}" class="btn btn-sm btn-light">
                                    Open <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>

                        </div>
                    </div>
                </div>

                {{-- EDIT MODAL --}}
                <div class="modal fade" id="editFolder{{ $folder->id }}" tabindex="-1" aria-hidden="true">

                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 shadow">

                            <form action="{{ route('folders.update', $folder) }}" method="POST">

                                @csrf
                                @method('PUT')

                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">
                                        Edit Folder
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>

                                <div class="modal-body">

                                    <div class="mb-3">
                                        <label class="form-label">Folder Name</label>
                                        <input type="text" name="name" class="form-control"
                                            value="{{ $folder->name }}" maxlength="255" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" class="form-control" rows="3" maxlength="1000">{{ $folder->description }}</textarea>
                                    </div>

                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                                        Cancel
                                    </button>

                                    <button type="submit" class="btn btn-primary">
                                        Save Changes
                                    </button>
                                </div>

                            </form>

                        </div>
                    </div>
                </div>

            @empty

                <div class="col-12">
                    <div class="text-center py-5 bg-white rounded-3 shadow-sm">

                        <i class="bi bi-folder2-open empty-folder-icon"></i>

                        <h5 class="fw-bold mt-3">No folders yet</h5>

                        <p class="text-muted">
                            Create your first folder to organize your books.
                        </p>

                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createFolderModal">
                            <i class="bi bi-plus-lg me-1"></i>
                            Create First Folder
                        </button>

                    </div>
                </div>
            @endforelse

        </div>
    </div>


    {{-- CREATE FOLDER MODAL --}}
    <div class="modal fade" id="createFolderModal" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">

                <form action="{{ route('folders.store') }}" method="POST">

                    @csrf

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Create New Folder</h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">

                        <div class="mb-3">
                            <label class="form-label">Folder Name</label>

                            <input type="text" name="name" class="form-control" placeholder="Example: Buku Bahasa"
                                maxlength="255" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>

                            <textarea name="description" class="form-control" rows="3" maxlength="1000"
                                placeholder="Describe this folder..."></textarea>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                            Cancel
                        </button>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-folder-plus me-1"></i>
                            Create Folder
                        </button>
                    </div>

                </form>

            </div>
        </div>
    </div>

@endsection


@push('styles')
    <style>
        .folder-card {
            border-radius: 14px;
            transition: all .2s ease;
        }

        .folder-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, .08) !important;
        }

        .folder-icon {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #fff4d6;
            color: #d6a447;
            font-size: 27px;
        }

        .empty-folder-icon {
            font-size: 55px;
            color: #d6a447;
        }

        .folder-card .dropdown .btn {
            border: none;
            border-radius: 8px;
        }
    </style>
@endpush

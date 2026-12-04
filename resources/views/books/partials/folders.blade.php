<div class="mb-4">

    {{-- FOLDER HEADER --}}

    <div class="d-flex justify-content-between
                align-items-center mb-3">

        <h5 class="fw-bold mb-0">
            <i class="bi bi-folder me-2"></i>
            Folders
        </h5>

        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal"
            data-bs-target="#createFolderModal">

            <i class="bi bi-folder-plus me-1"></i>
            New Folder

        </button>

    </div>


    {{-- FOLDER LIST --}}

    <div class="row g-3">

        {{-- ALL BOOKS --}}

        <div class="col-xl-3 col-lg-4 col-md-6">

            <a href="{{ route('books.index', [], false) }}">

                <div class="library-folder-card
                    {{ !request('folder_id') ? 'selected' : '' }}">

                    <i class="bi bi-collection folder-icon"></i>

                    <h6 class="mb-0 mt-3">

                        Semua Buku

                    </h6>

                </div>

            </a>

        </div>


        @foreach ($folders as $folder)
            <div class="col-xl-3 col-lg-4 col-md-6">

                <div
                    class="library-folder-card
                    {{ request('folder_id') == $folder->id ? 'selected' : '' }}">

                    <div class="d-flex justify-content-between
                                align-items-center">

                        <i class="bi bi-folder-fill folder-icon"></i>


                        {{-- FOLDER ACTIONS --}}

                        <div class="dropdown">

                            <button type="button" class="btn btn-light btn-sm" data-bs-toggle="dropdown">

                                <i class="bi bi-three-dots-vertical"></i>

                            </button>

                            <ul class="dropdown-menu">

                                <li>

                                    <button type="button" class="dropdown-item" data-bs-toggle="modal"
                                        data-bs-target="#editFolderModal{{ $folder->id }}">

                                        <i class="bi bi-pencil me-2"></i>
                                        Edit Folder

                                    </button>

                                </li>

                                <li>

                                    <form
                                        action="{{ route('folders.destroy', $folder, false) }}"
                                        method="POST" onsubmit="return confirm('Hapus folder ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="dropdown-item text-danger">

                                            <i class="bi bi-trash me-2"></i>
                                            Hapus Folder

                                        </button>

                                    </form>

                                </li>

                            </ul>

                        </div>

                    </div>


                    {{-- OPEN FOLDER --}}

                    <a
                        href="{{ route(
                            'books.index',
                            [
                                'folder_id' => $folder->id,
                            ],
                            false,
                        ) }}">

                        <h6 class="fw-semibold mt-3 mb-1">

                            {{ $folder->name }}

                        </h6>

                        <small class="text-muted">

                            Lihat Buku

                        </small>

                    </a>

                </div>

            </div>
        @endforeach

    </div>

</div>


{{-- ============================
     CREATE FOLDER MODAL
============================ --}}

<div class="modal fade" id="createFolderModal" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <form action="{{ route('folders.store', [], false) }}" method="POST">

                @csrf

                <div class="modal-header">

                    <h5 class="modal-title">

                        New Folder

                    </h5>

                    <button type="button" class="btn-close" data-bs-dismiss="modal">

                    </button>

                </div>

                <div class="modal-body">

                    <label class="form-label">

                        Nama Folder

                    </label>

                    <input type="text" name="name" class="form-control" maxlength="255"
                        placeholder="Masukkan nama folder" required>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">

                        Batal

                    </button>

                    <button type="submit" class="btn btn-primary">

                        Create Folder

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


{{-- ============================
     EDIT FOLDER MODAL
============================ --}}

@foreach ($folders as $folder)
    <div class="modal fade" id="editFolderModal{{ $folder->id }}" tabindex="-1">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form
                    action="{{ route('folders.update', $folder, false) }}"
                    method="POST">

                    @csrf
                    @method('PUT')

                    <div class="modal-header">

                        <h5 class="modal-title">

                            Edit Folder

                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal">

                        </button>

                    </div>

                    <div class="modal-body">

                        <label class="form-label">

                            Nama Folder

                        </label>

                        <input type="text" name="name" class="form-control" value="{{ $folder->name }}"
                            maxlength="255" required>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">

                            Batal

                        </button>

                        <button type="submit" class="btn btn-primary">

                            Simpan Perubahan

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>
@endforeach

<div class="tab-pane fade {{ $activePanel === 'video' ? 'show active' : '' }}" id="studioVideo" role="tabpanel">

    <div class="panel-heading">

        <h6>Video Hotspots</h6>

        <p>Add interactive videos to your flipbook.</p>

    </div>

    @if (!$isUnlocked)

        <div class="alert alert-warning small">
            Unlock buku terlebih dahulu.
        </div>
    @elseif (!$book->total_pages)
        <div class="alert alert-info small">
            Tunggu PDF diproses, kemudian refresh Studio.
        </div>
    @else
        {{-- ==========================
            ADD VIDEO FORM
        ========================== --}}

        <form action="{{ route('books.video.store', $book) }}" method="POST" enctype="multipart/form-data">

            @csrf

            {{-- VIDEO TITLE --}}

            <div class="mb-3">

                <label class="form-label fw-semibold" for="videoTitle">

                    Video Title

                </label>

                <input type="text" id="videoTitle" name="video_title"
                    class="form-control @error('video_title') is-invalid @enderror" placeholder="Introduction Video"
                    value="{{ old('video_title') }}" maxlength="255" required>

                @error('video_title')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror

            </div>


            {{-- SELECT PAGE --}}

            <div class="mb-3">

                <label class="form-label fw-semibold" for="videoPageNumber">

                    Select Page

                </label>

                <select name="video_page" id="videoPageNumber"
                    class="form-select @error('video_page') is-invalid @enderror" required>

                    @for ($page = 1; $page <= $book->total_pages; $page++)
                        <option value="{{ $page }}" @selected(old('video_page', 1) == $page)>

                            Page {{ $page }}

                        </option>
                    @endfor

                </select>

                @error('video_page')
                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>
                @enderror

                <small class="text-muted">

                    Total {{ $book->total_pages }} halaman

                </small>

            </div>


            {{-- UPLOAD LOCAL MP4 --}}

            <div class="mb-3">

                <label class="form-label fw-semibold" for="videoFileInput">

                    Video File

                </label>

                <div class="video-upload-box">

                    <i class="bi bi-cloud-arrow-up"></i>

                    <strong>Upload Video</strong>

                    <small>
                        MP4 only · Max 100 MB
                    </small>

                    <input type="file" name="video_file" id="videoFileInput"
                        class="form-control mt-3 @error('video_file') is-invalid @enderror" accept=".mp4,video/mp4"
                        required>

                    @error('video_file')
                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>
                    @enderror

                </div>

            </div>


            {{-- HOTSPOT SIZE --}}

            <div class="mb-3">

                <label class="form-label fw-semibold" for="videoHotspotSize">

                    Hotspot Size

                </label>

                <div class="d-flex align-items-center gap-3">

                    <input type="range" name="video_size" id="videoHotspotSize" class="form-range" min="28"
                        max="72" step="1" value="{{ old('video_size', 42) }}">

                    <span id="videoSizeValue" class="small text-muted text-nowrap">

                        {{ old('video_size', 42) }} px

                    </span>

                </div>

                @error('video_size')
                    <div class="text-danger small">
                        {{ $message }}
                    </div>
                @enderror

            </div>


            {{-- STORAGE INFORMATION --}}

            <div class="alert alert-light border small">

                <div class="d-flex align-items-start gap-2">

                    <i class="bi bi-shield-lock text-success"></i>

                    <span>
                        Video disimpan secara private pada
                        server MyFlipbook.
                    </span>

                </div>

            </div>


            {{-- SUBMIT BUTTON --}}

            <button type="submit" class="btn btn-primary w-100">

                <i class="bi bi-plus-lg me-1"></i>

                Add Video

            </button>

        </form>


        <hr class="my-4">


        {{-- ==========================
            EDIT HOTSPOT POSITION
        ========================== --}}

        <div class="video-position-box">

            <div class="d-flex align-items-center
                        justify-content-between gap-2">

                <strong class="small">

                    Edit Hotspot Position

                </strong>

                <div class="form-check form-switch">

                    <input type="checkbox" id="videoPlacementMode" class="form-check-input"
                        aria-label="Edit Video Hotspot Position">

                </div>

            </div>

            <small class="text-muted">

                Aktifkan mode ini, kemudian geser ikon
                video pada halaman buku menggunakan mouse.

            </small>

            <div id="videoHotspotStatus" class="small mt-2" aria-live="polite">

            </div>

        </div>


        <hr class="my-4">


        {{-- ==========================
            VIDEO COLLECTION
        ========================== --}}

        <div class="d-flex align-items-center
                    justify-content-between mb-3">

            <h6 class="fw-bold mb-0">

                Video Collection

            </h6>

            <span class="small text-muted">

                {{ $book->videoHotspots->count() }} Video

            </span>

        </div>

        @error('size')
            <div class="text-danger small mb-2">
                {{ $message }}
            </div>
        @enderror

        <div class="video-collection">

            @forelse ($book->videoHotspots as $video)
                <div class="video-list-item">

                    <div class="d-flex align-items-center gap-2">

                        {{-- VIDEO ICON --}}

                        <div class="video-list-icon">

                            <i class="bi bi-camera-video-fill"></i>

                        </div>


                        {{-- VIDEO INFORMATION --}}

                        <div class="video-list-info">

                            <strong title="{{ $video->title }}">

                                {{ $video->title }}

                            </strong>

                            <small>

                                Page {{ $video->page_number }}

                                · MP4

                            </small>

                        </div>


                        {{-- GO TO PAGE --}}

                        <button type="button" class="btn btn-light btn-sm video-go-page"
                            data-page="{{ $video->page_number }}" title="Go to page"
                            aria-label="Go to page {{ $video->page_number }}">

                            <i class="bi bi-book"></i>

                        </button>


                        {{-- REMOVE VIDEO --}}

                        <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal"
                            data-bs-target="#deleteVideo{{ $video->id }}" title="Remove Video"
                            aria-label="Remove Video">

                            <i class="bi bi-trash"></i>

                        </button>

                    </div>


                    {{-- UPDATE HOTSPOT SIZE --}}

                    <form action="{{ route('books.video.update', [$book, $video]) }}" method="POST" class="mt-3">

                        @csrf

                        @method('PATCH')

                        <label class="form-label small">

                            Hotspot Size (px)

                        </label>

                        <div class="input-group input-group-sm">

                            <input type="number" name="size" class="form-control" min="28" max="72"
                                value="{{ $video->size }}" aria-label="Hotspot Size" required>

                            <button type="submit" class="btn btn-outline-primary">

                                Save

                            </button>

                        </div>

                    </form>

                </div>

            @empty

                <div class="video-empty">

                    <i class="bi bi-camera-video"></i>

                    <p>

                        Belum ada video hotspot.

                    </p>

                    <small class="text-muted">

                        Tambahkan video pertama lu.

                    </small>

                </div>
            @endforelse

        </div>

    @endif

</div>


{{-- ==========================
    REMOVE VIDEO MODALS
========================== --}}

@if ($isUnlocked)

    @foreach ($book->videoHotspots as $video)
        <div class="modal fade" id="deleteVideo{{ $video->id }}" tabindex="-1"
            aria-labelledby="deleteVideoTitle{{ $video->id }}" aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered">

                <div class="modal-content studio-modal">

                    <div class="modal-body text-center p-4">

                        <div class="remove-icon">

                            <i class="bi bi-trash3"></i>

                        </div>

                        <h4 class="fw-bold mt-3" id="deleteVideoTitle{{ $video->id }}">

                            Remove Video?

                        </h4>

                        <p class="text-muted">

                            Video
                            <strong>{{ $video->title }}</strong>

                            pada halaman {{ $video->page_number }}
                            akan dihapus secara permanen.

                        </p>

                        <div class="d-flex gap-2 mt-4">

                            <button type="button" class="btn btn-light flex-fill" data-bs-dismiss="modal">

                                Cancel

                            </button>

                            <form action="{{ route('books.video.destroy', [$book, $video]) }}" method="POST"
                                class="flex-fill">

                                @csrf

                                @method('DELETE')

                                <button type="submit" class="btn btn-danger w-100">

                                    Remove Video

                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div>
    @endforeach

@endif

<div class="tab-pane fade {{ $activePanel === 'audio' ? 'show active' : '' }}" id="studioAudio" role="tabpanel">

    <div class="panel-heading">

        <h6>Audio Hotspots</h6>

        <p>Add interactive audio to your flipbook.</p>

    </div>

    @if (!$isUnlocked)

        <div class="alert alert-warning small">
            Unlock buku terlebih dahulu untuk mengatur audio.
        </div>
    @elseif (!$book->total_pages)
        <div class="alert alert-info small">
            Tunggu PDF selesai diproses,
            kemudian refresh halaman Studio.
        </div>
    @else
        {{-- AUDIO UPLOAD FORM --}}
        <form action="{{ route('books.audio.store', $book) }}" method="POST" enctype="multipart/form-data">

            @csrf

            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Audio Title
                </label>

                <input type="text" name="audio_title" class="form-control" value="{{ old('audio_title') }}"
                    placeholder="Listening 01" maxlength="255" required>

            </div>

            <div class="mb-3">

                <label class="form-label fw-semibold">
                    Select Page
                </label>

                <select name="page_number" id="audioPageNumber" class="form-select" required>

                    @for ($page = 1; $page <= $book->total_pages; $page++)
                        <option value="{{ $page }}" @selected(old('page_number', 1) == $page)>

                            Page {{ $page }}

                        </option>
                    @endfor

                </select>

            </div>

            <div class="audio-upload-box mb-3">

                <i class="bi bi-cloud-arrow-up"></i>

                <strong>Upload Audio</strong>

                <small>MP3 only · Max 100 MB</small>

                <input type="file" name="audio_file" accept=".mp3,audio/mpeg" class="form-control mt-3" required>

            </div>

            {{-- INITIAL POSITION --}}
            <input type="hidden" name="position_x" value="50">

            <input type="hidden" name="position_y" value="50">

            <div class="d-flex align-items-center
                        justify-content-between mb-3">

                <div>

                    <strong class="small">
                        Loop Audio
                    </strong>

                    <div class="text-muted small">
                        Repeat audio automatically.
                    </div>

                </div>

                <input type="hidden" name="loop" value="0">

                <div class="form-check form-switch">

                    <input type="checkbox" class="form-check-input" name="loop" value="1"
                        aria-label="Loop Audio" @checked(old('loop'))>

                </div>

            </div>

            @foreach (['audio_title', 'page_number', 'audio_file', 'position_x', 'position_y', 'loop'] as $field)
                @error($field)
                    <div class="text-danger small mb-2">
                        {{ $message }}
                    </div>
                @enderror
            @endforeach

            <button type="submit" class="btn btn-primary w-100">

                <i class="bi bi-plus-lg me-1"></i>
                Add Audio

            </button>

        </form>

        <hr class="my-4">

        {{-- EDIT POSITION --}}
        <div class="audio-position-box">

            <div class="d-flex align-items-center
                        justify-content-between gap-2">

                <strong class="small">
                    Edit Hotspot Position
                </strong>

                <div class="form-check form-switch">

                    <input type="checkbox" id="audioPlacementMode" class="form-check-input"
                        aria-label="Edit Hotspot Position">

                </div>

            </div>

            <small class="text-muted">

                Aktifkan mode ini, gunakan Read Tool,
                lalu geser ikon audio pada halaman buku.

            </small>

            <div id="audioHotspotStatus" class="small mt-2" aria-live="polite">
            </div>

        </div>

        <hr class="my-4">

        {{-- AUDIO COLLECTION --}}
        <div class="d-flex justify-content-between
                    align-items-center mb-3">

            <h6 class="fw-bold mb-0">
                Audio Collection
            </h6>

            <span class="text-muted small">
                {{ $book->audioHotspots->count() }} audio
            </span>

        </div>

        <div class="audio-collection">

            @forelse ($book->audioHotspots as $audio)
                <div class="audio-list-item">

                    <div class="audio-list-icon">

                        <i class="bi bi-music-note-beamed"></i>

                    </div>

                    <div class="audio-list-info">

                        <strong>{{ $audio->title }}</strong>

                        <small>

                            Page {{ $audio->page_number }}

                            @if ($audio->loop)
                                · Loop
                            @endif

                        </small>

                    </div>

                    <button type="button" class="btn btn-light btn-sm audio-go-page"
                        data-page="{{ $audio->page_number }}" title="Go to page">

                        <i class="bi bi-book"></i>

                    </button>

                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal"
                        data-bs-target="#deleteAudio{{ $audio->id }}" title="Remove audio">

                        <i class="bi bi-trash"></i>

                    </button>

                </div>

            @empty

                <div class="audio-empty">

                    <i class="bi bi-headphones"></i>

                    <p>Belum ada audio hotspot.</p>

                </div>
            @endforelse

        </div>

    @endif

</div>

{{-- DELETE AUDIO MODALS --}}
@if ($isUnlocked)

    @foreach ($book->audioHotspots as $audio)
        <div class="modal fade" id="deleteAudio{{ $audio->id }}" tabindex="-1" aria-hidden="true"
            aria-labelledby="deleteAudioTitle{{ $audio->id }}">

            <div class="modal-dialog modal-dialog-centered">

                <div class="modal-content studio-modal">

                    <div class="modal-body text-center p-4">

                        <div class="remove-icon">

                            <i class="bi bi-trash3"></i>

                        </div>

                        <h4 class="fw-bold mt-3" id="deleteAudioTitle{{ $audio->id }}">
                            Remove Audio?
                        </h4>

                        <p class="text-muted">

                            Audio <strong>{{ $audio->title }}</strong>
                            pada halaman {{ $audio->page_number }}
                            akan dihapus.

                        </p>

                        <div class="d-flex gap-2 mt-4">

                            <button type="button" class="btn btn-light flex-fill" data-bs-dismiss="modal">

                                Cancel

                            </button>

                            <form action="{{ route('books.audio.destroy', [$book, $audio]) }}" method="POST"
                                class="flex-fill">

                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-danger w-100">

                                    Remove Audio

                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div>
    @endforeach

@endif

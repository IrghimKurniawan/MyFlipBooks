@php
    $activePanel = request('panel', 'general');

    if ($errors->has('password')) {
        $activePanel = 'security';
    } elseif ($errors->has('allow_download')) {
        $activePanel = 'download';
    } elseif ($errors->hasAny(['title', 'folder_id', 'description'])) {
        $activePanel = 'general';
    }

    if (!in_array($activePanel, ['general', 'security', 'download'])) {
        $activePanel = 'general';
    }
    if (!in_array($activePanel, ['general', 'security', 'download', 'audio'])) {
        $activePanel = 'general';
    }
    if ($errors->hasAny(['video_title', 'video_page', 'video_file', 'video_size', 'size'])) {
        $activePanel = 'video';
    }
    if ($errors->has('share_action')) {
        $activePanel = 'share';
    }
    if (!in_array($activePanel, ['general', 'security', 'download', 'audio', 'video', 'share'], true)) {
        $activePanel = 'general';
    }
@endphp
@if ($errors->hasAny(['audio_title', 'audio_file', 'page_number', 'position_x', 'position_y', 'loop']))
    @php
        $activePanel = 'audio';
    @endphp
@endif


{{-- Render partial terlebih dahulu agar style stack tersedia --}}
@section('studioPreview')
    @if ($isUnlocked)
        @include('books.partials.reader')
    @endif
@endsection

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $book->title }} - MyFlipbook Studio</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    {{-- BOOTSTRAP --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- BOOTSTRAP ICONS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/studio.css') }}">

    @stack('styles')

</head>

<body>

    {{-- STUDIO TOPBAR --}}
    <header class="studio-header">

        <div class="studio-header-left">

            <a href="{{ route('books.index') }}" class="studio-back" title="Back to Library">

                <i class="bi bi-arrow-left"></i>

            </a>

            <div class="studio-logo">
                <i class="bi bi-book-half"></i>
            </div>

            <div class="studio-brand">

                <h6>MyFlipbook Studio</h6>

                <span>{{ $book->title }}</span>

            </div>

        </div>

        <div class="studio-header-right">

            <span class="editor-badge">
                <i class="bi bi-pencil-square me-1"></i>
                Editor Mode
            </span>

            <a href="{{ route('books.index') }}" class="btn btn-primary btn-sm">

                <i class="bi bi-check-lg me-1"></i>
                Done

            </a>

        </div>

    </header>

    <main class="studio-shell">

        {{-- CUSTOM SIDEBAR --}}
        <aside class="studio-sidebar">

            <span class="sidebar-label">
                SETTINGS
            </span>

            <nav class="studio-navigation nav" role="tablist" aria-label="Book settings">

                {{-- GENERAL --}}
                <button type="button" class="studio-nav-item {{ $activePanel === 'general' ? 'active' : '' }}"
                    data-bs-toggle="tab" data-bs-target="#studioGeneral" role="tab" aria-controls="studioGeneral"
                    aria-selected="{{ $activePanel === 'general' ? 'true' : 'false' }}">

                    <i class="bi bi-sliders"></i>
                    <span>General</span>

                </button>

                {{-- SECURITY --}}
                <button type="button" class="studio-nav-item {{ $activePanel === 'security' ? 'active' : '' }}"
                    data-bs-toggle="tab" data-bs-target="#studioSecurity" role="tab" aria-controls="studioSecurity"
                    aria-selected="{{ $activePanel === 'security' ? 'true' : 'false' }}">

                    <i class="bi bi-shield-lock"></i>
                    <span>Security</span>

                </button>

                {{-- DOWNLOAD --}}
                <button type="button" class="studio-nav-item {{ $activePanel === 'download' ? 'active' : '' }}"
                    data-bs-toggle="tab" data-bs-target="#studioDownload" role="tab" aria-controls="studioDownload"
                    aria-selected="{{ $activePanel === 'download' ? 'true' : 'false' }}">

                    <i class="bi bi-download"></i>
                    <span>Download</span>

                </button>

                <div class="studio-nav-divider"></div>

                <span class="sidebar-label">
                    INTERACTIVE
                </span>

                {{-- AUDIO - COMING SOON --}}
                <button type="button" class="studio-nav-item {{ $activePanel === 'audio' ? 'active' : '' }}"
                    data-bs-toggle="tab" data-bs-target="#studioAudio" role="tab" aria-controls="studioAudio"
                    aria-selected="{{ $activePanel === 'audio' ? 'true' : 'false' }}">

                    <i class="bi bi-headphones"></i>
                    <span>Audio</span>

                </button>
                {{-- video --}}
                <button type="button" class="studio-nav-item {{ $activePanel === 'video' ? 'active' : '' }}"
                    data-bs-toggle="tab" data-bs-target="#studioVideo" role="tab" aria-controls="studioVideo"
                    aria-selected="{{ $activePanel === 'video' ? 'true' : 'false' }}">

                    <i class="bi bi-camera-video"></i>

                    <span>Video</span>

                </button>
                {{-- SHARE - COMING SOON --}}
                <button type="button" class="studio-nav-item {{ $activePanel === 'share' ? 'active' : '' }}"
                    data-bs-toggle="tab" data-bs-target="#studioShare" role="tab" aria-controls="studioShare"
                    aria-selected="{{ $activePanel === 'share' ? 'true' : 'false' }}">

                    <i class="bi bi-share"></i>

                    <span>Share</span>

                </button>

            </nav>

        </aside>

        {{-- READER PREVIEW --}}
        <section class="studio-preview">

            @if ($isUnlocked)
                @yield('studioPreview')
            @else
                {{-- LOCKED BOOK --}}
                <div class="studio-locked">

                    <div class="locked-icon">
                        <i class="bi bi-shield-lock"></i>
                    </div>

                    <h4>Protected Book</h4>

                    <p>
                        Masukkan password untuk menampilkan
                        preview flipbook.
                    </p>

                    <a href="{{ route('books.unlock', $book) }}" class="btn btn-primary">

                        <i class="bi bi-unlock me-1"></i>
                        Unlock Book

                    </a>

                </div>
            @endif

        </section>

        {{-- SETTINGS PANEL --}}
        <aside class="studio-settings">

            <div class="settings-header">

                <h6>
                    <i class="bi bi-gear me-2"></i>
                    Book Settings
                </h6>

                <p>Customize your flipbook.</p>

            </div>

            <div class="settings-content">

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">

                        <small>{{ session('success') }}</small>

                        <button type="button" class="btn-close" data-bs-dismiss="alert">
                        </button>

                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                @endif

                @include('books.partials.settings')

            </div>

        </aside>

    </main>

    {{-- BOOTSTRAP JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    @stack('scripts')
    @if ($isUnlocked)
        @include('books.partials.video-player')
    @endif
</body>

</html>

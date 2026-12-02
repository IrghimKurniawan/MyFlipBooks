@extends('layouts.main')

@section('title', 'Dashboard - MyFlipbook')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
@endpush

@section('content')

    <div class="dashboard-page">

        {{-- ==========================
            PAGE HEADER
        ========================== --}}

        <div class="dashboard-heading">

            <div>

                <h3>Dashboard</h3>

                <p>
                    Manage and monitor your digital workspace.
                </p>

            </div>

            <div class="dashboard-date">

                <i class="bi bi-calendar3"></i>

                {{ now()->format('d F Y') }}

            </div>

        </div>


        {{-- ==========================
            WELCOME BANNER
        ========================== --}}

        <div class="dashboard-welcome">

            <div class="welcome-content">

                <span class="welcome-label">

                    YOUR DIGITAL WORKSPACE

                </span>

                <h2>

                    Welcome back,
                    {{ auth()->user()->name }}!

                </h2>

                <p>

                    Create, manage, and share interactive
                    digital books with MyFlipbook.

                </p>

                <div class="welcome-actions">

                    <a href="{{ route('books.create') }}" class="btn btn-light">

                        <i class="bi bi-plus-lg me-1"></i>

                        Upload PDF

                    </a>

                    <a href="{{ route('books.index') }}" class="btn btn-outline-light">

                        <i class="bi bi-collection me-1"></i>

                        My Library

                    </a>

                </div>

            </div>

            <div class="welcome-decoration">

                <i class="bi bi-book-half"></i>

            </div>

        </div>


        {{-- ==========================
            WORKSPACE OVERVIEW
        ========================== --}}

        <div class="dashboard-section-heading">

            <div>

                <h5>Workspace Overview</h5>

                <p>Your digital library at a glance.</p>

            </div>

            <span class="dashboard-section-label">

                All time

            </span>

        </div>


        {{-- STATISTIC CARDS --}}

        @php

            $statistics = [
                [
                    'label' => 'Total Books',
                    'value' => number_format($totalBooks),
                    'icon' => 'bi-book',
                    'color' => 'blue',
                    'description' => 'Books in your library',
                ],

                [
                    'label' => 'Shared Books',
                    'value' => number_format($sharedBooks),
                    'icon' => 'bi-share',
                    'color' => 'green',
                    'description' => 'Active share links',
                ],

                [
                    'label' => 'Total Folders',
                    'value' => number_format($totalFolders),
                    'icon' => 'bi-folder2-open',
                    'color' => 'orange',
                    'description' => 'Organized collections',
                ],

                [
                    'label' => 'PDF Storage',
                    'value' => $formattedStorage,
                    'icon' => 'bi-device-hdd',
                    'color' => 'purple',
                    'description' => 'Uploaded PDF file size',
                ],
            ];

        @endphp

        <div class="dashboard-stat-grid">

            @foreach ($statistics as $stat)
                <div class="dashboard-stat-card">

                    <div class="stat-card-top">

                        <div class="stat-icon stat-{{ $stat['color'] }}">

                            <i class="bi {{ $stat['icon'] }}"></i>

                        </div>

                        <i class="bi bi-arrow-up-right stat-arrow"></i>

                    </div>

                    <span class="stat-label">

                        {{ $stat['label'] }}

                    </span>

                    <h3 class="stat-value">

                        {{ $stat['value'] }}

                    </h3>

                    <small class="stat-description">

                        {{ $stat['description'] }}

                    </small>

                </div>
            @endforeach

        </div>


        {{-- ==========================
            INTERACTIVE CONTENT
        ========================== --}}

        <div class="dashboard-section-heading">

            <div>

                <h5>Content & Security</h5>

                <p>
                    Monitor your interactive books and
                    access settings.
                </p>

            </div>

        </div>


        <div class="dashboard-detail-grid">

            {{-- INTERACTIVE CONTENT --}}

            <div class="dashboard-card">

                <div class="dashboard-card-header">

                    <h6>Interactive Content</h6>

                    <i class="bi bi-lightning-charge"></i>

                </div>

                <div class="dashboard-detail-list">

                    <div class="dashboard-detail-item">

                        <div class="stat-icon stat-blue">

                            <i class="bi bi-headphones"></i>

                        </div>

                        <div class="detail-info">

                            <strong>Audio Hotspots</strong>

                            <small>Local MP3 audio</small>

                        </div>

                        <span class="detail-number">

                            {{ number_format($totalAudios) }}

                        </span>

                    </div>

                    <div class="dashboard-detail-item">

                        <div class="stat-icon stat-purple">

                            <i class="bi bi-camera-video"></i>

                        </div>

                        <div class="detail-info">

                            <strong>Video Hotspots</strong>

                            <small>Local MP4 video</small>

                        </div>

                        <span class="detail-number">

                            {{ number_format($totalVideos) }}

                        </span>

                    </div>

                    <div class="dashboard-detail-item">

                        <div class="stat-icon stat-orange">

                            <i class="bi bi-file-earmark-text"></i>

                        </div>

                        <div class="detail-info">

                            <strong>Total Pages</strong>

                            <small>Processed PDF pages</small>

                        </div>

                        <span class="detail-number">

                            {{ number_format($totalPages) }}

                        </span>

                    </div>

                </div>

            </div>


            {{-- BOOK SECURITY --}}

            <div class="dashboard-card">

                <div class="dashboard-card-header">

                    <h6>Book Security</h6>

                    <i class="bi bi-shield-check"></i>

                </div>

                <div class="dashboard-detail-list">

                    <div class="dashboard-detail-item">

                        <div class="stat-icon stat-green">

                            <i class="bi bi-shield-lock"></i>

                        </div>

                        <div class="detail-info">

                            <strong>Password Protected</strong>

                            <small>Books requiring password</small>

                        </div>

                        <span class="detail-number">

                            {{ number_format($protectedBooks) }}

                        </span>

                    </div>

                    <div class="dashboard-detail-item">

                        <div class="stat-icon stat-blue">

                            <i class="bi bi-download"></i>

                        </div>

                        <div class="detail-info">

                            <strong>Download Enabled</strong>

                            <small>Books allowing PDF download</small>

                        </div>

                        <span class="detail-number">

                            {{ number_format($downloadableBooks) }}

                        </span>

                    </div>

                    <div class="dashboard-detail-item">

                        <div class="stat-icon stat-orange">

                            <i class="bi bi-lock"></i>

                        </div>

                        <div class="detail-info">

                            <strong>Private Books</strong>

                            <small>Books without active sharing</small>

                        </div>

                        <span class="detail-number">

                            {{ number_format($privateBooks) }}

                        </span>

                    </div>

                </div>

            </div>


            {{-- SHARING OVERVIEW --}}

            <div class="dashboard-card">

                <div class="dashboard-card-header">

                    <h6>Sharing Overview</h6>

                    <i class="bi bi-share"></i>

                </div>

                <div class="sharing-overview">

                    <div class="sharing-chart" style="--shared: {{ $sharedPercentage }}%;">

                        <div class="sharing-chart-center">

                            <strong>
                                {{ $totalBooks }}
                            </strong>

                            <small>Total Books</small>

                        </div>

                    </div>

                    <div class="sharing-legend">

                        <div>

                            <span class="legend-dot legend-shared"></span>

                            <span>Shared</span>

                            <strong>{{ $sharedBooks }}</strong>

                        </div>

                        <div>

                            <span class="legend-dot legend-private"></span>

                            <span>Private</span>

                            <strong>{{ $privateBooks }}</strong>

                        </div>

                    </div>

                    <small class="text-muted text-center">

                        {{ $sharedPercentage }}% of your books
                        have active share links.

                    </small>

                </div>

            </div>

        </div>


        {{-- ==========================
            RECENT BOOKS
        ========================== --}}

        {{-- <div class="dashboard-section-heading">

            <div>

                <h5>Recent Books</h5>

                <p>Your latest uploaded flipbooks.</p>

            </div>

            <a href="{{ route('books.index') }}" class="dashboard-view-all">

                View all

                <i class="bi bi-arrow-right"></i>

            </a>

        </div> --}}
{{-- 

        <div class="dashboard-card recent-books-card">

            @if ($recentBooks->isNotEmpty())

                <div class="table-responsive">

                    <table class="table dashboard-table align-middle">

                        <thead>

                            <tr>

                                <th>Book</th>

                                <th>Pages</th>

                                <th>Interactive</th>

                                <th>Access</th>

                                <th>Created</th>

                                <th class="text-end">
                                    Action
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            @foreach ($recentBooks as $book)
                                <tr>

                                    {{-- BOOK INFORMATION 

                                    <td>

                                        <div class="recent-book-info">

                                            <div class="recent-book-cover">

                                                @if ($book->thumbnail_path)
                                                    <img src="{{ route('books.thumbnail', $book) }}"
                                                        alt="{{ $book->title }}" loading="lazy">
                                                @else
                                                    <i class="bi bi-book"></i>
                                                @endif

                                            </div>

                                            <div class="recent-book-title">

                                                <strong title="{{ $book->title }}">

                                                    {{ $book->title }}

                                                </strong>

                                                <small>

                                                    <i class="bi bi-folder me-1"></i>

                                                    {{ $book->folder?->name ?? 'Uncategorized' }}

                                                </small>

                                            </div>

                                        </div>

                                    </td>


                                    {{-- TOTAL PAGES -

                                    <td>

                                        @if ($book->total_pages)
                                            {{ number_format($book->total_pages) }}
                                            pages
                                        @else
                                            <span class="text-muted small">
                                                Not processed
                                            </span>
                                        @endif

                                    </td>


                                    {{-- AUDIO AND VIDEO --

                                    <td>

                                        <div class="recent-interactive">

                                            <span class="interactive-audio" title="Audio hotspots">

                                                <i class="bi bi-headphones"></i>

                                                {{ $book->audio_hotspots_count }}

                                            </span>

                                            <span class="interactive-video" title="Video hotspots">

                                                <i class="bi bi-camera-video"></i>

                                                {{ $book->video_hotspots_count }}

                                            </span>

                                        </div>

                                    </td>


                                    {{-- SHARE STATUS --

                                    <td>

                                        <div class="recent-access">

                                            @if ($book->share_enabled && $book->share_token)
                                                <span class="book-status status-shared">

                                                    <i class="bi bi-globe2"></i>

                                                    Shared

                                                </span>
                                            @else
                                                <span class="book-status status-private">

                                                    <i class="bi bi-lock"></i>

                                                    Private

                                                </span>
                                            @endif

                                            @if ($book->password)
                                                <span class="protected-icon" title="Password protected">

                                                    <i class="bi bi-shield-lock-fill"></i>

                                                </span>
                                            @endif

                                        </div>

                                    </td>


                                    {{-- CREATED DATE --

                                    <td class="text-nowrap">

                                        {{ $book->created_at?->format('d M Y') }}

                                    </td>


                                    {{-- OPEN STUDIO --

                                    <td class="text-end">

                                        <a href="{{ route('books.read', $book) }}"
                                            class="btn btn-outline-primary btn-sm open-studio-btn">

                                            <i class="bi bi-box-arrow-up-right me-1"></i>

                                            Open Studio

                                        </a>

                                    </td>

                                </tr>
                            @endforeach

                        </tbody>

                    </table>

                </div>
            @else
                {{-- EMPTY STATE --

                <div class="dashboard-empty">

                    <div class="dashboard-empty-icon">

                        <i class="bi bi-book"></i>

                    </div>

                    <h5>No books yet</h5>

                    <p>

                        Upload your first PDF and turn it
                        into an interactive flipbook.

                    </p>

                    <a href="{{ route('books.create') }}" class="btn btn-primary">

                        <i class="bi bi-plus-lg me-1"></i>

                        Upload PDF

                    </a>

                </div>

            @endif

        </div> --}}


        {{-- ==========================
            QUICK ACTIONS
        ========================== --}}

        {{-- <div class="dashboard-section-heading">

            <div>

                <h5>Quick Actions</h5>

                <p>Get things done faster.</p>

            </div>

        </div>

        <div class="dashboard-quick-grid">

            <a href="{{ route('books.create') }}" class="dashboard-quick-card">

                <div class="stat-icon stat-blue">

                    <i class="bi bi-cloud-arrow-up"></i>

                </div>

                <div>

                    <strong>Upload PDF</strong>

                    <small>Create a new flipbook</small>

                </div>

                <i class="bi bi-chevron-right quick-arrow"></i>

            </a>

            <a href="{{ route('books.index') }}" class="dashboard-quick-card">

                <div class="stat-icon stat-purple">

                    <i class="bi bi-collection"></i>

                </div>

                <div>

                    <strong>My Library</strong>

                    <small>Manage your digital books</small>

                </div>

                <i class="bi bi-chevron-right quick-arrow"></i>

            </a>

            <a href="{{ route('folders.index') }}" class="dashboard-quick-card">

                <div class="stat-icon stat-orange">

                    <i class="bi bi-folder-plus"></i>

                </div>

                <div>

                    <strong>Manage Folders</strong>

                    <small>Organize your collections</small>

                </div>

                <i class="bi bi-chevron-right quick-arrow"></i>

            </a>

        </div>
--}}

        <div class="dashboard-footer">

            &copy; {{ now()->year }} MyFlipbook.

            Internal Interactive Publishing Platform.

        </div>

    </div>

@endsection

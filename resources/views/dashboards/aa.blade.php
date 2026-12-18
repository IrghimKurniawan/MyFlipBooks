@php
    $user = $user ?? auth()->user();

    // Statistik selalu dihitung dari database ketika halaman dibuka.
    $schema = \Illuminate\Support\Facades\Schema::class;
    $hasUserLanguage = $schema::hasColumn('users', 'language');
    $hasQuizLanguage = $schema::hasColumn('quizzes', 'language');
    $hasMiniGames = $schema::hasTable('mini_games');
    $hasGameLanguage = $hasMiniGames && $schema::hasColumn('mini_games', 'language');
    $hasGameType = $hasMiniGames && $schema::hasColumn('mini_games', 'type');
    $hasGameSoftDelete = $hasMiniGames && $schema::hasColumn('mini_games', 'deleted_at');
    $hasAccessExpiry = $schema::hasColumn('users', 'access_expires_at');

    $normalize = static fn($value) => mb_strtolower(trim((string) $value));
    $aliases = [];
    $rows = [];
    $allGameTypes = [];
    $badgeClasses = [
        'bg-primary-subtle text-primary border-primary-subtle',
        'bg-info-subtle text-info-emphasis border-info-subtle',
        'bg-success-subtle text-success border-success-subtle',
        'bg-secondary-subtle text-secondary-emphasis border-secondary-subtle',
        'bg-warning-subtle text-warning-emphasis border-warning-subtle',
        'bg-danger-subtle text-danger border-danger-subtle',
    ];

    $addLanguage = static function ($key, $name, $code) use (&$rows, $badgeClasses) {
        $id = 'lang:' . $key;
        if (!isset($rows[$id])) {
            $rows[$id] = [
                'id' => $id,
                'name' => $name,
                'code' => $code,
                'badgeClass' => $badgeClasses[count($rows) % count($badgeClasses)],
                'teachers' => 0,
                'activeTeachers' => 0,
                'students' => 0,
                'activeStudents' => 0,
                'quizzes' => 0,
                'miniGames' => 0,
                'gameTypes' => 0,
                '_types' => [],
            ];
        }
        return $id;
    };

    // Satu kategori bahasa untuk kode dan nama, misalnya zh / Mandarin.
    $common = [
        ['Mandarin', 'ZH', ['zh', 'zh-cn', 'zh_cn', 'cn', 'mandarin', 'chinese', 'bahasa mandarin']],
        ['Inggris', 'EN', ['en', 'eng', 'english', 'inggris', 'bahasa inggris']],
        ['Jepang', 'JA', ['ja', 'jp', 'japanese', 'jepang', 'bahasa jepang']],
        ['Korea', 'KO', ['ko', 'kr', 'korean', 'korea', 'bahasa korea']],
        ['Arab', 'AR', ['ar', 'arabic', 'arab', 'bahasa arab']],
        ['Jerman', 'DE', ['de', 'german', 'jerman', 'bahasa jerman']],
    ];

    // Daftar program mengikuti config/quiz.php, bukan array tampilan tetap.
    foreach (config('quiz.languages', []) as $key => $label) {
        $key = (string) $key;
        $label = (string) $label;
        $normalizedKey = $normalize($key);
        $normalizedLabel = $normalize($label);
        $code = strtoupper($key);
        $group = null;
        foreach ($common as $item) {
            if (in_array($normalizedKey, $item[2], true) || in_array($normalizedLabel, $item[2], true)) {
                $group = $item;
                $code = $item[1];
                break;
            }
        }
        $id = $addLanguage($group ? strtolower($group[1]) : $normalizedKey, $label, $code);
        $aliases[$normalizedKey] = $id;
        $aliases[$normalizedLabel] = $id;
        if ($group) {
            foreach ($group[2] as $alias) {
                $aliases[$alias] = $id;
            }
        }
    }

    // Bahasa tambahan di database ikut tampil; data tanpa bahasa tidak hilang.
    $resolveLanguage = static function ($value) use (&$aliases, $normalize, $addLanguage, $common) {
        $key = $normalize($value);
        if ($key === '' || in_array($key, ['unclassified', 'belum dikategorikan'], true)) {
            return $addLanguage('unclassified', 'Belum Dikategorikan', '—');
        }
        if (isset($aliases[$key])) {
            return $aliases[$key];
        }
        foreach ($common as $item) {
            if (in_array($key, $item[2], true)) {
                $id = $addLanguage(strtolower($item[1]), $item[0], $item[1]);
                foreach ($item[2] as $alias) {
                    $aliases[$alias] = $id;
                }
                return $id;
            }
        }
        return $aliases[$key] = $addLanguage($key, trim((string) $value), mb_strtoupper($key));
    };

    // Agregasi per role dan bahasa: tidak perlu query terpisah untuk setiap kartu.
    $people = \App\Models\User::query()
        ->whereIn('role', ['pengajar', 'murid'])
        ->select('role')
        ->selectRaw('COUNT(*) AS total');
    if ($hasUserLanguage) {
        $people->addSelect('language')->groupBy('language');
    } else {
        $people->selectRaw('NULL AS language');
    }
    if ($hasAccessExpiry) {
        $people->selectRaw(
            'SUM(CASE WHEN is_active = 1 AND (access_expires_at IS NULL OR access_expires_at > ?) THEN 1 ELSE 0 END) AS active_total',
            [now()],
        );
    } else {
        $people->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active_total');
    }
    foreach ($people->groupBy('role')->get() as $person) {
        $id = $resolveLanguage($person->language);
        $field = $person->role === 'pengajar' ? 'teachers' : 'students';
        $activeField = $person->role === 'pengajar' ? 'activeTeachers' : 'activeStudents';
        $rows[$id][$field] += (int) $person->total;
        $rows[$id][$activeField] += (int) $person->active_total;
    }

    // Model Quiz mempertahankan filter soft delete bawaan Eloquent.
    $quizzes = \App\Models\Quiz::query()->selectRaw('COUNT(*) AS total');
    if ($hasQuizLanguage) {
        $quizzes->addSelect('language')->groupBy('language');
    } else {
        $quizzes->selectRaw('NULL AS language');
    }
    foreach ($quizzes->get() as $quiz) {
        if ((int) $quiz->total === 0) {
            continue;
        }
        $id = $resolveLanguage($quiz->language);
        $rows[$id]['quizzes'] += (int) $quiz->total;
    }

    if ($hasMiniGames) {
        $games = \Illuminate\Support\Facades\DB::table('mini_games')->selectRaw('COUNT(*) AS total');
        if ($hasGameSoftDelete) {
            $games->whereNull('deleted_at');
        }
        if ($hasGameLanguage) {
            $games->addSelect('language')->groupBy('language');
        } else {
            $games->selectRaw('NULL AS language');
        }
        if ($hasGameType) {
            $games->addSelect('type')->groupBy('type');
        } else {
            $games->selectRaw('NULL AS type');
        }
        foreach ($games->get() as $game) {
            if ((int) $game->total === 0) {
                continue;
            }
            $id = $resolveLanguage($game->language);
            $rows[$id]['miniGames'] += (int) $game->total;
            $type = $normalize($game->type);
            if ($type !== '') {
                $rows[$id]['_types'][$type] = true;
                $allGameTypes[$type] = true;
            }
        }
    }

    $languageDataset = array_values(
        array_map(static function ($row) {
            $row['gameTypes'] = count($row['_types']);
            unset($row['_types']);
            return $row;
        }, $rows),
    );

    $overallStats = [
        'totalTeachers' => array_sum(array_column($languageDataset, 'teachers')),
        'activeTeachers' => array_sum(array_column($languageDataset, 'activeTeachers')),
        'totalStudents' => array_sum(array_column($languageDataset, 'students')),
        'activeStudents' => array_sum(array_column($languageDataset, 'activeStudents')),
        'totalQuizzes' => array_sum(array_column($languageDataset, 'quizzes')),
        'totalGames' => array_sum(array_column($languageDataset, 'miniGames')),
        'totalGameTypes' => count($allGameTypes),
        'languageCount' => count(array_filter($languageDataset, static fn($row) => $row['id'] !== 'lang:unclassified')),
        'hasUserLang' => $hasUserLanguage,
    ];
@endphp
@extends('layouts.lms')

@section('title', 'Dashboard Staff')

@section('content')
    <div class="container-fluid py-3 px-1 px-md-2">

        {{-- 1. Header Judul & Filter Bahasa --}}
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Dashboard</h1>
                <p class="text-muted small mb-0">
                    Selamat datang, <span class="fw-semibold text-dark">{{ $user->name }}</span> — Ringkasan Akademik &amp;
                    Konten Pembelajaran
                </p>
            </div>

            {{-- Filter Dropdown Bahasa --}}
            <div
                class="d-inline-flex align-items-center gap-2 bg-white border rounded-3 px-3 py-2 shadow-sm align-self-start align-self-md-auto">
                <label for="languageFilter"
                    class="d-flex align-items-center gap-1 small fw-semibold text-muted mb-0 text-nowrap">
                    <i class="bi bi-funnel-fill text-primary"></i>
                    <span>Filter Bahasa:</span>
                </label>
                <select id="languageFilter" class="form-select form-select-sm fw-semibold border-0 bg-light text-dark"
                    style="min-width: 150px; cursor: pointer;">
                    <option value="all">Semua Bahasa</option>
                    @foreach ($languageDataset as $lang)
                        <option value="{{ $lang['id'] }}">{{ $lang['name'] }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if (!$hasUserLanguage || !$hasQuizLanguage || ($hasMiniGames && !$hasGameLanguage))
            <div class="alert alert-light border small mb-4">
                Data tanpa kolom atau nilai bahasa masuk kategori Belum Dikategorikan.
            </div>
        @endif
        @if (!$hasMiniGames)
            <div class="alert alert-light border small mb-4">
                Tabel mini_games belum tersedia; statistik mini games belum dapat dihitung.
            </div>
        @elseif (!$hasGameType)
            <div class="alert alert-light border small mb-4">
                Kolom type mini_games belum tersedia; jumlah tipe permainan belum dapat dihitung.
            </div>
        @endif

        {{-- 2. Grid 4 Kartu KPI Utama --}}
        <div class="row g-3 g-xl-4 mb-4">
            {{-- KPI 1: Jumlah Pengajar --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div>
                                <p class="text-uppercase fw-semibold text-muted mb-2"
                                    style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                    Jumlah Pengajar
                                </p>
                                <div class="d-flex align-items-baseline gap-2">
                                    <h2 id="kpiTeachersValue" class="fw-bold text-dark mb-0">
                                        {{ number_format($overallStats['totalTeachers'], 0, ',', '.') }}
                                    </h2>
                                    <span class="small fw-semibold text-muted">Pengajar</span>
                                </div>
                            </div>
                            <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width: 44px; height: 44px;">
                                <i class="bi bi-mortarboard-fill fs-5"></i>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between small">
                            <span id="kpiTeachersSub" class="text-success fw-medium d-flex align-items-center gap-1">
                                <span class="rounded-circle bg-success d-inline-block"
                                    style="width: 7px; height: 7px;"></span>
                                {{ number_format($overallStats['activeTeachers'], 0, ',', '.') }} pengajar dengan akses
                                aktif
                            </span>
                            <span id="kpiTeachersBadge" class="badge bg-light text-secondary border">Semua</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KPI 2: Jumlah Murid --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div>
                                <p class="text-uppercase fw-semibold text-muted mb-2"
                                    style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                    Jumlah Murid
                                </p>
                                <div class="d-flex align-items-baseline gap-2">
                                    <h2 id="kpiStudentsValue" class="fw-bold text-dark mb-0">
                                        {{ number_format($overallStats['totalStudents'], 0, ',', '.') }}
                                    </h2>
                                    <span class="small fw-semibold text-muted">Murid</span>
                                </div>
                            </div>
                            <div class="rounded-3 bg-info-subtle text-info-emphasis d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width: 44px; height: 44px;">
                                <i class="bi bi-people-fill fs-5"></i>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between small">
                            @php
                                $studentPct =
                                    $overallStats['totalStudents'] > 0
                                        ? number_format(
                                            ($overallStats['activeStudents'] / $overallStats['totalStudents']) * 100,
                                            1,
                                            ',',
                                            '.',
                                        )
                                        : '0';
                            @endphp
                            <span id="kpiStudentsSub" class="text-success fw-medium d-flex align-items-center gap-1">
                                <span class="rounded-circle bg-success d-inline-block"
                                    style="width: 7px; height: 7px;"></span>
                                {{ number_format($overallStats['activeStudents'], 0, ',', '.') }} murid dengan akses aktif
                            </span>
                            <span id="kpiStudentsBadge"
                                class="badge bg-light text-secondary border">{{ $studentPct }}%</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KPI 3: Jumlah Total Quiz --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div>
                                <p class="text-uppercase fw-semibold text-muted mb-2"
                                    style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                    Jumlah Total Quiz
                                </p>
                                <div class="d-flex align-items-baseline gap-2">
                                    <h2 id="kpiQuizzesValue" class="fw-bold mb-0" style="color: #1E1B4B;">
                                        {{ number_format($overallStats['totalQuizzes'], 0, ',', '.') }}
                                    </h2>
                                    <span class="small fw-semibold text-muted">Quiz</span>
                                </div>
                            </div>
                            <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width: 44px; height: 44px; color: #1E1B4B;">
                                <i class="bi bi-file-earmark-text-fill fs-5"></i>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between small">
                            @php
                                $avgQuiz =
                                    count($languageDataset) > 0
                                        ? round($overallStats['totalQuizzes'] / count($languageDataset))
                                        : 0;
                            @endphp
                            <span id="kpiQuizzesSub" class="text-muted fw-medium">
                                Rata-rata <strong class="text-dark">{{ $avgQuiz }} quiz</strong> per kategori
                            </span>
                            <span id="kpiQuizzesBadge" class="badge bg-primary-subtle text-primary">Bank Quiz</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KPI 4: Jumlah Total Mini Games --}}
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div>
                                <p class="text-uppercase fw-semibold text-muted mb-2"
                                    style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                    Jumlah Total Mini Games
                                </p>
                                <div class="d-flex align-items-baseline gap-2">
                                    <h2 id="kpiGamesValue" class="fw-bold text-success mb-0">
                                        {{ number_format($overallStats['totalGames'], 0, ',', '.') }}
                                    </h2>
                                    <span class="small fw-semibold text-muted">Mini Games</span>
                                </div>
                            </div>
                            <div class="rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center flex-shrink-0"
                                style="width: 44px; height: 44px;">
                                <i class="bi bi-controller fs-5"></i>
                            </div>
                        </div>
                        <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between small">
                            <span id="kpiGamesSub" class="text-muted fw-medium">
                                <strong class="text-dark">{{ $overallStats['totalGameTypes'] }} tipe</strong> permainan
                                interaktif
                            </span>
                            <span id="kpiGamesBadge" class="badge bg-success-subtle text-success">Aktif</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Grid Visualisasi Tengah (7 Kolom Kiri + 5 Kolom Kanan) --}}
        <div class="row g-3 g-xl-4 mb-4">
            {{-- Kiri: Grouped Bar Chart Quiz & Mini Games per Bahasa --}}
            <div class="col-12 col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div
                            class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
                            <div>
                                <h3 class="h6 fw-bold text-dark mb-1">Perbandingan Jumlah Quiz &amp; Mini Games per Bahasa
                                </h3>
                                <p class="small text-muted mb-0">Distribusi bank soal evaluasi dan modul mini games
                                    interaktif per program bahasa</p>
                            </div>
                            <div class="d-flex align-items-center gap-3 small fw-semibold flex-shrink-0">
                                <span class="d-flex align-items-center gap-1">
                                    <span class="rounded-1 d-inline-block"
                                        style="width: 12px; height: 12px; background-color: #1E1B4B;"></span>
                                    Total Quiz
                                </span>
                                <span class="d-flex align-items-center gap-1">
                                    <span class="rounded-1 d-inline-block"
                                        style="width: 12px; height: 12px; background-color: #10B981;"></span>
                                    Total Mini Games
                                </span>
                            </div>
                        </div>
                        <div class="position-relative w-100" style="height: 310px;">
                            <canvas id="contentComparisonChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kanan: Horizontal Bar Chart Distribusi Murid & Pengajar per Bahasa --}}
            <div class="col-12 col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div
                            class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
                            <div>
                                <h3 class="h6 fw-bold text-dark mb-1">Distribusi Murid &amp; Pengajar per Bahasa</h3>
                                <p class="small text-muted mb-0">Perbandingan populasi peserta didik dan tenaga pengajar
                                    terdaftar</p>
                            </div>
                            <div class="d-flex align-items-center gap-3 small fw-semibold flex-shrink-0">
                                <span class="d-flex align-items-center gap-1">
                                    <span class="rounded-1 d-inline-block"
                                        style="width: 10px; height: 10px; background-color: #3B82F6;"></span>
                                    Murid
                                </span>
                                <span class="d-flex align-items-center gap-1">
                                    <span class="rounded-1 d-inline-block"
                                        style="width: 10px; height: 10px; background-color: #F59E0B;"></span>
                                    Pengajar
                                </span>
                            </div>
                        </div>
                        <div class="position-relative w-100" style="height: 310px;">
                            <canvas id="peopleDistributionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Tabel Rincian Data Akademik & Konten per Bahasa --}}
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div
                class="card-header bg-white border-bottom p-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h3 class="h6 fw-bold text-dark mb-0">Rincian Data Akademik &amp; Konten per Bahasa</h3>
                        <span id="activeFilterPill"
                            class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle d-none">
                            Filter Aktif
                        </span>
                    </div>
                    <p class="small text-muted mb-0 mt-1">Klik baris bahasa untuk menyorot dan menyinkronkan ringkasan KPI
                        secara langsung</p>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" id="resetFilterBtn" class="btn btn-sm btn-outline-primary d-none text-nowrap">
                        Reset Filter
                    </button>
                    <div class="input-group input-group-sm" style="min-width: 230px;">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" id="tableSearchInput" class="form-control bg-light border-start-0"
                            placeholder="Cari bahasa atau kode...">
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase small text-muted">
                        <tr>
                            <th class="ps-4 py-3">Bahasa</th>
                            <th class="py-3 text-end">Jumlah Pengajar</th>
                            <th class="py-3 text-end">Jumlah Murid</th>
                            <th class="py-3 text-center">Rasio Pengajar : Murid</th>
                            <th class="py-3 text-end">Jumlah Total Quiz</th>
                            <th class="py-3 text-end">Jumlah Total Mini Games</th>
                            <th class="pe-4 py-3 text-end">Total Aktivitas</th>
                        </tr>
                    </thead>
                    <tbody id="languageTableBody"></tbody>
                    <tfoot id="languageTableFoot" class="table-light fw-bold border-top"></tfoot>
                </table>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const languageDataset = {{ \Illuminate\Support\Js::from($languageDataset) }};
            const overallStats = {{ \Illuminate\Support\Js::from($overallStats) }};

            let selectedLanguage = 'all';
            let searchQuery = '';
            let comparisonChart = null;
            let peopleChart = null;

            const formatNumber = (num) => Number(num || 0).toLocaleString('id-ID');

            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[char]);

            function updateKpiCards(filterVal) {
                const filtered = filterVal === 'all' ?
                    languageDataset :
                    languageDataset.filter((item) => item.id === filterVal);

                let totalTeachers = filtered.reduce((sum, item) => sum + item.teachers, 0);
                let activeTeachers = filtered.reduce((sum, item) => sum + item.activeTeachers, 0);
                let totalStudents = filtered.reduce((sum, item) => sum + item.students, 0);
                let activeStudents = filtered.reduce((sum, item) => sum + item.activeStudents, 0);
                let totalQuizzes = filtered.reduce((sum, item) => sum + item.quizzes, 0);
                let totalGames = filtered.reduce((sum, item) => sum + item.miniGames, 0);

                if (filterVal === 'all') {
                    totalTeachers = overallStats.totalTeachers ?? totalTeachers;
                    activeTeachers = overallStats.activeTeachers ?? activeTeachers;
                    totalStudents = overallStats.totalStudents ?? totalStudents;
                    activeStudents = overallStats.activeStudents ?? activeStudents;
                    totalQuizzes = overallStats.totalQuizzes ?? totalQuizzes;
                    totalGames = overallStats.totalGames ?? totalGames;
                }

                document.getElementById('kpiTeachersValue').textContent = formatNumber(totalTeachers);
                document.getElementById('kpiStudentsValue').textContent = formatNumber(totalStudents);
                document.getElementById('kpiQuizzesValue').textContent = formatNumber(totalQuizzes);
                document.getElementById('kpiGamesValue').textContent = formatNumber(totalGames);

                document.getElementById('kpiTeachersSub').innerHTML = `
            <span class="rounded-circle bg-success d-inline-block" style="width: 7px; height: 7px;"></span>
            ${formatNumber(activeTeachers)} pengajar dengan akses aktif
        `;
                document.getElementById('kpiTeachersBadge').textContent = filterVal === 'all' ? 'Semua' : (filtered[
                    0]?.name ?? '—');

                const activeStudentPct = totalStudents > 0 ?
                    ((activeStudents / totalStudents) * 100).toFixed(1).replace('.', ',') :
                    '0';

                document.getElementById('kpiStudentsSub').innerHTML = `
            <span class="rounded-circle bg-success d-inline-block" style="width: 7px; height: 7px;"></span>
            ${formatNumber(activeStudents)} murid dengan akses aktif
        `;
                document.getElementById('kpiStudentsBadge').textContent = `${activeStudentPct}%`;

                if (filterVal === 'all') {
                    const avgQuiz = languageDataset.length > 0 ? Math.round(totalQuizzes / languageDataset.length) :
                        0;
                    document.getElementById('kpiQuizzesSub').innerHTML =
                        `Rata-rata <strong class="text-dark">${avgQuiz} quiz</strong> per kategori`;
                    document.getElementById('kpiGamesSub').innerHTML =
                        `<strong class="text-dark">${formatNumber(overallStats.totalGameTypes)} tipe</strong> permainan interaktif`;
                } else {
                    const langObj = filtered[0];
                    const totalActivity = (langObj?.quizzes || 0) + (langObj?.miniGames || 0);
                    const quizShare = totalActivity > 0 ? Math.round((langObj.quizzes / totalActivity) * 100) : 0;
                    document.getElementById('kpiQuizzesSub').innerHTML =
                        `Porsi <strong class="text-dark">${quizShare}%</strong> dari aktivitas ${escapeHtml(langObj?.name)}`;
                    document.getElementById('kpiGamesSub').innerHTML =
                        `<strong class="text-dark">${langObj?.gameTypes || 0} tipe</strong> permainan di ${escapeHtml(langObj?.name)}`;
                }

                const activePill = document.getElementById('activeFilterPill');
                const resetBtn = document.getElementById('resetFilterBtn');
                if (filterVal !== 'all') {
                    activePill.textContent = `Bahasa: ${filtered[0]?.name ?? filterVal}`;
                    activePill.classList.remove('d-none');
                    resetBtn.classList.remove('d-none');
                } else {
                    activePill.classList.add('d-none');
                    resetBtn.classList.add('d-none');
                }
            }

            function selectLanguage(langId) {
                const nextVal = langId;
                selectedLanguage = nextVal;
                document.getElementById('languageFilter').value = nextVal;

                updateKpiCards(selectedLanguage);
                highlightChartsLanguage(selectedLanguage);
                renderTable();
            }

            function renderTable() {
                const tbody = document.getElementById('languageTableBody');
                const tfoot = document.getElementById('languageTableFoot');

                const visibleRows = languageDataset.filter((item) => {
                    return (
                        item.name.toLowerCase().includes(searchQuery.toLowerCase()) ||
                        item.code.toLowerCase().includes(searchQuery.toLowerCase())
                    );
                });

                if (visibleRows.length === 0) {
                    tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="py-4 text-center text-muted small">
                        Tidak ditemukan data bahasa yang sesuai dengan kata kunci "<strong>${escapeHtml(searchQuery)}</strong>".
                    </td>
                </tr>
            `;
                    tfoot.innerHTML = '';
                    return;
                }

                tbody.innerHTML = visibleRows.map((item) => {
                    const isHighlighted = selectedLanguage !== 'all' && selectedLanguage === item.id;
                    const isDimmed = selectedLanguage !== 'all' && selectedLanguage !== item.id;
                    const totalActivity = item.quizzes + item.miniGames;
                    const ratioValue = item.teachers > 0 ? Math.round(item.students / item.teachers) : 0;

                    const rowClass = isHighlighted ?
                        'table-primary' :
                        isDimmed ?
                        'opacity-50' :
                        '';

                    return `
                <tr data-lang-id="${escapeHtml(item.id)}" class="${rowClass}" style="cursor: pointer;" title="Klik untuk memfilter data ${escapeHtml(item.name)}">
                    <td class="ps-4 py-3 text-nowrap">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge border ${escapeHtml(item.badgeClass)} fw-bold" style="width: 32px;">
                                ${escapeHtml(item.code)}
                            </span>
                            <span class="fw-semibold text-dark">${escapeHtml(item.name)}</span>
                            ${isHighlighted ? '<span class="badge bg-primary text-uppercase" style="font-size: 0.65rem;">Dipilih</span>' : ''}
                        </div>
                    </td>
                    <td class="py-3 text-end fw-medium">${formatNumber(item.teachers)}</td>
                    <td class="py-3 text-end fw-medium">${formatNumber(item.students)}</td>
                    <td class="py-3 text-center">
                        <span class="badge rounded-pill bg-light text-dark border">
                            ${item.teachers > 0 ? `1 : ${ratioValue}` : '—'}
                        </span>
                    </td>
                    <td class="py-3 text-end">
                        <span class="badge bg-primary-subtle text-primary-emphasis">
                            ${formatNumber(item.quizzes)}
                        </span>
                    </td>
                    <td class="py-3 text-end">
                        <span class="badge bg-success-subtle text-success">
                            ${formatNumber(item.miniGames)}
                        </span>
                    </td>
                    <td class="pe-4 py-3 text-end fw-bold text-dark">${formatNumber(totalActivity)}</td>
                </tr>
            `;
                }).join('');

                tbody.querySelectorAll('tr[data-lang-id]').forEach((row) => {
                    row.addEventListener('click', () => selectLanguage(selectedLanguage === row.dataset
                        .langId ? 'all' : row.dataset.langId));
                });

                const sumTeachers = visibleRows.reduce((acc, r) => acc + r.teachers, 0);
                const sumStudents = visibleRows.reduce((acc, r) => acc + r.students, 0);
                const sumQuizzes = visibleRows.reduce((acc, r) => acc + r.quizzes, 0);
                const sumGames = visibleRows.reduce((acc, r) => acc + r.miniGames, 0);
                const sumTotalActivity = sumQuizzes + sumGames;
                const avgRatio = sumTeachers > 0 ? Math.round(sumStudents / sumTeachers) : 0;

                tfoot.innerHTML = `
            <tr>
                <td class="ps-4 py-3">Total Tampilan (${visibleRows.length} Kategori)</td>
                <td class="py-3 text-end">${formatNumber(sumTeachers)}</td>
                <td class="py-3 text-end">${formatNumber(sumStudents)}</td>
                <td class="py-3 text-center">
                    <span class="badge rounded-pill bg-secondary-subtle text-dark">
                        ${sumTeachers > 0 ? `1 : ${avgRatio}` : '—'}
                    </span>
                </td>
                <td class="py-3 text-end" style="color: #1E1B4B;">${formatNumber(sumQuizzes)}</td>
                <td class="py-3 text-end text-success">${formatNumber(sumGames)}</td>
                <td class="pe-4 py-3 text-end">${formatNumber(sumTotalActivity)}</td>
            </tr>
        `;
            }

            function initCharts() {
                if (typeof Chart === 'undefined') return;
                const labels = languageDataset.map((d) => d.name);

                const ctxBar = document.getElementById('contentComparisonChart')?.getContext('2d');
                if (ctxBar) {
                    comparisonChart = new Chart(ctxBar, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                    label: 'Total Quiz',
                                    data: languageDataset.map((d) => d.quizzes),
                                    backgroundColor: languageDataset.map(() => '#1E1B4B'),
                                    hoverBackgroundColor: '#312E81',
                                    borderRadius: 6,
                                    barPercentage: 0.72,
                                    categoryPercentage: 0.65,
                                },
                                {
                                    label: 'Total Mini Games',
                                    data: languageDataset.map((d) => d.miniGames),
                                    backgroundColor: languageDataset.map(() => '#10B981'),
                                    hoverBackgroundColor: '#059669',
                                    borderRadius: 6,
                                    barPercentage: 0.72,
                                    categoryPercentage: 0.65,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                mode: 'index',
                                intersect: false
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#0F172A',
                                    padding: 12,
                                    cornerRadius: 10,
                                    callbacks: {
                                        afterBody(context) {
                                            const idx = context[0].dataIndex;
                                            const item = languageDataset[idx];
                                            const total = item.quizzes + item.miniGames;
                                            return `\nTotal Aktivitas: ${total} modul\nPengajar: ${item.teachers} | Murid: ${item.students}`;
                                        },
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        font: {
                                            weight: '600'
                                        },
                                        color: '#334155'
                                    },
                                },
                                y: {
                                    beginAtZero: true,
                                    grid: {
                                        color: '#F1F5F9'
                                    },
                                    ticks: {
                                        color: '#64748B',
                                        precision: 0
                                    },
                                },
                            },
                        },
                    });
                }

                const ctxPeople = document.getElementById('peopleDistributionChart')?.getContext('2d');
                if (ctxPeople) {
                    peopleChart = new Chart(ctxPeople, {
                        type: 'bar',
                        data: {
                            labels,
                            datasets: [{
                                    label: 'Jumlah Murid',
                                    data: languageDataset.map((d) => d.students),
                                    backgroundColor: languageDataset.map(() => '#3B82F6'),
                                    hoverBackgroundColor: '#2563EB',
                                    borderRadius: 5,
                                    barPercentage: 0.72,
                                    categoryPercentage: 0.7,
                                },
                                {
                                    label: 'Jumlah Pengajar',
                                    data: languageDataset.map((d) => d.teachers),
                                    backgroundColor: languageDataset.map(() => '#F59E0B'),
                                    hoverBackgroundColor: '#D97706',
                                    borderRadius: 5,
                                    barPercentage: 0.72,
                                    categoryPercentage: 0.7,
                                },
                            ],
                        },
                        options: {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: {
                                mode: 'index',
                                intersect: false
                            },
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: '#0F172A',
                                    padding: 12,
                                    cornerRadius: 10,
                                    callbacks: {
                                        afterBody(context) {
                                            const idx = context[0].dataIndex;
                                            const item = languageDataset[idx];
                                            const ratio = item.teachers > 0 ? Math.round(item.students /
                                                item.teachers) : 0;
                                            return item.teachers > 0 ?
                                                `\nRasio Pengajar : Murid = 1 : ${ratio}` :
                                                '\nRasio tidak tersedia (tidak ada pengajar)';
                                        },
                                    },
                                },
                            },
                            scales: {
                                x: {
                                    beginAtZero: true,
                                    grid: {
                                        color: '#F1F5F9'
                                    },
                                    ticks: {
                                        color: '#64748B',
                                        precision: 0
                                    },
                                },
                                y: {
                                    grid: {
                                        display: false
                                    },
                                    ticks: {
                                        font: {
                                            weight: '600'
                                        },
                                        color: '#334155'
                                    },
                                },
                            },
                        },
                    });
                }
            }

            function highlightChartsLanguage(filterVal) {
                if (comparisonChart) {
                    comparisonChart.data.datasets[0].backgroundColor = languageDataset.map((item) =>
                        filterVal === 'all' || item.id === filterVal ? '#1E1B4B' : 'rgba(30, 27, 75, 0.2)'
                    );
                    comparisonChart.data.datasets[1].backgroundColor = languageDataset.map((item) =>
                        filterVal === 'all' || item.id === filterVal ? '#10B981' : 'rgba(16, 185, 129, 0.2)'
                    );
                    comparisonChart.update();
                }

                if (peopleChart) {
                    peopleChart.data.datasets[0].backgroundColor = languageDataset.map((item) =>
                        filterVal === 'all' || item.id === filterVal ? '#3B82F6' : 'rgba(59, 130, 246, 0.2)'
                    );
                    peopleChart.data.datasets[1].backgroundColor = languageDataset.map((item) =>
                        filterVal === 'all' || item.id === filterVal ? '#F59E0B' : 'rgba(245, 158, 11, 0.25)'
                    );
                    peopleChart.update();
                }
            }

            updateKpiCards(selectedLanguage);
            initCharts();
            renderTable();

            document.getElementById('languageFilter')?.addEventListener('change', (e) => {
                selectLanguage(e.target.value);
            });

            document.getElementById('resetFilterBtn')?.addEventListener('click', () => {
                selectLanguage('all');
            });

            document.getElementById('tableSearchInput')?.addEventListener('input', (e) => {
                searchQuery = e.target.value.trim();
                renderTable();
            });
        });
    </script>

@include('partials.peserta-baru-completeness-table', ['targetRole' => 'aa'])
@endsection

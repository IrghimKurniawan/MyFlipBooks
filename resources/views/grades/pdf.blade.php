<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi Nilai &amp; Evaluasi Pembelajaran</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 35pt 42pt 38pt;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 7.5pt;
            color: #334155;
            margin: 0;
            line-height: 1.38;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            table-layout: fixed;
        }

        th,
        td {
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        .header {
            border-bottom: 1.5pt solid #243e76;
            margin-bottom: 27pt;
        }

        .header td {
            vertical-align: middle;
            padding: 0 0 8pt;
        }

        .header-logo {
            width: 38%;
        }

        .header-logo img {
            width: 180pt;
            max-width: 96%;
            height: auto;
        }

        .doc-title {
            font-size: 10pt;
            font-weight: bold;
            line-height: 1.3;
            color: #244579;
        }

        .doc-subtitle {
            font-size: 7.1pt;
            font-style: italic;
            color: #475569;
            margin-top: 3pt;
        }

        .section-title {
            color: #203a8b;
            font-size: 8.6pt;
            font-weight: bold;
            border-bottom: 1pt solid #203a8b;
            margin: 11pt 0 6pt;
            padding-bottom: 5pt;
            page-break-after: avoid;
        }

        .section-en {
            display: block;
            font-size: 7.4pt;
            color: #475569;
            font-weight: normal;
            font-style: italic;
            margin: 1pt 0 0 10pt;
        }

        .data-table th,
        .data-table td {
            border: .45pt solid #c2cfdf;
            padding: 4.5pt 4pt;
            vertical-align: top;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table th {
            background: #203a84;
            color: #fff;
            font-weight: bold;
            font-size: 7pt;
            text-align: left;
            vertical-align: middle;
        }

        .data-table th small {
            color: #e1e9ff;
            display: block;
            font-size: 6.1pt;
            font-weight: normal;
            font-style: italic;
            margin-top: 2pt;
        }

        .data-table .label-cell {
            background: #eff3f8;
            color: #203a84;
            font-weight: bold;
        }

        .label-en {
            display: block;
            font-size: 6.3pt;
            font-weight: normal;
            font-style: italic;
            color: #475569;
            margin-top: 1pt;
        }

        .data-table .center {
            text-align: center;
            vertical-align: middle;
        }

        .data-table .stripe {
            background: #f6f8fb;
        }

        .data-table .overall {
            background: #dce8fa;
            color: #203a84;
            font-weight: bold;
        }

        .score-table {
            font-size: 7pt;
        }

        .score-table th,
        .score-table td {
            padding: 4pt 2pt;
        }

        .score-table .test-label {
            padding-left: 4pt;
        }

        .score-note {
            font-size: 6.5pt;
            color: #64748b;
            margin: 4pt 0;
        }

        .preserve {
            white-space: pre-wrap;
        }

        .new-page {
            page-break-before: always;
        }

        .signing {
            margin-top: 24pt;
            page-break-inside: avoid;
        }

        .signature-table {
            margin-top: 8pt;
            table-layout: fixed;
        }

        .signature-table td {
            width: 33.333%;
            padding-right: 6pt;
            vertical-align: top;
        }

        .signature-space {
            height: 43pt;
        }

        .signature-name {
            color: #203a84;
            font-weight: bold;
            font-size: 7.8pt;
        }

        .signature-role {
            font-size: 6.5pt;
            font-style: italic;
            color: #475569;
        }

        .copy-notice {
            color: #64748b;
            font-size: 7pt;
            margin-top: 7pt;
        }

        .subsection-title {
            color: #203a84;
            font-size: 8pt;
            font-weight: bold;
            margin: 9pt 0 5pt;
            page-break-after: avoid;
        }
    </style>
</head>

<body>
    @php
        $logoPath = public_path('images/header.png');
        if (!is_file($logoPath)) {
            $logoPath = public_path('images/header.png');
        }

        $formatScore = fn($value) => $value === null ? '—' : number_format((float) $value, 2, ',', '.');

        // KKM dan predikat dipertahankan dari template lama. Pembulatan sama dengan tampilan.
        $predicate = function ($value) {
            if ($value === null) {
                return ['letter' => '—', 'label' => '—'];
            }
            $value = round((float) $value, 2);
            if ($value >= 90) {
                return ['letter' => 'A+', 'label' => 'Istimewa'];
            }
            if ($value >= 80) {
                return ['letter' => 'A', 'label' => 'Sangat Baik'];
            }
            if ($value >= 75) {
                return ['letter' => 'B', 'label' => 'Baik'];
            }
            return ['letter' => 'C', 'label' => 'Perlu Penguatan'];
        };
        $overallPredicate = $predicate($averageScore);
    @endphp

    <table class="header">
        <tr>
            <td class="header-logo">
                @if (is_file($logoPath))
                    <img src="{{ $logoPath }}" alt="Kukche Languages">
                @else
                    <strong style="font-size: 13pt; color: #203a84;">Kukche Languages</strong>
                @endif
            </td>
            <td>
                <div class="doc-title">LAPORAN REKAPITULASI NILAI &amp; EVALUASI PEMBELAJARAN</div>
                <div class="doc-subtitle">Academic Progress &amp; Cumulative Grade Report</div>
            </td>
        </tr>
    </table>

    <div class="section-title">
        A. INFORMASI PESERTA &amp; PROGRAM
        <span class="section-en">Student &amp; Program Information</span>
    </div>
    <table class="data-table">
        <colgroup>
            <col style="width: 20%">
            <col style="width: 30%">
            <col style="width: 20%">
            <col style="width: 30%">
        </colgroup>
        <tbody>
            <tr>
                <td class="label-cell">Nama Peserta<span class="label-en">Student Name</span></td>
                <td>{{ $report['student'] }}</td>
                <td class="label-cell">Cabang<span class="label-en">Branch</span></td>
                <td>{{ $report['branch'] }}</td>
            </tr>
            <tr>
                <td class="label-cell">Bahasa<span class="label-en">Language</span></td>
                <td>{{ $report['language'] }}</td>
                <td class="label-cell">Level<span class="label-en">Level</span></td>
                <td>{{ $report['level'] }}</td>
            </tr>
            <tr>
                <td class="label-cell">Periode Rekap<span class="label-en">Reporting Period</span></td>
                <td>{{ $report['period'] }}</td>
                <td class="label-cell">Buku<span class="label-en">Textbook</span></td>
                <td>{{ $report['book'] }}</td>
            </tr>
            <tr>
                <td class="label-cell">Pengajar<span class="label-en">Teacher</span></td>
                <td>{{ $report['teacher'] }}</td>
                <td class="label-cell">Paket / JP<span class="label-en">Package</span></td>
                <td>{{ $report['package'] }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">
        B. REKAPITULASI NILAI EVALUASI
        <span class="section-en">Evaluation Score Summary</span>
    </div>
    <div class="subsection-title">
        B.1 Penilaian Akademik

        <span class="label-en">
            Academic Assessments
        </span>
    </div>
    <table class="data-table score-table">
        <colgroup>
            <col style="width: 6%">
            <col style="width: 25%">
            <col style="width: 12%">
            <col style="width: 8.5%">
            <col style="width: 8.5%">
            <col style="width: 8.5%">
            <col style="width: 8.5%">
            <col style="width: 11%">
            <col style="width: 12%">
        </colgroup>
        <thead>
            <tr>
                <th class="center">No.</th>
                <th>Jenis Evaluasi / Tes<small>Evaluation / Test</small></th>
                <th class="center">Periode<small>Period</small></th>
                @foreach ($skills as $skill)
                    <th class="center">{{ $skill['label'] }}<small>{{ $skill['english'] }}</small></th>
                @endforeach
                <th class="center">Rata-rata / Akhir<small>Average / Final</small></th>
                <th class="center">Predikat<small>Predicate</small></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($grades as $grade)
                @php
                    $date = $grade->evaluation_date?->copy() ?? $grade->created_at?->copy()->timezone('Asia/Jakarta');
                    $rowPredicate = $predicate($grade->score);
                @endphp
                <tr class="{{ $loop->even ? 'stripe' : '' }}">
                    <td class="center">{{ $loop->iteration }}</td>
                    <td class="test-label">{{ $grade->title }}</td>
                    <td class="center">{{ $date?->locale('id')->translatedFormat('M Y') ?? '—' }}</td>
                    @foreach ($skills as $field => $skill)
                        <td class="center">{{ $formatScore($grade->{$field}) }}</td>
                    @endforeach
                    <td class="center"><strong>{{ $formatScore($grade->score) }}</strong></td>
                    <td class="center"><strong>{{ $rowPredicate['letter'] }}</strong></td>
                </tr>
            @empty

                <tr>
                    <td colspan="{{ 5 + count($skills) }}" class="center">
                        Belum ada penilaian akademik.
                    </td>
                </tr>

            @endforelse
            <tr class="overall">
                <td></td>
                <div class="subsection-title">
                    B.1 Penilaian Akademik

                    <span class="label-en">
                        Academic Assessments
                    </span>
                </div>
                <td></td>
                @foreach ($skills as $field => $skill)
                    <td class="center">{{ $formatScore($skillAverages[$field] ?? null) }}</td>
                @endforeach
                <td class="center">{{ $formatScore($averageScore) }}</td>
                <td class="center">{{ $overallPredicate['letter'] }}</td>
            </tr>
        </tbody>
    </table>
    @if ($grades->contains(fn($grade) => collect(array_keys($skills))->contains(fn($field) => $grade->{$field} === null)))
        <p class="score-note">— = nilai belum tersedia. Rata-rata aspek dihitung hanya dari skor aspek yang tersedia;
            nilai umum lama tetap dihitung dalam rata-rata akhir.</p>
    @endif
    {{-- B.2 NILAI TUGAS --}}

    <div class="subsection-title">
        B.2 Nilai Tugas

        <span class="label-en">
            Homework Scores
        </span>
    </div>

    <table class="data-table score-table">

        <colgroup>
            <col style="width: 6%">
            <col style="width: 38%">
            <col style="width: 24%">
            <col style="width: 20%">
            <col style="width: 12%">
        </colgroup>

        <thead>
            <tr>

                <th class="center">No.</th>

                <th>
                    Judul Tugas
                    <small>Assignment</small>
                </th>

                <th>
                    Pengajar
                    <small>Teacher</small>
                </th>

                <th class="center">
                    Tanggal Pemeriksaan
                    <small>Review Date</small>
                </th>

                <th class="center">
                    Nilai
                    <small>Score</small>
                </th>

            </tr>
        </thead>

        <tbody>

            @forelse ($homeworkGrades as $homework)
                <tr class="{{ $loop->even ? 'stripe' : '' }}">

                    <td class="center">
                        {{ $loop->iteration }}
                    </td>

                    <td class="test-label">
                        {{ $homework->title }}
                    </td>

                    <td>
                        {{ $homework->teacher?->name ?? '-' }}
                    </td>

                    <td class="center">
                        {{ $homework->reviewed_at?->copy()->timezone('Asia/Jakarta')->format('d/m/Y') ?? '-' }}
                    </td>

                    <td class="center">
                        <strong>
                            {{ $formatScore($homework->score) }}
                        </strong>
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="5" class="center">
                        Belum ada nilai tugas.
                    </td>
                </tr>
            @endforelse

            {{-- RATA-RATA TUGAS --}}
            <tr class="overall">

                <td colspan="4" class="test-label">

                    Rata-rata Tugas

                    <span class="label-en">
                        Homework Average
                    </span>

                </td>

                <td class="center">

                    <strong>
                        {{ $formatScore($homeworkAverage) }}
                    </strong>

                </td>

            </tr>

        </tbody>

    </table>
    <div class="section-title">
        C. EVALUASI KEMAMPUAN PER ASPEK BAHASA
        <span class="section-en">Skill-by-Skill Competency Evaluation</span>
    </div>
    <table class="data-table">
        <colgroup>
            <col style="width: 23%">
            <col style="width: 16%">
            <col style="width: 61%">
        </colgroup>
        <thead>
            <tr>
                <th>Aspek Kemampuan<small>Language Skill</small></th>
                <th class="center">Skor / Predikat<small>Score / Predicate</small></th>
                <th>Capaian &amp; Catatan Evaluasi Pengajar<small>Achievement &amp; Instructor Notes</small></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($skills as $field => $skill)
                @php
                    $value = $skillAverages[$field] ?? null;
                    $skillPredicate = $predicate($value);
                @endphp
                <tr class="{{ $loop->even ? 'stripe' : '' }}">
                    <td style="color: #203a84; font-weight: bold;">{{ $skill['label'] }}<span
                            class="label-en">{{ $skill['english'] }}</span></td>
                    <td class="center">
                        <strong>{{ $formatScore($value) }}</strong><br>({{ $skillPredicate['letter'] }})
                    </td>
                    <td class="preserve">{{ $report[$skill['note']] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">
        D. KUALITAS AKADEMIK
        <span class="section-en">Academic Quality</span>
    </div>
    <table class="data-table">
        <colgroup>
            <col style="width: 28%">
            <col style="width: 72%">
        </colgroup>
        <tbody>
            <tr>
                <td class="label-cell">Status Kualitas Akademik<span class="label-en">Academic Quality Status</span>
                </td>
                <td>{{ $report['quality_status'] }}</td>
            </tr>
            <tr>
                <td class="label-cell">Kategori Evaluasi<span class="label-en">Evaluation Category</span></td>
                <td>{{ $report['quality_category'] }}</td>
            </tr>
            <tr>
                <td class="label-cell">Catatan / Alasan<span class="label-en">Remarks / Reason</span></td>
                <td class="preserve">{{ $report['quality_reason'] }}</td>
            </tr>
        </tbody>
    </table>

    <div class="new-page"></div>
    <div class="section-title">
        E. KARAKTER BELAJAR &amp; REKOMENDASI
        <span class="section-en">Learning Character &amp; Recommendations</span>
    </div>
    <table class="data-table">
        <colgroup>
            <col style="width: 28%">
            <col style="width: 72%">
        </colgroup>
        <tbody>
            <tr>
                <td class="label-cell">Karakter &amp; Partisipasi Kelas<span class="label-en">Learning Attitude &amp;
                        Participation</span></td>
                <td class="preserve">{{ $report['attitude'] }}</td>
            </tr>
            <tr>
                <td class="label-cell">Pesan &amp; Rekomendasi Pengajar<span class="label-en">Instructor Feedback
                        &amp;
                        Recommendations</span></td>
                <td class="preserve">{{ $report['recommendation'] }}</td>
            </tr>
        </tbody>
    </table>

    <div class="signing">
        <div>{{ $report['branch'] }}, {{ $report['issued'] }}</div>
        <table class="signature-table">
            <tr>
                <td>
                    Disusun oleh
                    <div class="signature-space"></div>
                    <div class="signature-name">{{ $report['teacher'] }}</div>
                    <div class="signature-role">Pengajar {{ $report['language'] }} / Instructor</div>
                </td>
                <td>
                    Dibuat oleh
                    <div class="signature-space"></div>
                    <div class="signature-name">{{ $report['administration'] }}</div>
                    <div class="signature-role">Academic Administration – Kukche Languages {{ $report['branch'] }}
                    </div>
                </td>
                <td>
                    Diketahui oleh
                    <div class="signature-space"></div>
                    <div class="signature-name">{{ $report['supervisor'] }}</div>
                    <div class="signature-role">Supervisor (SPV) – Kukche Languages</div>
                </td>
            </tr>
        </table>

        @if (!$report['has_details'])
            <p class="copy-notice">Salinan data penilaian; catatan tambahan dan pengesahan rapor belum dilengkapi oleh
                staf.</p>
        @endif
    </div>
</body>

</html>

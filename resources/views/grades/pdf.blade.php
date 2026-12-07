<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <title>Rekapitulasi Nilai - MyFlipbook LMS</title>

    <style>
        @page {
            margin: 30px 35px 45px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
        }

        .header {
            text-align: center;
            border-bottom: 3px solid #120d54;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .header h1 {
            font-size: 23px;
            color: #120d54;
            margin: 0;
        }

        .header h2 {
            font-size: 15px;
            margin: 8px 0;
        }

        .header p {
            font-size: 10px;
            color: #64748b;
            margin: 4px 0;
        }

        .information {
            margin-bottom: 20px;
            line-height: 1.8;
        }

        .summary {
            width: 100%;
            border-spacing: 10px 0;
            margin-bottom: 25px;
            table-layout: fixed;
        }

        .summary td {
            width: 33.33%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 15px;
        }

        .summary-label {
            color: #64748b;
            font-size: 10px;
            margin-bottom: 8px;
        }

        .summary-value {
            font-size: 24px;
            font-weight: bold;
            color: #120d54;
        }

        .grade-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .grade-table thead {
            display: table-header-group;
        }

        .grade-table th {
            background: #120d54;
            color: #ffffff;
            padding: 10px 8px;
            text-align: left;
            border: 1px solid #120d54;
        }

        .grade-table td {
            border: 1px solid #e2e8f0;
            padding: 10px 8px;
            vertical-align: middle;
            word-wrap: break-word;
        }

        .grade-table tr:nth-child(even) {
            background: #f8fafc;
        }

        .grade-table tr {
            page-break-inside: avoid;
        }

        .text-center {
            text-align: center;
        }

        .score {
            font-weight: bold;
        }

        .score-good {
            color: #15803d;
        }

        .score-low {
            color: #dc2626;
        }

        .source-auto {
            color: #15803d;
            font-size: 9px;
        }

        .source-manual {
            color: #64748b;
            font-size: 9px;
        }

        .footer {
            position: fixed;
            bottom: -25px;
            left: 0;
            right: 0;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            color: #64748b;
            font-size: 9px;
            text-align: center;
        }
    </style>

</head>

<body>

    {{-- FOOTER --}}

    <div class="footer">

        Dokumen dihasilkan secara otomatis
        oleh MyFlipbook LMS.

    </div>


    {{-- HEADER --}}

    <div class="header">

        <h1>MyFlipbook LMS</h1>

        <h2>LAPORAN REKAPITULASI NILAI</h2>

        <p>
            Learning Management System
        </p>

    </div>


    {{-- INFORMASI LAPORAN --}}

    <div class="information">

        <strong>Dicetak oleh:</strong>
        {{ $printedBy }}

        <br>

        <strong>Tanggal cetak:</strong>
        {{ $printedAt }}

        <br>

        <strong>Jenis penilaian:</strong>
        {{ $filterType }}

        @if ($searchKeyword)
            <br>

            <strong>Pencarian:</strong>
            {{ $searchKeyword }}
        @endif

    </div>


    {{-- STATISTIK NILAI --}}

    <table class="summary">

        <tr>

            <td>

                <div class="summary-label">
                    Total Data Nilai
                </div>

                <div class="summary-value">
                    {{ $totalGrades }}
                </div>

            </td>

            <td>

                <div class="summary-label">
                    Sudah Dinilai
                </div>

                <div class="summary-value">
                    {{ $gradedCount }}
                </div>

            </td>

            <td>

                <div class="summary-label">
                    Rata-rata Nilai
                </div>

                <div class="summary-value">

                    {{ $averageScore !== null ? number_format($averageScore, 2, ',', '.') : '-' }}

                </div>

            </td>

        </tr>

    </table>


    {{-- TABEL REKAPITULASI --}}

    <table class="grade-table">

        <thead>

            <tr>

                <th style="width: 4%">No</th>

                <th style="width: 17%">Nama Peserta</th>

                <th style="width: 16%">Pengajar / Host</th>

                <th style="width: 25%">Judul Penilaian</th>

                <th style="width: 8%">Jenis</th>

                <th style="width: 8%">Nilai</th>

                <th style="width: 10%">Sumber</th>

                <th style="width: 12%">Tanggal</th>

            </tr>

        </thead>

        <tbody>

            @forelse ($grades as $index => $grade)
                <tr>

                    <td class="text-center">
                        {{ $index + 1 }}
                    </td>

                    <td>
                        {{ $grade->student->name ?? '-' }}
                    </td>

                    <td>
                        {{ $grade->teacher->name ?? '-' }}
                    </td>

                    <td>
                        {{ $grade->title }}
                    </td>

                    <td class="text-center">
                        {{ ucfirst($grade->type) }}
                    </td>

                    <td class="text-center">

                        @if ($grade->score !== null)
                            <span
                                class="score {{ $grade->score >= 75 ? 'score-good' : 'score-low' }}">

                                {{ number_format($grade->score, 2, ',', '.') }}

                            </span>
                        @else
                            Belum dinilai
                        @endif

                    </td>

                    <td class="text-center">

                        @if ($grade->quiz_attempt_id !== null)
                            <span class="source-auto">
                                Otomatis
                            </span>
                        @else
                            <span class="source-manual">
                                Manual
                            </span>
                        @endif

                    </td>

                    <td class="text-center">

                        {{ $grade->created_at ? $grade->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y') : '-' }}

                    </td>

                </tr>

            @empty

                <tr>

                    <td colspan="8" class="text-center">

                        Belum ada data nilai.

                    </td>

                </tr>
            @endforelse

        </tbody>

    </table>

</body>

</html>

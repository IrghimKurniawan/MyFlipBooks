<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi Nilai &amp; Evaluasi Pembelajaran - Kukche Languages</title>
    <style>
        @page {
            margin: 26px 32px 36px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.2px;
            color: #1e293b;
            margin: 0;
            line-height: 1.4;
        }

        /* =============================
   HEADER PDF
============================= */

        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5px solid #0E345A;
            margin-bottom: 14px;
        }

        .header-logo {
            width: 64px;
            padding: 0 12px 12px 0;
            vertical-align: middle;
            text-align: left;
        }

        .header-logo img {
            width: 52px;
            height: auto;
            display: block;
        }

        .header-content {
            vertical-align: middle;
            padding-bottom: 12px;
        }

        .brand-title {
            font-size: 16px;
            font-weight: bold;
            color: #0E345A;
            margin: 0;
        }

        .doc-title {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            margin: 3px 0 2px;
        }

        .doc-subtitle {
            font-size: 8.5px;
            font-style: italic;
            color: #64748b;
            margin: 0;
        }

        .logo-box {
            width: 44px;
            height: 44px;
            background-color: #0E345A;
            color: #ffffff;
            font-size: 22px;
            font-weight: bold;
            text-align: center;
            line-height: 44px;
            border-radius: 6px;
        }

        .brand-title {
            font-size: 16px;
            font-weight: bold;
            color: #0E345A;
            margin: 0;
        }

        .doc-title {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            margin: 2px 0 1px;
        }

        .doc-subtitle {
            font-size: 8.5px;
            font-style: italic;
            color: #64748b;
            margin: 0;
        }

        .section-bar {
            background-color: #0E345A;
            color: #ffffff;
            font-weight: bold;
            font-size: 9.2px;
            padding: 6px 10px;
            margin-top: 12px;
            margin-bottom: 6px;
            letter-spacing: 0.2px;
        }

        .section-sub {
            font-size: 8.2px;
            color: #475569;
            margin-bottom: 6px;
            font-weight: bold;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .info-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            font-size: 8.8px;
        }

        .info-label {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #0f172a;
            width: 18%;
        }

        .info-val {
            width: 32%;
            color: #1e293b;
        }

        .eval-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin-bottom: 6px;
        }

        .eval-table th {
            background-color: #1e3a5f;
            color: #ffffff;
            border: 1px solid #1e3a5f;
            padding: 6px 4px;
            font-size: 8px;
            text-align: center;
            vertical-align: middle;
        }

        .eval-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 5px;
            font-size: 8.4px;
            vertical-align: middle;
            word-wrap: break-word;
        }

        .eval-table tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .summary-row td {
            background-color: #e2e8f0 !important;
            font-weight: bold;
            color: #0f172a;
        }

        .legend-box {
            font-size: 8px;
            color: #475569;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 5px 8px;
            margin-bottom: 10px;
        }

        .aspect-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .aspect-table th {
            background-color: #1e3a5f;
            color: #ffffff;
            border: 1px solid #1e3a5f;
            padding: 6px 8px;
            font-size: 8.5px;
            text-align: left;
        }

        .aspect-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            font-size: 8.4px;
            vertical-align: top;
        }

        .page-break {
            page-break-before: always;
        }

        .narrative-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 22px;
        }

        .narrative-table td {
            border: 1px solid #cbd5e1;
            padding: 10px 12px;
            font-size: 8.8px;
            vertical-align: top;
        }

        .narrative-label {
            width: 28%;
            background-color: #f1f5f9;
            font-weight: bold;
            color: #0E345A;
        }

        .sign-table {
            width: 100%;
            margin-top: 24px;
            text-align: center;
            font-size: 9px;
        }

        .sign-space {
            height: 60px;
        }

        .text-center {
            text-align: center;
        }

        .fw-bold {
            font-weight: bold;
        }

        .footer-note {
            position: fixed;
            bottom: -18px;
            left: 0;
            right: 0;
            font-size: 7.5px;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>

<body>

    @php
        // Filter grades jika student_id dikirimkan agar 1 PDF hanya berisi 1 murid
        $targetStudentId = request('student_id');
        $studentGrades = collect($grades);
        if (!empty($targetStudentId)) {
            $studentGrades = $studentGrades
                ->filter(fn($g) => (string) ($g->student_id ?? '') === (string) $targetStudentId)
                ->values();
        }

        $firstRecord = $studentGrades->first();
        $pesertaNama = $firstRecord->student->name ?? 'Peserta';
        $pengajarNama = request('pengajar') ?: $firstRecord->teacher->name ?? '-';
        $cabang = request('cabang', '-');
        $tanggalLahir = request('tanggal_lahir', '-');
        $programBahasa = request('program_bahasa', 'Mandarin - Reguler');
        $buku = request('buku', '-');
        $level = request('level', '-');
        $periodeRekap = request('periode_rekap', now()->timezone('Asia/Jakarta')->format('M Y'));
        $tanggalTerbit = request('tanggal_terbit', now()->timezone('Asia/Jakarta')->format('d F Y'));
        $koordinator = request('koordinator', '[Nama Kepala Akademik / Koordinator]');

        $scored = $studentGrades->whereNotNull('score');
        $overallAvg = $scored->isNotEmpty() ? round($scored->avg('score'), 1) : null;

        $gradeLetter = function ($val) {
            if ($val === null) {
                return ['letter' => '-', 'desc' => '-'];
            }
            if ($val >= 90) {
                return ['letter' => 'A+', 'desc' => 'Istimewa'];
            }
            if ($val >= 80) {
                return ['letter' => 'A', 'desc' => 'Sangat Baik'];
            }
            if ($val >= 75) {
                return ['letter' => 'B', 'desc' => 'Baik'];
            }
            return ['letter' => 'C', 'desc' => 'Perlu Penguatan'];
        };

        $overallPredikat = $gradeLetter($overallAvg);

        // Skor per aspek bahasa (bisa diisi dari modal atau otomatis memakai rata-rata peserta)
        $defaultSkill = $overallAvg ?? 80;
        $sListening =
            request('score_listening') !== null && request('score_listening') !== ''
                ? (float) request('score_listening')
                : $defaultSkill;
        $sReading =
            request('score_reading') !== null && request('score_reading') !== ''
                ? (float) request('score_reading')
                : $defaultSkill;
        $sWriting =
            request('score_writing') !== null && request('score_writing') !== ''
                ? (float) request('score_writing')
                : $defaultSkill;
        $sSpeaking =
            request('score_speaking') !== null && request('score_speaking') !== ''
                ? (float) request('score_speaking')
                : $defaultSkill;

        $karakterText =
            request('karakter_belajar') ?:
            'Peserta menunjukkan antusiasme belajar yang baik, aktif merespons materi di kelas, serta berusaha berkomunikasi meskipun menghadapi keterbatasan kosakata.';
        $rekomendasiText =
            request('rekomendasi_pengajar') ?:
            "1. Melakukan pengulangan (self-review) kosakata dan pola tata bahasa secara mandiri di rumah.\n2. Memperbanyak latihan menyimak audio percakapan serta latihan membaca teks secara mandiri.";
    @endphp

    <div class="footer-note">
        Central Academic Administration - Kukche Languages | Dicetak melalui MyFlipbook LMS pada
        {{ $printedAt ?? now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
    </div>

    {{-- ==================== HALAMAN 1 ==================== --}}
    <table class="header-table">
        <tr>
            <td class="header-logo">

                <img src="{{ public_path('images/header-pdf-tanpatext.png') }}" alt="Kukche Languages">

            </td>

            <td class="header-content">

                <div class="brand-title">
                    Kukche Languages
                </div>

                <div class="doc-title">
                    LAPORAN REKAPITULASI NILAI &amp; EVALUASI PEMBELAJARAN
                </div>

                <div class="doc-subtitle">
                    Academic Progress &amp; Cumulative Grade Report
                </div>

            </td>
        </tr>
    </table>

    {{-- A. INFORMASI PESERTA & PROGRAM --}}
    <div class="section-bar">A. INFORMASI PESERTA &amp; PROGRAM</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Nama Peserta</td>
            <td class="info-val fw-bold">{{ $pesertaNama }}</td>
            <td class="info-label">Cabang</td>
            <td class="info-val">{{ $cabang }}</td>
        </tr>
        <tr>
            <td class="info-label">Tanggal Lahir</td>
            <td class="info-val">{{ $tanggalLahir }}</td>
            <td class="info-label">Buku</td>
            <td class="info-val">{{ $buku }}</td>
        </tr>
        <tr>
            <td class="info-label">Program Bahasa</td>
            <td class="info-val">{{ $programBahasa }}</td>
            <td class="info-label">Level</td>
            <td class="info-val">{{ $level }}</td>
        </tr>
        <tr>
            <td class="info-label">Periode Rekap</td>
            <td class="info-val">{{ $periodeRekap }}</td>
            <td class="info-label">Pengajar</td>
            <td class="info-val fw-bold">{{ $pengajarNama }}</td>
        </tr>
    </table>

    {{-- B. REKAPITULASI NILAI EVALUASI --}}
    <div class="section-bar">B. REKAPITULASI NILAI EVALUASI (UNIT TEST &amp; ASESMEN BERKALA)</div>
    <div class="section-sub">Skala Penilaian: 0-100 | Standar Kelulusan Minimum (KKM): 75</div>

    <table class="eval-table">
        <thead>
            <tr>
                <th style="width: 5%;">No.</th>
                <th style="width: 24%;">Jenis Evaluasi / Materi Tes</th>
                <th style="width: 11%;">Periode</th>
                <th style="width: 9%;">Menyimak<br>(Listening)</th>
                <th style="width: 9%;">Membaca<br>(Reading)</th>
                <th style="width: 9%;">Berbicara<br>(Speaking)</th>
                <th style="width: 9%;">Menulis<br>(Writing)</th>
                <th style="width: 9%;">Struktur &amp;<br>Kosakata</th>
                <th style="width: 7%;">Rata-rata</th>
                <th style="width: 8%;">Predikat</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($studentGrades as $idx => $g)
                @php
                    $val = $g->score !== null ? (float) $g->score : null;
                    $pred = $gradeLetter($val);
                    $tgl = $g->created_at ? $g->created_at->copy()->timezone('Asia/Jakarta')->format('d/m/Y') : '-';
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="fw-bold">{{ $g->title }}</td>
                    <td class="text-center">{{ $tgl }}</td>
                    <td class="text-center">{{ $val !== null ? number_format($val, 0) : '-' }}</td>
                    <td class="text-center">{{ $val !== null ? number_format($val, 0) : '-' }}</td>
                    <td class="text-center">{{ $val !== null ? number_format($val, 0) : '-' }}</td>
                    <td class="text-center">{{ $val !== null ? number_format($val, 0) : '-' }}</td>
                    <td class="text-center">{{ $val !== null ? number_format($val, 0) : '-' }}</td>
                    <td class="text-center fw-bold">{{ $val !== null ? number_format($val, 1) : '-' }}</td>
                    <td class="text-center">{{ $pred['desc'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center">Belum ada data evaluasi untuk peserta ini.</td>
                </tr>
            @endforelse

            <tr class="summary-row">
                <td colspan="3" class="text-center">Rata-rata Keseluruhan</td>
                <td class="text-center">{{ $overallAvg !== null ? number_format($overallAvg, 1) : '-' }}</td>
                <td class="text-center">{{ $overallAvg !== null ? number_format($overallAvg, 1) : '-' }}</td>
                <td class="text-center">{{ $overallAvg !== null ? number_format($overallAvg, 1) : '-' }}</td>
                <td class="text-center">{{ $overallAvg !== null ? number_format($overallAvg, 1) : '-' }}</td>
                <td class="text-center">{{ $overallAvg !== null ? number_format($overallAvg, 1) : '-' }}</td>
                <td class="text-center">{{ $overallAvg !== null ? number_format($overallAvg, 1) : '-' }}</td>
                <td class="text-center">{{ $overallPredikat['desc'] }} ({{ $overallPredikat['letter'] }})</td>
            </tr>
        </tbody>
    </table>

    <div class="legend-box">
        <strong>Keterangan Predikat:</strong> 90-100 (A+ / Istimewa) | 80-89 (A / Sangat Baik) | 75-79 (B / Baik) |
        &lt;75 (C / Perlu Penguatan)
    </div>

    {{-- C. EVALUASI KEMAMPUAN PER ASPEK BAHASA (KUMULATIF) --}}
    <div class="section-bar">C. EVALUASI KEMAMPUAN PER ASPEK BAHASA (KUMULATIF)</div>
    <table class="aspect-table">
        <thead>
            <tr>
                <th style="width: 24%;">Aspek Kemampuan</th>
                <th style="width: 12%; text-align: center;">Skor Akhir</th>
                <th style="width: 64%;">Capaian &amp; Catatan Evaluasi Pengajar</th>
            </tr>
        </thead>
        <tbody>
            @php
                $aspects = [
                    [
                        'title' => 'Listening (听力技能 / Tīnglì jìnéng)',
                        'score' => $sListening,
                        'note' =>
                            'Peserta mampu memahami instruksi dan percakapan bahasa target bersama pengajar dengan baik serta merespons pertanyaan secara tepat dan percaya diri.',
                    ],
                    [
                        'title' => 'Reading (阅读技能 / Yuèdú jìnéng)',
                        'score' => $sReading,
                        'note' =>
                            'Peserta mampu memahami isi bacaan dan kosakata utama pada modul pembelajaran dengan baik. Disarankan terus berlatih menarik kesimpulan bacaan secara mandiri.',
                    ],
                    [
                        'title' => 'Writing (写作技能 / Xiězuò jìnéng)',
                        'score' => $sWriting,
                        'note' =>
                            'Peserta mampu menyusun kalimat sederhana hingga paragraf deskriptif menggunakan pola tata bahasa dan kosakata yang telah dipelajari dengan struktur yang jelas.',
                    ],
                    [
                        'title' => 'Speaking (口语技能 / Kǒuyǔ jìnéng)',
                        'score' => $sSpeaking,
                        'note' =>
                            'Pelafalan membaca lantang dan kelancaran berdialog sudah baik. Peserta didorong untuk terus mempraktikkan percakapan sehari-hari secara aktif di kelas.',
                    ],
                ];
            @endphp

            @foreach ($aspects as $asp)
                @php $pAsp = $gradeLetter($asp['score']); @endphp
                <tr>
                    <td class="fw-bold">{{ $asp['title'] }}</td>
                    <td class="text-center fw-bold">
                        {{ number_format($asp['score'], 0) }}<br>
                        <span>({{ $pAsp['letter'] }})</span>
                    </td>
                    <td>
                        <strong>{{ $pAsp['desc'] }}.</strong> {{ $asp['note'] }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ==================== HALAMAN 2 ==================== --}}
    <div class="page-break"></div>

    <table class="header-table">
        <tr>
            <td class="header-logo">

                <img src="{{ public_path('images/header-pdf-tanpatext.png') }}" alt="Kukche Languages">

            </td>

            <td class="header-content">

                <div class="brand-title">
                    Kukche Languages
                </div>

                <div class="doc-title">
                    LAPORAN REKAPITULASI NILAI &amp; EVALUASI PEMBELAJARAN
                </div>

                <div class="doc-subtitle">
                    Academic Progress &amp; Cumulative Grade Report
                </div>

            </td>
        </tr>
    </table>

    <div class="section-bar">D. KARAKTER BELAJAR &amp; REKOMENDASI AKADEMIK</div>
    <table class="narrative-table">
        <tr>
            <td class="narrative-label">Karakter &amp; Partisipasi Kelas</td>
            <td>{!! nl2br(e($karakterText)) !!}</td>
        </tr>
        <tr>
            <td class="narrative-label">Pesan &amp; Rekomendasi Pengajar</td>
            <td>{!! nl2br(e($rekomendasiText)) !!}</td>
        </tr>
    </table>

    <table class="sign-table">
        <tr>
            <td style="width: 50%;">
                <div>&nbsp;</div>
                <div>Disusun oleh,</div>
                <div class="sign-space"></div>
                <div class="fw-bold" style="text-decoration: underline;">{{ $pengajarNama }}</div>
                <div>Pengajar {{ $programBahasa }}</div>
            </td>
            <td style="width: 50%;">
                <div>Bogor, {{ $tanggalTerbit }}</div>
                <div>Mengetahui,</div>
                <div class="sign-space"></div>
                <div class="fw-bold" style="text-decoration: underline;">{{ $koordinator }}</div>
                <div>Central Academic Administration - Kukche Languages</div>
            </td>
        </tr>
    </table>

</body>

</html>

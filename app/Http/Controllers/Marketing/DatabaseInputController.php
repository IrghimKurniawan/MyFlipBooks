<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\MarketingRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use ZipArchive;

class DatabaseInputController extends Controller
{
    private array $configs = [
        'leads' => [
            'record_type' => 'lead',
            'nav_label' => 'Leads Semua Platform',
            'page_title' => 'Leads Baru Semua Platform',
            'subtitle' => 'Kelola leads baru dari berbagai platform secara manual atau import file Excel/CSV.',
            'tab' => 'leads',
        ],
        'closing' => [
            'record_type' => 'closing',
            'nav_label' => 'Closing & Rate',
            'page_title' => 'Closing & Closing Rate',
            'subtitle' => 'Kelola data closing dan nilai transaksi secara manual atau import file Excel/CSV.',
            'tab' => 'closing',
        ],
        'after_sales' => [
            'record_type' => 'after_sales',
            'nav_label' => 'Survey After Sales',
            'page_title' => 'Survey After Sales',
            'subtitle' => 'Kelola data survey after sales dan rating secara manual atau import file Excel/CSV.',
            'tab' => 'after_sales',
        ],
        'visitors' => [
            'record_type' => 'visitor',
            'nav_label' => 'Database Pendatang',
            'page_title' => 'Database Pendatang',
            'subtitle' => 'Kelola data pendatang / tamu secara manual atau import file Excel/CSV.',
            'tab' => 'visitors',
        ],
        'corporate_trial' => [
            'record_type' => 'corporate_trial',
            'nav_label' => 'Corporate & Trial Class',
            'page_title' => 'Corporate & Trial Class',
            'subtitle' => 'Kelola data corporate dan trial class secara manual atau import file Excel/CSV.',
            'tab' => 'corporate_trial',
        ],
    ];

    private function authorizeWriter($user): void
    {
        $allowed = [
            'wrm',
            'aa',
            'manager_marketing',
            'marketing_so',
            'marketing_sc',
            'marketing_sosmed',
        ];
        abort_unless(in_array($user->role, $allowed, true), 403, 'Akses ditolak.');
    }

    private function clip(?string $value, int $max): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }
        return mb_substr($trimmed, 0, $max);
    }

    public function create(Request $request, string $category)
    {
        $user = $request->user();
        $this->authorizeWriter($user);
        $categoryAliases = ['survey' => 'after_sales', 'pendatang' => 'visitors'];
        $category = $categoryAliases[$category] ?? $category;
        abort_unless(array_key_exists($category, $this->configs), 404);

        $cfg = $this->configs[$category];
        $branches = [
            'Pajajaran',
            'Sholeh Iskandar',
            'Pondok Indah',
            'Fatmawati',
            'Taman Palem',
            'Kelapa Gading',
            'Riau',
            'Paskal',
        ];

                $monthLabels = [
            '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
            '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
            '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des',
        ];

        $monthCounts = MarketingRecord::query()
            ->where('record_type', $cfg['record_type'])
            ->whereNotNull('event_date')
            ->selectRaw("DATE_FORMAT(event_date, '%Y-%m') as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->orderByDesc('ym')
            ->pluck('total', 'ym');

        $selectedMonth = $request->query('bulan');
        if ($selectedMonth === null || $selectedMonth === '') {
            $selectedMonth = $monthCounts->keys()->first() ?? 'all';
        }

        $baseCatQuery = MarketingRecord::query()
            ->where('record_type', $cfg['record_type'])
            ->when($selectedMonth !== 'all', function ($q) use ($selectedMonth) {
                $q->whereRaw("DATE_FORMAT(event_date, '%Y-%m') = ?", [$selectedMonth]);
            })
            ->orderBy('event_date')
            ->orderBy('id');

        $totalCategoryCount = (clone $baseCatQuery)->count();

        if ($selectedMonth === 'all') {
            $perPage = (int) $request->query('per_page', 500);
            if (!in_array($perPage, [100, 250, 500, 1000, 2500], true)) {
                $perPage = 500;
            }
            $recordsList = $baseCatQuery->paginate($perPage)->withQueryString();
            $isAllMonthsPaginated = true;
        } else {
            $recordsList = $baseCatQuery->get();
            $perPage = $recordsList->count();
            $isAllMonthsPaginated = false;
        }

        return view('marketing.input-database', [
            'user' => $user,
            'category' => $category,
            'cfg' => $cfg,
            'branches' => $branches,
            'recordsList' => $recordsList,
            'totalCategoryCount' => $totalCategoryCount,
            'monthCounts' => $monthCounts,
            'monthLabels' => $monthLabels,
            'selectedMonth' => $selectedMonth,
            'perPage' => $perPage,
        ]);

    }

    public function store(Request $request, string $category)
    {
        $user = $request->user();
        $this->authorizeWriter($user);
        $categoryAliases = ['survey' => 'after_sales', 'pendatang' => 'visitors'];
        $category = $categoryAliases[$category] ?? $category;
        abort_unless(array_key_exists($category, $this->configs), 404);

        $cfg = $this->configs[$category];
        $recordType = $cfg['record_type'];

        $validated = $request->validate([
            'full_name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'branch' => 'nullable|string|max:100',
            'language_program' => 'nullable|string|max:120',
            'platform_source' => 'nullable|string|max:80',
            'organization_name' => 'nullable|string|max:150',
            'participant_count' => 'nullable|integer|min:1|max:10000',
            'event_date' => 'nullable|date',
            'closing_amount' => 'nullable|numeric|min:0',
            'survey_rating' => 'nullable|integer|min:1|max:5',
            'status' => 'nullable|string|max:60',
            'notes' => 'nullable|string|max:2000',
        ]);

        $this->createRecordFromRow($validated, $recordType, $user, $request->boolean('is_closing'));

        return redirect()
            ->route('marketing.database.index', $category)
            ->with('success', 'Data ' . $cfg['page_title'] . ' (' . $validated['full_name'] . ') berhasil disimpan.');
    }

    public function importExcel(Request $request, string $category)
    {
        @set_time_limit(300);
        ini_set('max_execution_time', '300');
        $user = $request->user();
        $this->authorizeWriter($user);
        $categoryAliases = ['survey' => 'after_sales', 'pendatang' => 'visitors'];
        $category = $categoryAliases[$category] ?? $category;
        abort_unless(array_key_exists($category, $this->configs), 404);

        $cfg = $this->configs[$category];
        $recordType = $cfg['record_type'];

        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
        ]);

        $file = $request->file('excel_file');
        if (!$file || !$file->isValid()) {

            return back()->withErrors(['excel_file' => 'File gagal diupload. Coba simpan ulang sebagai .xlsx atau .csv lalu upload kembali.']);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        if ($ext === 'xls') {
            return back()->withErrors(['excel_file' => 'Format .xls lama tidak didukung langsung. Silakan Save As menjadi .xlsx atau .csv lalu upload kembali.']);
        }

        $debugInfo = ['matrix_rows' => 0, 'detected_headers' => []];

        if ($ext === 'xlsx') {
            if (!class_exists(ZipArchive::class)) {
                return back()->withErrors(['excel_file' => 'Ekstensi PHP ZipArchive belum aktif di server. Aktifkan extension=zip di php.ini atau gunakan file .csv.']);
            }
            $rows = $this->parseXlsxRows($file->getRealPath(), $debugInfo);
        } else {
            $rows = $this->parseCsvRows($file->getRealPath(), $debugInfo);
        }

        if (empty($rows)) {
            $hdrText = !empty($debugInfo['detected_headers']) ? implode(', ', $debugInfo['detected_headers']) : '-';
            return back()->withErrors([
                'excel_file' => 'Tidak ada baris data terbaca (baris terdeteksi: ' . $debugInfo['matrix_rows'] . ', header terdeteksi: ' . $hdrText . ').',
            ]);
        }

        $importedCount = 0;
        $importedSheetRows = [];

        foreach ($rows as $row) {
            foreach ($row as $k => $v) {
                if (is_string($v)) {
                    $row[$k] = $this->sanitizeSheetValue($v);
                }
            }
            $name = $this->extractNameFromRow($row);
            if ($name === '') {
                continue;
            }

            $monthLabel = trim((string) ($row['_month_label'] ?? ''));
            $sectionCategory = trim((string) ($row['_section_category'] ?? ''));
            $rawDate = trim((string) ($this->pickValue($row, ['event_date', 'tanggal', 'tgl', 'date', 'created_at', 'waktu'])));
            $parsedDate = $this->parseFlexibleDate($rawDate, $monthLabel);

            $rawCategoryVal = trim((string) ($this->pickValue($row, ['kategori', 'category', 'jenis', 'tipe', 'type', 'divisi', 'program', 'language_program', 'bahasa', 'platform_source', 'platform', 'sumber'])));
            $finalCategory = $rawCategoryVal !== '' ? $rawCategoryVal : ($sectionCategory !== '' ? $sectionCategory : null);

            $explicitPlatform = trim((string) ($this->pickValue($row, ['platform_source', 'platform', 'sumber', 'source', 'channel', 'asal_leads', 'qontak_wa', 'info'])));
            $fallbackPlatform = ($sectionCategory !== '' && mb_strlen($sectionCategory) <= 45) ? $sectionCategory : null;

            $noteParts = [];
            if ($monthLabel !== '') {
                $noteParts[] = 'Bulan: ' . $this->clip($monthLabel, 80);
            }
            if ($sectionCategory !== '' && strcasecmp($sectionCategory, (string) $finalCategory) !== 0) {
                $noteParts[] = 'Bagian: ' . $this->clip($sectionCategory, 150);
            }
            $existingNotes = trim((string) ($this->pickValue($row, ['notes', 'catatan', 'keterangan', 'note', 'deskripsi', 'info'])));
            if ($existingNotes !== '') {
                $noteParts[] = $existingNotes;
            }
            $picCc = trim((string) ($this->pickValue($row, ['nama_cc', 'pic', 'nama_pic', 'sc'])));
            if ($picCc !== '' && $picCc !== '-') {
                $noteParts[] = 'PIC: ' . $this->clip($picCc, 60);
            }
            $tagVal = trim((string) ($this->pickValue($row, ['tag'])));
            if ($tagVal !== '' && $tagVal !== '-') {
                $noteParts[] = 'Tag: ' . $this->clip($tagVal, 60);
            }

            $payload = [
                'full_name' => $this->clip($name, 150) ?? '-',
                'phone' => $this->clip($this->normalizePhone((string) ($this->pickValue($row, ['phone', 'hp', 'no_hp', 'no_wa', 'wa', 'whatsapp', 'nomor_hp', 'nomor_wa', 'kontak', 'telepon', 'telp']))), 40),
                'email' => $this->clip((string) ($this->pickValue($row, ['email', 'e_mail', 'surel'])), 150),
                'branch' => $this->clip((string) ($this->pickValue($row, ['branch', 'cabang', 'registered_branch_1', 'cabang_tujuan', 'unit'])), 100),
                'language_program' => $this->clip($finalCategory, 120),
                'platform_source' => $this->clip($explicitPlatform !== '' ? $explicitPlatform : $fallbackPlatform, 60),
                'organization_name' => $this->clip((string) ($this->pickValue($row, ['organization_name', 'perusahaan', 'instansi', 'company', 'nama_perusahaan', 'sekolah', 'universitas'])), 150),
                'participant_count' => is_numeric($this->pickValue($row, ['participant_count', 'jumlah_peserta', 'peserta', 'jumlah', 'qty']))
                    ? (int) $this->pickValue($row, ['participant_count', 'jumlah_peserta', 'peserta', 'jumlah', 'qty'])
                    : null,
                'event_date' => $parsedDate,
                'closing_amount' => is_numeric(preg_replace('/[^0-9.]/', '', (string) $this->pickValue($row, ['closing_amount', 'nominal', 'amount', 'nilai', 'biaya', 'harga']))) && preg_replace('/[^0-9.]/', '', (string) $this->pickValue($row, ['closing_amount', 'nominal', 'amount', 'nilai', 'biaya', 'harga'])) !== ''
                    ? (float) preg_replace('/[^0-9.]/', '', (string) $this->pickValue($row, ['closing_amount', 'nominal', 'amount', 'nilai', 'biaya', 'harga']))
                    : null,
                'survey_rating' => is_numeric($this->pickValue($row, ['survey_rating', 'rating', 'nilai_survey', 'skor', 'score']))
                    ? max(1, min(5, (int) $this->pickValue($row, ['survey_rating', 'rating', 'nilai_survey', 'skor', 'score'])))
                    : null,
                'status' => $this->clip((string) ($this->pickValue($row, ['tag', 'status', 'progres', 'progress', 'tahap'])), 60),
                'notes' => $this->clip(!empty($noteParts) ? implode(' | ', $noteParts) : null, 1000),
            ];

            $this->createRecordFromRow($payload, $recordType, $user, $recordType === 'closing');
            $importedCount++;

            $cleanSheetRow = [];
            foreach ($row as $k => $v) {
                if (str_starts_with((string) $k, '_')) {
                    continue;
                }
                $cleanSheetRow[(string) $k] = (string) $v;
            }
            if ($monthLabel !== '') {
                $cleanSheetRow['bulan'] = $monthLabel;
            }
            if ($sectionCategory !== '') {
                $cleanSheetRow['bagian_kategori'] = $sectionCategory;
            }
            $importedSheetRows[] = $cleanSheetRow;
        }

        if ($importedCount === 0) {
            $hdrText = !empty($debugInfo['detected_headers']) ? implode(', ', $debugInfo['detected_headers']) : '-';
            return back()->withErrors([
                'excel_file' => 'Data terbaca, tetapi tidak ada baris dengan nama terisi. Header terdeteksi: ' . $hdrText . '.',
            ]);
        }

        return redirect()
            ->route('marketing.database.index', $category)
            ->with('success', $importedCount . ' baris data dari sheet (' . $file->getClientOriginalName() . ') berhasil diimport dan ditampilkan di bawah.')
            ->with('imported_sheet_rows', array_slice($importedSheetRows, 0, 100))
            ->with('imported_sheet_name', $file->getClientOriginalName());
    }

    private function pickValue(array $row, array $keys)
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $row) && trim((string) $row[$k]) !== '') {
                return $row[$k];
            }
        }
        return null;
    }

    private function extractNameFromRow(array $row): string
    {
        $direct = trim((string) ($this->pickValue($row, [
            'full_name', 'nama', 'nama_lengkap', 'nama_peserta', 'nama_leads',
            'nama_pic', 'pic', 'name', 'peserta', 'leads', 'client', 'klien',
            'judul', 'title', 'item', 'aktivitas',
        ])));
        if ($direct !== '') {
            return $direct;
        }

        $first = trim((string) ($this->pickValue($row, ['first_name', 'nama_depan'])));
        $last = trim((string) ($this->pickValue($row, ['last_name', 'nama_belakang'])));
        $full = trim($first . ' ' . $last);
        if ($full !== '') {
            return $full;
        }

        return '';
    }

    private function looksLikeMonthLabel(string $text): bool
    {
        $t = strtolower(trim($text));
        if ($t === '') {
            return false;
        }
        $months = [
            'januari', 'jan', 'februari', 'feb', 'maret', 'mar', 'april', 'apr',
            'mei', 'may', 'juni', 'jun', 'juli', 'jul', 'agustus', 'agu', 'ags', 'aug',
            'september', 'sep', 'sept', 'oktober', 'okt', 'oct', 'november', 'nov',
            'desember', 'des', 'dec', 'bulan', 'month',
        ];
        foreach ($months as $m) {
            if (preg_match('/\b' . preg_quote($m, '/') . '\b/i', $t)) {
                return true;
            }
        }
        return false;
    }

    private function isHeaderRow(array $cells): bool
    {
        $knownKeys = [
            'full_name', 'nama', 'nama_lengkap', 'nama_peserta', 'nama_leads', 'nama_pic', 'pic', 'name',
            'first_name', 'nama_depan', 'phone', 'hp', 'no_hp', 'no_wa', 'wa', 'whatsapp', 'kontak',
            'email', 'branch', 'cabang', 'language_program', 'program', 'bahasa', 'kategori', 'category',
            'jenis', 'tipe', 'platform_source', 'platform', 'sumber', 'organization_name', 'perusahaan',
            'instansi', 'participant_count', 'jumlah_peserta', 'event_date', 'tanggal', 'tgl', 'date',
            'closing_amount', 'nominal', 'survey_rating', 'rating', 'status', 'notes', 'catatan', 'keterangan',
            'judul', 'title',
        ];

        $matches = 0;
        $nonEmpty = 0;
        foreach ($cells as $cellText) {
            $t = trim((string) $cellText);
            if ($t === '') {
                continue;
            }
            $nonEmpty++;
            $norm = $this->normalizeHeader($t);
            if ($norm !== '' && in_array($norm, $knownKeys, true)) {
                $matches++;
            }
        }

        return $nonEmpty >= 2 && $matches >= 2;
    }

    private function parseFlexibleDate(string $rawDate, string $monthLabel = ''): string
    {
        if ($rawDate !== '') {
            try {
                if (is_numeric($rawDate)) {
                    $num = (float) $rawDate;
                    if ($num > 20000 && $num < 100000) {
                        $days = (int) floor($num);
                        return Carbon::create(1899, 12, 30)->addDays($days)->toDateString();
                    }
                }
                return Carbon::parse($rawDate)->toDateString();
            } catch (\Throwable $e) {
            }
        }

        if ($monthLabel !== '') {
            $map = [
                'januari' => 1, 'jan' => 1,
                'februari' => 2, 'feb' => 2,
                'maret' => 3, 'mar' => 3,
                'april' => 4, 'apr' => 4,
                'mei' => 5, 'may' => 5,
                'juni' => 6, 'jun' => 6,
                'juli' => 7, 'jul' => 7,
                'agustus' => 8, 'agu' => 8, 'ags' => 8, 'aug' => 8,
                'september' => 9, 'sep' => 9, 'sept' => 9,
                'oktober' => 10, 'okt' => 10, 'oct' => 10,
                'november' => 11, 'nov' => 11,
                'desember' => 12, 'des' => 12, 'dec' => 12,
            ];
            $lower = strtolower($monthLabel);
            foreach ($map as $key => $monthNum) {
                if (preg_match('/\b' . preg_quote($key, '/') . '\b/i', $lower)) {
                    $year = preg_match('/\b(20\d{2})\b/', $lower, $ym) ? (int) $ym[1] : (int) now()->format('Y');
                    return Carbon::create($year, $monthNum, 1)->toDateString();
                }
            }
        }

        return now()->toDateString();
    }

    private function createRecordFromRow(array $data, string $recordType, $user, bool $forceClosing = false): void
    {
        $isClosing = $recordType === 'closing' || $forceClosing;
        $defaultPlatform = $recordType === 'lead' ? 'Platform Marketing' : ucfirst(str_replace('_', ' ', $recordType));

        $__row = [
            'record_type' => $recordType,
            'marketing_role' => str_starts_with($user->role, 'marketing_') || $user->role === 'manager_marketing'
                ? $user->role
                : 'manager_marketing',
            'created_by' => $user->id,
            'full_name' => $this->clip($data['full_name'], 150) ?? '-',
            'phone' => $this->clip($data['phone'] ?? null, 40),
            'email' => $this->clip($data['email'] ?? null, 150),
            'branch' => $this->clip($this->normalizeBranchName($data['branch'] ?? null), 100),
            'registered_branch_1' => $this->clip($data['branch'] ?? null, 100),
            'language_program' => $this->clip($data['language_program'] ?? null, 120),
            'program_1' => $this->clip($data['language_program'] ?? null, 120),
            'platform_source' => $this->clip($data['platform_source'] ?? $defaultPlatform, 60),
            'organization_name' => $this->clip($data['organization_name'] ?? null, 150),
            'participant_count' => $data['participant_count'] ?? null,
            'event_date' => $data['event_date'] ?? now()->toDateString(),
            'status' => $this->clip($data['status'] ?? ($isClosing ? 'closing' : 'recorded'), 60),
            'is_closing' => $isClosing,
            'closing_amount' => $data['closing_amount'] ?? null,
            'survey_rating' => $data['survey_rating'] ?? null,
            'notes' => $this->clip($data['notes'] ?? null, 1000),
        ];
        MarketingRecord::create($__row);
    }

    private function normalizeHeader(string $header): string
    {
        $clean = strtolower(trim($header));
        $clean = preg_replace('/[^a-z0-9]+/', '_', $clean);
        return trim((string) $clean, '_');
    }

    private function parseCsvRows(string $path, array &$debugInfo = []): array
    {
        $handle = fopen($path, 'r');
        if (!$handle) {
            return [];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return [];
        }
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $rowsByNumber = [];
        $lineNum = 1;
        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            $cleaned = [];
            foreach ($cells as $idx => $cell) {
                $val = $idx === 0 ? preg_replace('/^\xEF\xBB\xBF/', '', (string) $cell) : (string) $cell;
                $cleaned[$idx] = trim($val);
            }
            if (!empty(array_filter($cleaned, fn ($v) => $v !== ''))) {
                $rowsByNumber[$lineNum] = $cleaned;
            }
            $lineNum++;
        }
        fclose($handle);

        return $this->matrixToRecords($rowsByNumber, $debugInfo);
    }

        private function parseXlsxRows(string $path, array &$debugInfo = []): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return [];
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = @simplexml_load_string($sharedXml);
            if ($sx) {
                foreach ($sx->si as $si) {
                    $parts = [];
                    if (isset($si->t)) {
                        $parts[] = (string) $si->t;
                    }
                    if (isset($si->r)) {
                        foreach ($si->r as $run) {
                            if (isset($run->t)) {
                                $parts[] = (string) $run->t;
                            }
                        }
                    }
                    $sharedStrings[] = implode('', $parts);
                }
            }
        }

        $candidateSheets = $this->resolveWorksheetPaths($zip);
        $allRecords = [];
        $totalMatrixRows = 0;
        $allHeaders = [];

        foreach ($candidateSheets as $sheetPath) {
            $sheetXml = $zip->getFromName($sheetPath);
            if ($sheetXml === false) {
                continue;
            }
            $matrix = $this->extractMatrixByRowNumber($sheetXml, $sharedStrings);
            $sheetDebug = ['matrix_rows' => count($matrix), 'detected_headers' => []];
            $records = $this->matrixToRecords($matrix, $sheetDebug);

            $totalMatrixRows += $sheetDebug['matrix_rows'];
            foreach ($sheetDebug['detected_headers'] as $h) {
                if (!in_array($h, $allHeaders, true)) {
                    $allHeaders[] = $h;
                }
            }
            if (!empty($records)) {
                $allRecords = array_merge($allRecords, $records);
            }
        }

        $zip->close();
        $debugInfo = [
            'matrix_rows' => $totalMatrixRows,
            'detected_headers' => $allHeaders,
        ];
        return $allRecords;
    }

    private function extractMatrixByRowNumber(string $sheetXml, array $sharedStrings): array
    {
        $ws = @simplexml_load_string($sheetXml);
        if (!$ws) {
            return [];
        }

        $rowNodes = $ws->sheetData->row ?? null;
        if (!$rowNodes) {
            $found = $ws->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]');
            $rowNodes = $found ?: [];
        }

        $rowsByNumber = [];
        $fallbackCounter = 1;

        foreach ($rowNodes as $rowNode) {
            $rowAttr = (int) ($rowNode['r'] ?? 0);
            $rowNum = $rowAttr > 0 ? $rowAttr : $fallbackCounter;
            $fallbackCounter = max($fallbackCounter + 1, $rowNum + 1);

            $rowCells = [];
            $cNodes = $rowNode->c ?? $rowNode->xpath('*[local-name()="c"]') ?? [];
            foreach ($cNodes as $cNode) {
                $ref = (string) ($cNode['r'] ?? '');
                preg_match('/^([A-Z]+)/', $ref, $m);
                $colIdx = isset($m[1]) ? $this->colLettersToIndex($m[1]) : count($rowCells);
                $type = (string) ($cNode['t'] ?? '');

                $val = '';
                if ($type === 's') {
                    $sIdx = (int) ($cNode->v ?? -1);
                    $val = $sharedStrings[$sIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $inlineTexts = $cNode->xpath('.//*[local-name()="t"]');
                    if ($inlineTexts) {
                        $val = implode('', array_map(fn ($t) => (string) $t, $inlineTexts));
                    }
                } elseif ($type === 'e') {
                    $val = '';
                } else {
                    $val = $this->sanitizeSheetValue((string) ($cNode->v ?? ''));
                }
                $rowCells[$colIdx] = trim($val);
            }

            if (!empty(array_filter($rowCells, fn ($v) => $v !== ''))) {
                ksort($rowCells);
                $rowsByNumber[$rowNum] = $rowCells;
            }
        }

        return $rowsByNumber;
    }

    private function matrixToRecords(array $rowsByNumber, array &$debugInfo = []): array
    {
        $debugInfo['matrix_rows'] = count($rowsByNumber);
        if (empty($rowsByNumber)) {
            return [];
        }

        ksort($rowsByNumber);

        $currentMonth = trim(implode(' ', array_filter($rowsByNumber[4] ?? [], fn ($v) => $v !== '')));
        $currentHeaders = [];
        $currentSectionCategory = '';
        $detectedHeaders = [];
        $result = [];

        foreach ($rowsByNumber as $rowNum => $rowCells) {
            $nonEmptyCells = array_values(array_filter($rowCells, fn ($v) => $v !== ''));
            if (empty($nonEmptyCells)) {
                continue;
            }

            $joinedText = implode(' ', $nonEmptyCells);

            if ($this->isHeaderRow($rowCells)) {
                $prevRow = $rowsByNumber[$rowNum - 1] ?? null;
                if (!empty($prevRow)) {
                    $prevText = trim(implode(' ', array_filter($prevRow, fn ($v) => $v !== '')));
                    if ($prevText !== '' && !$this->isHeaderRow($prevRow)) {
                        if ($this->looksLikeMonthLabel($prevText)) {
                            $currentMonth = $prevText;
                        } else {
                            $currentSectionCategory = $prevText;
                        }
                    }
                }

                $currentHeaders = [];
                foreach ($rowCells as $colIdx => $hText) {
                    $norm = $this->normalizeHeader((string) $hText);
                    if ($norm !== '') {
                        $currentHeaders[$colIdx] = $norm;
                        if (!in_array($norm, $detectedHeaders, true)) {
                            $detectedHeaders[] = $norm;
                        }
                    }
                }
                continue;
            }

            if (count($nonEmptyCells) === 1 && $this->looksLikeMonthLabel($nonEmptyCells[0])) {
                $currentMonth = $nonEmptyCells[0];
                continue;
            }

            if (empty($currentHeaders)) {
                if ($this->looksLikeMonthLabel($joinedText)) {
                    $currentMonth = $joinedText;
                } else {
                    $currentSectionCategory = $joinedText;
                }
                continue;
            }

            $assoc = [];
            foreach ($currentHeaders as $colIdx => $key) {
                $assoc[$key] = trim((string) ($rowCells[$colIdx] ?? ''));
            }
            $assoc['_month_label'] = $currentMonth;
            $assoc['_section_category'] = $currentSectionCategory;

            $hasAnyField = !empty(array_filter(
                $assoc,
                fn ($v, $k) => !str_starts_with((string) $k, '_') && $v !== '',
                ARRAY_FILTER_USE_BOTH
            ));
            if ($hasAnyField) {
                $result[] = $assoc;
            }
        }

        $debugInfo['detected_headers'] = $detectedHeaders;
        return $result;
    }

    private function resolveWorksheetPaths(ZipArchive $zip): array
    {
        $paths = [];
        $wbXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($wbXml !== false && $relsXml !== false) {
            $wb = @simplexml_load_string($wbXml);
            $rels = @simplexml_load_string($relsXml);
            if ($wb && $rels) {
                $relMap = [];
                foreach ($rels->Relationship as $rel) {
                    $rId = (string) ($rel['Id'] ?? '');
                    $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                    if ($target !== '' && !str_starts_with($target, 'xl/')) {
                        $target = 'xl/' . $target;
                    }
                    if ($rId !== '' && $target !== '') {
                        $relMap[$rId] = $target;
                    }
                }

                $sheets = $wb->xpath('//*[local-name()="sheets"]/*[local-name()="sheet"]') ?: [];
                foreach ($sheets as $sh) {
                    $rAttrs = $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rId = (string) ($rAttrs['id'] ?? '');
                    if ($rId !== '' && isset($relMap[$rId]) && $zip->locateName($relMap[$rId]) !== false) {
                        $paths[] = $relMap[$rId];
                    }
                }
            }
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name) && !in_array($name, $paths, true)) {
                $paths[] = $name;
            }
        }

        return $paths;
    }

    private function colLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $num = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $num = $num * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $num - 1);
    }
    public function deleteBatch(Request $request, string $category)
    {
        $user = $request->user();
        $this->authorizeWriter($user);
        $categoryAliases = ['survey' => 'after_sales', 'pendatang' => 'visitors'];
        $category = $categoryAliases[$category] ?? $category;
        abort_unless(array_key_exists($category, $this->configs), 404);

        $cfg = $this->configs[$category];
        $recordType = $cfg['record_type'];

        $validated = $request->validate([
            'mode' => 'required|in:month,id_range',
            'bulan' => 'nullable|regex:/^\d{4}-\d{2}$/',
            'min_id' => 'nullable|integer|min:1',
            'max_id' => 'nullable|integer|min:1',
            'confirm_text' => 'required|in:HAPUS',
        ]);

        $query = MarketingRecord::query()->where('record_type', $recordType);

        if ($validated['mode'] === 'month') {
            abort_if(empty($validated['bulan']), 422, 'Pilih bulan yang ingin dihapus.');
            $query->whereRaw("DATE_FORMAT(event_date, '%Y-%m') = ?", [$validated['bulan']]);
            $label = 'bulan ' . $validated['bulan'];
        } else {
            $minId = (int) ($validated['min_id'] ?? 0);
            $maxId = (int) ($validated['max_id'] ?? 0);
            abort_if($minId <= 0 || $maxId < $minId, 422, 'Rentang ID tidak valid.');
            $query->whereBetween('id', [$minId, $maxId]);
            $label = "ID {$minId}-{$maxId}";
        }

        $deletedCount = $query->delete();

        return redirect()
            ->route('marketing.database.index', ['category' => $category])
            ->with('success', "{$deletedCount} data {$cfg['page_title']} ({$label}) berhasil dihapus.");
    }


    public function sendRecord(Request $request, string $category, int $recordId)
    {
        $user = $request->user();
        $this->authorizeWriter($user);
        $categoryAliases = ['survey' => 'after_sales', 'pendatang' => 'visitors'];
        $category = $categoryAliases[$category] ?? $category;
        abort_unless(array_key_exists($category, $this->configs), 404);

        $validated = $request->validate([
            'target_role' => 'required|in:cpp,wrm,aa',
        ]);

        $record = MarketingRecord::query()
            ->where('record_type', $this->configs[$category]['record_type'])
            ->findOrFail($recordId);

        $target = $validated['target_role'];
        $roles = match ($target) {
            'cpp' => ['cpp', 'aa', 'wrm'],
            'aa' => ['aa', 'wrm', 'cpp'],
            default => ['wrm', 'aa'],
        };

        $record->update([
            'assigned_role' => $target,
            'assigned_roles' => implode(',', $roles),
            'sent_to_role' => $target,
            'sent_at' => now(),
            'assignment_note' => 'Profil peserta baru di-send ke ' . strtoupper($target) . ' oleh ' . ($user->name ?? $user->role),
        ]);

        return back()->with('success', 'Detail peserta (' . $record->full_name . ') berhasil di-send ke ' . strtoupper($target) . '.');
    }

    private function sanitizeSheetValue($value): string
    {
        $val = trim((string) $value);
        if ($val === '') {
            return '';
        }
        if (preg_match('/^#(DIV\/0!|VALUE!|REF!|N\/A|NAME\?|NUM!|NULL!)$/i', $val)) {
            return '';
        }
        return $val;
    }
    private function normalizePhone(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $val = trim($raw);
        if ($val === '' || $val === '-') {
            return null;
        }
        if (preg_match('/^\d+(\.\d+)?E[+-]?\d+$/i', $val)) {
            $val = number_format((float) $val, 0, '', '');
        }
        $digits = preg_replace('/[^0-9+]/', '', $val);
        return $digits !== '' ? $digits : null;
    }

    private function normalizeBranchName(?string $branch): ?string
    {
        $raw = strtoupper(preg_replace('/\s+/', ' ', trim((string) $branch)));
        if ($raw === '' || $raw === '-') {
            return null;
        }
        $map = [
            'PAJAJARAN' => 'Pajajaran',
            'BOGOR' => 'Pajajaran',
            'SHOLEH ISKANDAR' => 'Sholeh Iskandar',
            'SHOLIS' => 'Sholeh Iskandar',
            'PONDOK INDAH' => 'Pondok Indah',
            'PI' => 'Pondok Indah',
            'FATMAWATI' => 'Fatmawati',
            'FAT' => 'Fatmawati',
            'TAMAN PALEM' => 'Taman Palem',
            'PALEM' => 'Taman Palem',
            'JAKBAR' => 'Taman Palem',
            'KELAPA GADING' => 'Kelapa Gading',
            'JAKUT' => 'Kelapa Gading',
            'RIAU' => 'Riau',
            'JL. RIAU' => 'Riau',
            'BANDUNG' => 'Riau',
            'PASKAL' => 'Paskal',
            'TAMAN SOKA' => 'Taman Soka',
        ];
        return $map[$raw] ?? ucwords(strtolower($raw));
    }

    public function updateTag(\Illuminate\Http\Request $request, string $category, int $recordId)
    {
        if ($category !== 'leads') {
            abort(403, 'Tag hanya berlaku untuk kategori leads.');
        }

        $validated = $request->validate([
            'tag' => ['nullable', 'string', 'in:HOT,MINAT,CLOSING,ZONK'],
        ]);

        $record = \App\Models\MarketingRecord::where('record_type', 'lead')->findOrFail($recordId);
        $tag = $validated['tag'] ?? null;

        $record->status = $tag ?: 'recorded';
        $record->is_closing = ($tag === 'CLOSING');
        $record->save();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $record->id,
                'tag' => $tag,
                'status' => $record->status,
                'is_closing' => (bool) $record->is_closing,
            ]);
        }

        return back()->with('success', 'Tag leads berhasil diperbarui.');
    }
}

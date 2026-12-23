<?php

namespace App\Http\Controllers\Cpp;

use App\Http\Controllers\Controller;
use App\Models\CppBookIsbn;
use App\Models\CppBookStock;
use App\Services\CppActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CppBookStockController extends Controller
{
    // Header wajib. Kolom nomor urut, Minimum Stock, Stok Awal, serta hasil rumus diabaikan.
    private const HEADERS = [
        'NAMA BUKU' => 'book_name',
        'MASUK' => 'stock_in',
        'KELUAR' => 'stock_out',
        'HARGA JUAL' => 'selling_price',
    ];

    // Header opsional (tetap mendukung kolom JENIS & KODE dari template lama).
    private const OPTIONAL_HEADERS = [
        'ISBN' => 'isbn',
        'BAHASA' => 'type',
        'JENIS' => 'type',
        'VENDOR' => 'vendor',
        'KODE' => 'code',
    ];

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $type = trim((string) $request->input('type', ''));
        $query = CppBookStock::query();

        if ($search !== '') {
            $normalized = CppBookIsbn::normalize($search);
            $query->where(function ($q) use ($search, $normalized) {
                $q->where('book_name', 'like', '%'.$search.'%')
                    ->orWhere('isbn', 'like', '%'.($normalized ?? $search).'%')
                    ->orWhere('vendor', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%');
            });
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        $statsRow = (clone $query)
            ->selectRaw('COUNT(*) as total_titles')
            ->selectRaw('COALESCE(SUM(ending_stock), 0) as total_ending_stock')
            ->selectRaw('COALESCE(SUM(stock_in), 0) as total_in')
            ->selectRaw('COALESCE(SUM(stock_out), 0) as total_out')
            ->selectRaw('COALESCE(SUM(total_selling_price), 0) as total_value')
            ->first();

        $vendorCount = (clone $query)
            ->whereNotNull('vendor')
            ->where('vendor', '!=', '')
            ->distinct()
            ->count('vendor');

        $singleVendor = $vendorCount === 1
            ? (clone $query)
                ->whereNotNull('vendor')
                ->where('vendor', '!=', '')
                ->value('vendor')
            : null;

        $summary = [
            'total_titles' => (int) ($statsRow->total_titles ?? 0),
            'total_ending_stock' => (int) ($statsRow->total_ending_stock ?? 0),
            'total_in' => (int) ($statsRow->total_in ?? 0),
            'total_out' => (int) ($statsRow->total_out ?? 0),
            'total_value' => (float) ($statsRow->total_value ?? 0),
            'vendor_count' => (int) $vendorCount,
            'single_vendor' => $singleVendor ? (string) $singleVendor : null,
        ];

        $types = CppBookStock::query()
            ->whereNotNull('type')
            ->where('type', '!=', '')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        $stocks = $query
            ->orderBy('book_name')
            ->paginate(15)
            ->withQueryString();

        $linkedBookIds = $stocks->getCollection()
            ->pluck('book_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $linkedEbooks = ($linkedBookIds !== [] && Schema::hasTable('books'))
            ? DB::table('books')
                ->whereIn('id', $linkedBookIds)
                ->pluck('title', 'id')
            : collect();

        return view('princecpp.stocks.index', compact(
            'stocks',
            'search',
            'type',
            'types',
            'summary',
            'linkedEbooks'
        ));
    }

    public function create(Request $request)
    {
        $stock = new CppBookStock;
        $prefillIsbn = CppBookIsbn::normalize((string) $request->query('isbn', ''));
        $matchedMaster = null;

        if ($prefillIsbn !== null) {
            $stock->isbn = $prefillIsbn;
            $matchedMaster = CppBookIsbn::where('isbn', $prefillIsbn)->first();

            if ($matchedMaster) {
                $stock->cpp_book_isbn_id = $matchedMaster->id;
                $stock->book_name = $matchedMaster->book_name;
                $stock->type = $matchedMaster->type;
                $stock->selling_price = $matchedMaster->selling_price;
                $stock->vendor = $matchedMaster->vendor;
            }
        }

        $ebooks = $this->getEbookOptions();

        return view('princecpp.stocks.form', compact('stock', 'matchedMaster', 'ebooks'));
    }

    public function store(Request $request)
    {
        $data = $this->validateStock($request->all());
        $data['book_id'] = ! empty($data['book_id']) ? (int) $data['book_id'] : null;
        $data['code'] = null;
        $data['minimum_stock'] = 0;
        $data['opening_stock'] = 0;

        $saveToMaster = $request->boolean('save_to_master');
        $userId = $request->user()?->id;
        $savedMaster = false;

        DB::transaction(function () use ($data, $saveToMaster, $userId, &$savedMaster) {
            $data = $this->syncIsbnMaster($data, $saveToMaster, $userId, $savedMaster);
            CppActivityLogger::save(new CppBookStock, $data);
        });

        $message = 'Stok buku berhasil ditambahkan'
            .($savedMaster ? ' dan ISBN disimpan ke Master ISBN.' : '.');

        return redirect()->route('princecpp.stocks.index')
            ->with('success', $message);
    }

    public function edit(CppBookStock $stock)
    {
        $matchedMaster = $stock->isbnMaster
            ?? ($stock->isbn ? CppBookIsbn::where('isbn', $stock->isbn)->first() : null);

        $ebooks = $this->getEbookOptions();

        return view('princecpp.stocks.form', compact('stock', 'matchedMaster', 'ebooks'));
    }

    public function update(Request $request, CppBookStock $stock)
    {
        $data = $this->validateStock($request->all(), $stock);
        $data['book_id'] = $request->exists('book_id')
            ? (! empty($data['book_id']) ? (int) $data['book_id'] : null)
            : $stock->book_id;
        $data['code'] = $stock->code;
        $data['minimum_stock'] = (int) $stock->minimum_stock;
        $data['opening_stock'] = (int) $stock->opening_stock;

        $saveToMaster = $request->boolean('save_to_master');
        $userId = $request->user()?->id;
        $savedMaster = false;

        DB::transaction(function () use ($stock, $data, $saveToMaster, $userId, &$savedMaster) {
            $data = $this->syncIsbnMaster($data, $saveToMaster, $userId, $savedMaster);
            CppActivityLogger::save($stock, $data);
        });

        $message = 'Stok buku berhasil diperbarui'
            .($savedMaster ? ' dan ISBN disimpan ke Master ISBN.' : '.');

        return redirect()->route('princecpp.stocks.index')
            ->with('success', $message);
    }

    public function destroy(CppBookStock $stock)
    {
        CppActivityLogger::delete($stock);

        return redirect()->route('princecpp.stocks.index')
            ->with('success', 'Stok buku berhasil dihapus.');
    }

    public function quickScan(Request $request)
    {
        $validated = $request->validate([
            'isbn' => ['required', 'string', 'max:100'],
            'direction' => ['required', 'in:in,out'],
            'qty' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $isbn = CppBookIsbn::normalize($validated['isbn']);
        if ($isbn === null) {
            return response()->json([
                'ok' => false,
                'message' => 'ISBN / barcode tidak valid.',
            ], 422);
        }

        $direction = $validated['direction'];
        $qty = (int) $validated['qty'];

        return DB::transaction(function () use ($isbn, $direction, $qty) {
            $master = CppBookIsbn::where('isbn', $isbn)->first();

            $stock = CppBookStock::where('isbn', $isbn)->lockForUpdate()->first()
                ?? ($master ? CppBookStock::where('cpp_book_isbn_id', $master->id)->lockForUpdate()->first() : null)
                ?? CppBookStock::where('code', $isbn)->lockForUpdate()->first();

            if (! $stock) {
                return response()->json([
                    'ok' => false,
                    'reason' => $master ? 'not_in_stock' : 'not_found',
                    'isbn' => $isbn,
                    'message' => $master
                        ? "ISBN {$isbn} ({$master->book_name}) sudah ada di Master ISBN, tapi belum ada di Daftar Stok."
                        : "ISBN {$isbn} belum terdaftar di Master ISBN maupun Daftar Stok.",
                    'create_url' => route('princecpp.stocks.create', ['isbn' => $isbn], false),
                ], 404);
            }

            $newIn = (int) $stock->stock_in + ($direction === 'in' ? $qty : 0);
            $newOut = (int) $stock->stock_out + ($direction === 'out' ? $qty : 0);

            if ((int) $stock->opening_stock + $newIn < $newOut) {
                return response()->json([
                    'ok' => false,
                    'reason' => 'negative_stock',
                    'message' => "Stok akhir \"{$stock->book_name}\" tidak boleh negatif (sisa saat ini: {$stock->ending_stock}).",
                ], 422);
            }

            $payload = [
                'code' => $stock->code,
                'isbn' => $stock->isbn ?: $isbn,
                'cpp_book_isbn_id' => $stock->cpp_book_isbn_id ?: $master?->id,
                'book_id' => $stock->book_id,
                'book_name' => $stock->book_name,
                'minimum_stock' => (int) $stock->minimum_stock,
                'type' => $stock->type,
                'opening_stock' => (int) $stock->opening_stock,
                'stock_in' => $newIn,
                'stock_out' => $newOut,
                'selling_price' => (string) $stock->selling_price,
                'vendor' => $stock->vendor,
            ];

            CppActivityLogger::save($stock, $payload);
            $stock->refresh();

            $actionLabel = $direction === 'in' ? "+{$qty} Masuk" : "-{$qty} Keluar";

            return response()->json([
                'ok' => true,
                'message' => "{$stock->book_name} ({$actionLabel}) — Stok Akhir: {$stock->ending_stock}",
                'stock' => [
                    'id' => $stock->id,
                    'isbn' => $stock->isbn,
                    'book_name' => $stock->book_name,
                    'stock_in' => (int) $stock->stock_in,
                    'stock_out' => (int) $stock->stock_out,
                    'ending_stock' => (int) $stock->ending_stock,
                    'is_low' => (int) $stock->ending_stock <= 0,
                    'total_selling_price' => number_format((float) $stock->total_selling_price, 2, ',', '.'),
                    'edit_url' => route('princecpp.stocks.edit', $stock, false),
                ],
            ]);
        });
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ]);

        if (! class_exists(IOFactory::class)) {
            throw ValidationException::withMessages([
                'file' => 'Library PhpSpreadsheet belum tersedia di project.',
            ]);
        }

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'xls'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Gunakan file Excel .xlsx atau .xls.',
            ]);
        }

        try {
            $reader = IOFactory::createReader($extension === 'xlsx' ? 'Xlsx' : 'Xls');
            $reader->setReadDataOnly(false);
            $workbook = $reader->load($file->getRealPath());
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages([
                'file' => 'File Excel tidak dapat dibaca.',
            ]);
        }

        $rows = [];
        $seenKeys = [];
        $columns = [];
        $allowedHeaders = self::HEADERS + self::OPTIONAL_HEADERS;

        try {
            $sheet = $workbook->getSheet(0);
            $lastRow = $sheet->getHighestDataRow();
            $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

            if ($lastRow > 5001 || $lastColumn > 100) {
                throw ValidationException::withMessages([
                    'file' => 'Maksimal 5.000 baris data dan 100 kolom per file.',
                ]);
            }

            for ($column = 1; $column <= $lastColumn; $column++) {
                $address = Coordinate::stringFromColumnIndex($column).'1';
                $header = Str::upper(trim(preg_replace('/\s+/u', ' ', (string) $sheet->getCell($address)->getValue())));

                if (isset($allowedHeaders[$header])) {
                    $field = $allowedHeaders[$header];

                    if (isset($columns[$field])) {
                        throw ValidationException::withMessages([
                            'file' => 'Header ganda: '.$header,
                        ]);
                    }

                    $columns[$field] = $column;
                }
            }

            $missing = array_diff(array_values(self::HEADERS), array_keys($columns));

            if ($missing !== []) {
                $labels = array_flip(self::HEADERS);
                throw ValidationException::withMessages([
                    'file' => 'Header wajib belum ditemukan: '.
                        implode(', ', array_map(fn ($field) => $labels[$field], $missing)),
                ]);
            }

            for ($row = 2; $row <= $lastRow; $row++) {
                $nameAddress = Coordinate::stringFromColumnIndex($columns['book_name']).$row;
                $nameCell = $sheet->getCell($nameAddress);
                $nameValue = $nameCell->getDataType() === DataType::TYPE_FORMULA
                    ? $nameCell->getOldCalculatedValue()
                    : $nameCell->getValue();

                $isbnValue = null;
                if (isset($columns['isbn'])) {
                    $isbnAddress = Coordinate::stringFromColumnIndex($columns['isbn']).$row;
                    $isbnCell = $sheet->getCell($isbnAddress);
                    if ($isbnCell->getDataType() === DataType::TYPE_FORMULA) {
                        $rawIsbn = $isbnCell->getOldCalculatedValue();
                    } elseif ($isbnCell->getDataType() === DataType::TYPE_NUMERIC) {
                        $formatted = (string) $isbnCell->getFormattedValue();
                        $rawIsbn = stripos($formatted, 'E+') !== false
                            ? number_format((float) $isbnCell->getValue(), 0, '', '')
                            : $formatted;
                    } else {
                        $rawIsbn = $isbnCell->getValue();
                    }
                    $isbnValue = CppBookIsbn::normalize($rawIsbn !== null ? (string) $rawIsbn : null);
                }

                if (blank($nameValue) && blank($isbnValue)) {
                    continue;
                }

                $data = ['isbn' => $isbnValue];
                $legacyCode = null;

                foreach ($columns as $field => $column) {
                    if ($field === 'isbn') {
                        continue;
                    }

                    $address = Coordinate::stringFromColumnIndex($column).$row;
                    $cell = $sheet->getCell($address);

                    if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                        $numericFields = ['stock_in', 'stock_out', 'selling_price'];
                        $value = $cell->getOldCalculatedValue();

                        if (! in_array($field, $numericFields, true) || ! is_numeric($value)) {
                            throw ValidationException::withMessages([
                                'file' => "Baris {$row}, kolom {$field}: hasil formula tidak valid.",
                            ]);
                        }
                    } else {
                        $value = $field === 'code' && $cell->getDataType() === DataType::TYPE_NUMERIC
                            ? $cell->getFormattedValue()
                            : $cell->getValue();
                    }

                    $cleaned = is_string($value) ? trim($value) : $value;

                    if ($field === 'code') {
                        $legacyCode = blank($cleaned) ? null : (string) $cleaned;

                        continue;
                    }

                    $data[$field] = $cleaned;
                }

                foreach (['stock_in', 'stock_out', 'selling_price'] as $field) {
                    if (! isset($data[$field]) || $data[$field] === null || $data[$field] === '') {
                        $data[$field] = 0;
                    }
                }

                try {
                    $validated = $this->validateStock($data, null, true);
                } catch (ValidationException $e) {
                    $messages = array_merge(...array_values($e->errors()));
                    throw ValidationException::withMessages([
                        'file' => "Baris {$row}: ".implode(' ', $messages),
                    ]);
                }

                $dedupKey = ! empty($validated['isbn'])
                    ? 'isbn:'.Str::lower($validated['isbn'])
                    : ($legacyCode !== null
                        ? 'code:'.Str::lower($legacyCode)
                        : 'name:'.Str::lower($validated['book_name']).'|'.Str::lower((string) ($validated['type'] ?? '')));

                if (isset($seenKeys[$dedupKey])) {
                    throw ValidationException::withMessages([
                        'file' => "Baris {$row}: data buku \"{$validated['book_name']}\" muncul lebih dari sekali.",
                    ]);
                }

                $seenKeys[$dedupKey] = true;
                $rows[] = [
                    'row' => $row,
                    'data' => $validated,
                    'legacy_code' => $legacyCode,
                ];
            }
        } finally {
            $workbook->disconnectWorksheets();
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'Tidak ada data stok buku untuk diimpor.',
            ]);
        }

        $created = 0;
        $updated = 0;
        $unchanged = 0;
        $isbnsCreated = 0;
        $userId = $request->user()?->id;
        $hasTypeColumn = isset($columns['type']);
        $hasVendorColumn = isset($columns['vendor']);

        DB::transaction(function () use (
            $rows,
            $userId,
            $hasTypeColumn,
            $hasVendorColumn,
            &$created,
            &$updated,
            &$unchanged,
            &$isbnsCreated
        ) {
            foreach ($rows as $entry) {
                $rowNum = $entry['row'];
                $data = $entry['data'];
                $legacyCode = $entry['legacy_code'];
                $isbnValue = $data['isbn'] ?? null;

                $stock = null;
                if ($isbnValue !== null) {
                    $stock = CppBookStock::where('isbn', $isbnValue)->lockForUpdate()->first();
                }
                if (! $stock && $legacyCode !== null) {
                    $stock = CppBookStock::where('code', $legacyCode)->lockForUpdate()->first();
                }
                if (! $stock && $isbnValue === null && $legacyCode === null) {
                    $matchQuery = CppBookStock::where('book_name', $data['book_name'])
                        ->whereNull('isbn');

                    if ($hasTypeColumn) {
                        $typeVal = ! empty($data['type']) ? $data['type'] : null;
                        $typeVal === null
                            ? $matchQuery->whereNull('type')
                            : $matchQuery->where('type', $typeVal);
                    }

                    $stock = $matchQuery->lockForUpdate()->first();
                }

                $stock = $stock ?? new CppBookStock;
                $baseOpening = $stock->exists ? (int) $stock->opening_stock : 0;

                if ($baseOpening + (int) $data['stock_in'] < (int) $data['stock_out']) {
                    throw ValidationException::withMessages([
                        'file' => "Baris {$rowNum} (\"{$data['book_name']}\"): stok akhir tidak boleh negatif.",
                    ]);
                }

                if ($isbnValue !== null) {
                    $master = CppBookIsbn::firstOrCreate(
                        ['isbn' => $isbnValue],
                        [
                            'code' => null,
                            'book_name' => $data['book_name'],
                            'minimum_stock' => 0,
                            'type' => ! empty($data['type']) ? $data['type'] : null,
                            'selling_price' => $data['selling_price'],
                            'vendor' => ! empty($data['vendor']) ? $data['vendor'] : null,
                            'created_by' => $userId,
                        ]
                    );

                    if ($master->wasRecentlyCreated) {
                        $isbnsCreated++;
                    }

                    $data['cpp_book_isbn_id'] = $master->id;
                } else {
                    unset($data['isbn'], $data['cpp_book_isbn_id']);
                }

                if (! $hasTypeColumn) {
                    unset($data['type']);
                }
                if (! $hasVendorColumn) {
                    unset($data['vendor']);
                }

                $data['code'] = $stock->exists ? ($stock->code ?? $legacyCode) : $legacyCode;
                $data['minimum_stock'] = $stock->exists ? (int) $stock->minimum_stock : 0;
                $data['opening_stock'] = $baseOpening;

                $result = CppActivityLogger::save($stock, $data, 'excel');

                if ($result === 'created') {
                    $created++;
                } elseif ($result === 'updated') {
                    $updated++;
                } else {
                    $unchanged++;
                }
            }

            CppActivityLogger::recordImport($created, $updated, $unchanged);
        });

        $summary = "Import berhasil. {$created} buku baru, {$updated} diperbarui, {$unchanged} tidak berubah"
            .($isbnsCreated > 0 ? ", {$isbnsCreated} ISBN baru ditambahkan ke Master ISBN." : '.');

        return redirect()->route('princecpp.stocks.index')
            ->with('success', $summary);
    }

    private function getEbookOptions()
    {
        if (! Schema::hasTable('books')) {
            return collect();
        }

        $bookFolderColumn = Schema::hasColumn('books', 'folder_id')
            ? 'folder_id'
            : (Schema::hasColumn('books', 'book_folder_id') ? 'book_folder_id' : null);

        $folderMap = collect();
        if (Schema::hasTable('folders')) {
            $folderNameColumn = Schema::hasColumn('folders', 'name')
                ? 'name'
                : (Schema::hasColumn('folders', 'title') ? 'title' : null);

            if ($folderNameColumn) {
                $folderMap = DB::table('folders')
                    ->select('id', DB::raw("{$folderNameColumn} as name"))
                    ->orderBy('name')
                    ->get()
                    ->keyBy('id');
            }
        }

        $bookColumns = ['id', 'title'];
        if ($bookFolderColumn) {
            $bookColumns[] = DB::raw("{$bookFolderColumn} as folder_id");
        }

        $hasBookIsbn = Schema::hasColumn('books', 'isbn');
        if ($hasBookIsbn) {
            $bookColumns[] = 'isbn';
        }

        return DB::table('books')
            ->orderBy('title')
            ->get($bookColumns)
            ->map(function ($book) use ($folderMap, $hasBookIsbn) {
                $fId = isset($book->folder_id) && $book->folder_id !== null ? (int) $book->folder_id : null;
                $book->folder_name = ($fId && $folderMap->has($fId))
                    ? (string) $folderMap->get($fId)->name
                    : 'Tanpa Folder';

                if (! $hasBookIsbn) {
                    $book->isbn = null;
                }

                return $book;
            });
    }

    private function syncIsbnMaster(array $data, bool $saveToMaster, ?int $userId, bool &$savedMaster): array
    {
        $isbn = $data['isbn'] ?? null;
        $data['cpp_book_isbn_id'] = null;

        if ($isbn === null) {
            return $data;
        }

        $master = CppBookIsbn::where('isbn', $isbn)->lockForUpdate()->first();

        if (! $master && $saveToMaster) {
            $master = CppBookIsbn::create([
                'isbn' => $isbn,
                'code' => null,
                'book_name' => $data['book_name'],
                'minimum_stock' => 0,
                'type' => ! empty($data['type']) ? $data['type'] : null,
                'selling_price' => $data['selling_price'],
                'vendor' => ! empty($data['vendor']) ? $data['vendor'] : null,
                'created_by' => $userId,
            ]);
            $savedMaster = true;
        }

        $data['cpp_book_isbn_id'] = $master?->id;

        return $data;
    }

    private function validateStock(array $input, ?CppBookStock $stock = null, bool $import = false): array
    {
        $input['isbn'] = CppBookIsbn::normalize(isset($input['isbn']) ? (string) $input['isbn'] : null);

        if (array_key_exists('book_id', $input)) {
            $rawBookId = $input['book_id'];
            $input['book_id'] = ($rawBookId === '' || $rawBookId === null) ? null : $rawBookId;
        }

        $isbnRules = ['nullable', 'string', 'max:50'];
        if (! $import) {
            $unique = Rule::unique('cpp_book_stocks', 'isbn');
            $isbnRules[] = $stock ? $unique->ignore($stock->id) : $unique;
        }

        $quantity = ['required', 'integer', 'min:0', 'max:2147483647'];

        $rules = [
            'isbn' => $isbnRules,
            'book_name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'stock_in' => $quantity,
            'stock_out' => $quantity,
            'selling_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'vendor' => ['nullable', 'string', 'max:255'],
        ];

        if (! $import) {
            $rules['book_id'] = ['nullable', 'integer', 'exists:books,id'];
        }

        $validator = Validator::make($input, $rules, [
            'isbn.unique' => 'ISBN ini sudah ada di Daftar Stok.',
            'book_name.required' => 'Nama buku wajib diisi.',
            'book_id.integer' => 'Pasangan e-book tidak valid.',
            'book_id.exists' => 'E-book yang dipilih tidak ditemukan.',
        ]);

        if (! $import) {
            $validator->after(function ($validator) use ($input, $stock) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $baseOpening = $stock ? (int) $stock->opening_stock : 0;
                if ($baseOpening + (int) $input['stock_in'] < (int) $input['stock_out']) {
                    $validator->errors()->add('stock_out', 'Stok akhir tidak boleh negatif.');
                }
            });
        }

        return $validator->validate();
    }
}

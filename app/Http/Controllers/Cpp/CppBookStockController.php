<?php

namespace App\Http\Controllers\Cpp;

use App\Http\Controllers\Controller;
use App\Models\CppBookStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Services\CppActivityLogger;

class CppBookStockController extends Controller
{
    // Header yang dibaca. Kolom nomor urut serta hasil rumus Excel diabaikan.
    private const HEADERS = [
        'KODE' => 'code',
        'NAMA BUKU' => 'book_name',
        'MINIMUM STOCK' => 'minimum_stock',
        'JENIS' => 'type',
        'STOK AWAL' => 'opening_stock',
        'MASUK' => 'stock_in',
        'KELUAR' => 'stock_out',
        'HARGA JUAL' => 'selling_price',
        'VENDOR' => 'vendor',
    ];

    public function index(Request $request)
    {
        $search = $request->input('search', '');
        $type = $request->input('type', '');
        $query = CppBookStock::query();
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('book_name', 'like', '%' . $search . '%')
                    ->orWhere('code', 'like', '%' . $search . '%');
            });
        }

        if ($search !== '') {
            $query->where('type', $type);
        }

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
        return view('princecpp.stocks.index', compact(
            'stocks',
            'search',
            'type',
            'types'
        ));
    }

    public function create()
    {
        return view('princecpp.stocks.form', ['stock' => new CppBookStock()]);
    }

    public function store(Request $request)
    {
        CppActivityLogger::save(
            new CppBookStock(),
            $this->validateStock($request->all())
        );

        return redirect()->route('princecpp.stocks.index')
            ->with('success', 'Stok buku berhasil ditambahkan.');
    }

    public function edit(CppBookStock $stock)
    {
        return view('princecpp.stocks.form', compact('stock'));
    }

    public function update(Request $request, CppBookStock $stock)
    {
        CppActivityLogger::save(
            $stock,
            $this->validateStock($request->all(), $stock)
        );

        return redirect()->route('princecpp.stocks.index')
            ->with('success', 'Stok buku berhasil diperbarui.');
    }

    public function destroy(CppBookStock $stock)
    {
        CppActivityLogger::delete($stock);

        return redirect()->route('princecpp.stocks.index')
            ->with('success', 'Stok buku berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ]);

        if (!class_exists(IOFactory::class)) {
            throw ValidationException::withMessages([
                'file' => 'Library PhpSpreadsheet belum tersedia di project.',
            ]);
        }

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (!in_array($extension, ['xlsx', 'xls'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Gunakan file Excel .xlsx atau .xls.',
            ]);
        }

        // Baca format Excel asli agar kode numerik dengan nol di depan tidak hilang.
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
        $seenCodes = [];

        try {
            $sheet = $workbook->getSheet(0);
            $lastRow = $sheet->getHighestDataRow();
            $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

            if ($lastRow > 5001 || $lastColumn > 100) {
                throw ValidationException::withMessages([
                    'file' => 'Maksimal 5.000 baris data dan 100 kolom per file.',
                ]);
            }

            // Header berada di baris pertama, urutan kolom boleh berbeda.
            $columns = [];

            for ($column = 1; $column <= $lastColumn; $column++) {
                $address = Coordinate::stringFromColumnIndex($column) . '1';
                $header = Str::upper(trim(preg_replace('/\s+/u', ' ', (string) $sheet->getCell($address)->getValue())));

                if (isset(self::HEADERS[$header])) {
                    $field = self::HEADERS[$header];

                    if (isset($columns[$field])) {
                        throw ValidationException::withMessages([
                            'file' => 'Header ganda: ' . $header,
                        ]);
                    }

                    $columns[$field] = $column;
                }
            }

            $missing = array_diff(array_values(self::HEADERS), array_keys($columns));

            if ($missing !== []) {
                $labels = array_flip(self::HEADERS);
                throw ValidationException::withMessages([
                    'file' => 'Header wajib belum ditemukan: ' .
                        implode(', ', array_map(fn($field) => $labels[$field], $missing)),
                ]);
            }

            for ($row = 2; $row <= $lastRow; $row++) {

                // Lewati baris apabila KODE buku kosong
                $codeAddress = Coordinate::stringFromColumnIndex(
                    $columns['code']
                ) . $row;

                $codeCell = $sheet->getCell($codeAddress);

                $codeValue = $codeCell->getDataType() === DataType::TYPE_FORMULA
                    ? $codeCell->getOldCalculatedValue()
                    : $codeCell->getFormattedValue();

                if (blank($codeValue)) {
                    continue;
                }

                $data = [];

                foreach ($columns as $field => $column) {
                    $address = Coordinate::stringFromColumnIndex($column) . $row;
                    $cell = $sheet->getCell($address);

                    // Hasil rumus stok akhir dan total harga tidak dibaca.
                    // Kolom data sumber harus berupa nilai, bukan formula.
                    if ($cell->getDataType() === DataType::TYPE_FORMULA) {

                        $numericFields = [
                            'minimum_stock',
                            'opening_stock',
                            'stock_in',
                            'stock_out',
                            'selling_price',
                        ];

                        $value = $cell->getOldCalculatedValue();

                        if (
                            !in_array($field, $numericFields, true)
                            || !is_numeric($value)
                        ) {

                            throw ValidationException::withMessages([
                                'file' => "Baris {$row}, kolom {$field}: hasil formula tidak valid.",
                            ]);
                        }

                    } else {

                        $value = $field === 'code'
                            && $cell->getDataType() === DataType::TYPE_NUMERIC
                            ? $cell->getFormattedValue()
                            : $cell->getValue();

                    }

                    $data[$field] = is_string($value) ? trim($value) : $value;
                }

                // Lewati baris yang benar-benar kosong.
                // Lewati baris template kosong meskipun formula stok menghasilkan 0

                $emptyIdentity = blank($data['code'])
                    && blank($data['book_name'])
                    && blank($data['type'])
                    && blank($data['vendor']);

                $emptyStock = true;

                foreach ([
                    'minimum_stock',
                    'opening_stock',
                    'stock_in',
                    'stock_out',
                    'selling_price'
                ] as $field) {

                    $value = $data[$field] ?? null;

                    if (
                        !blank($value) &&
                        !(is_numeric($value) && (float) $value === 0.0)
                    ) {

                        $emptyStock = false;

                        break;
                    }
                }

                if ($emptyIdentity && $emptyStock) {
                    continue;
                }

                foreach (['minimum_stock', 'opening_stock', 'stock_in', 'stock_out', 'selling_price'] as $field) {
                    if ($data[$field] === null || $data[$field] === '') {
                        $data[$field] = 0;
                    }
                }

                try {
                    // Import boleh memperbarui kode yang sudah tersedia di database.
                    $validated = $this->validateStock($data, null, true);
                } catch (ValidationException $e) {
                    $messages = array_merge(...array_values($e->errors()));
                    throw ValidationException::withMessages([
                        'file' => "Baris {$row}: " . implode(' ', $messages),
                    ]);
                }

                $key = Str::lower($validated['code']);

                if (isset($seenCodes[$key])) {
                    throw ValidationException::withMessages([
                        'file' => "Baris {$row}: kode buku {$validated['code']} muncul lebih dari sekali.",
                    ]);
                }

                $seenCodes[$key] = true;
                $rows[] = $validated;
            }
        } finally {
            $workbook->disconnectWorksheets();
        }

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'Tidak ada data stok buku untuk diimpor.',
            ]);
        }

        // Semua baris divalidasi sebelum ada perubahan database.
        $created = 0;
        $updated = 0;
        $unchanged = 0;

        DB::transaction(function () use ($rows, &$created, &$updated, &$unchanged) {
            foreach ($rows as $data) {

                $stock = CppBookStock::where('code', $data['code'])
                    ->lockForUpdate()
                    ->first() ?? new CppBookStock();

                $result = CppActivityLogger::save(
                    $stock,
                    $data,
                    'excel'
                );

                if ($result === 'created') {
                    $created++;
                } elseif ($result === 'updated') {
                    $updated++;
                } else {
                    $unchanged++;
                }
            }

            CppActivityLogger::recordImport(
                $created,
                $updated,
                $unchanged
            );
        });

        return redirect()->route('princecpp.stocks.index')
            ->with(
                'success',
                "Import berhasil. {$created} buku baru, {$updated} diperbarui, {$unchanged} tidak berubah."
            );
    }

    private function validateStock(array $input, ?CppBookStock $stock = null, bool $import = false): array
    {
        $codeRules = ['required', 'string', 'max:100'];

        if (!$import) {
            $unique = Rule::unique('cpp_book_stocks', 'code');
            $codeRules[] = $stock ? $unique->ignore($stock->id) : $unique;
        }

        $quantity = ['required', 'integer', 'min:0', 'max:2147483647'];

        $validator = Validator::make($input, [
            'code' => $codeRules,
            'book_name' => ['required', 'string', 'max:255'],
            'minimum_stock' => $quantity,
            'type' => ['nullable', 'string', 'max:255'],
            'opening_stock' => $quantity,
            'stock_in' => $quantity,
            'stock_out' => $quantity,
            'selling_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'vendor' => ['nullable', 'string', 'max:255'],
        ]);

        $validator->after(function ($validator) use ($input) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ((int) $input['opening_stock'] + (int) $input['stock_in'] < (int) $input['stock_out']) {
                $validator->errors()->add('stock_out', 'Stok akhir tidak boleh negatif.');
            }
        });

        return $validator->validate();
    }
}

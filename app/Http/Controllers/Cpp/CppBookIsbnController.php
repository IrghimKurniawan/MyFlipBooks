<?php

namespace App\Http\Controllers\Cpp;

use App\Http\Controllers\Controller;
use App\Models\CppBookIsbn;
use App\Models\CppBookStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CppBookIsbnController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $type = trim((string) $request->input('type', ''));
        $languages = config('folder.languages', []);

        $allowedSorts = ['isbn', 'book_name', 'type', 'selling_price', 'vendor', 'stocks_count'];
        $sort = (string) $request->input('sort', 'book_name');
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'book_name';
        }
        $dir = strtolower((string) $request->input('dir', 'asc')) === 'desc' ? 'desc' : 'asc';

        // Daftar nilai bahasa yang ada di database (untuk ringkasan KPI)
        $types = CppBookIsbn::query()
            ->whereNotNull('type')
            ->where('type', '!=', '')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        // Opsi filter murni dari config/folder.php
        $filterOptions = [];
        foreach ($languages as $code => $label) {
            $filterOptions[$code] = $label.' ('.strtoupper($code).')';
        }

        // Ringkasan 4 kartu KPI dari seluruh data Master ISBN
        $totalAll = CppBookIsbn::count();
        $highestBook = CppBookIsbn::query()
            ->orderByDesc('selling_price')
            ->orderBy('book_name')
            ->first(['book_name', 'selling_price']);
        $linkedItems = CppBookIsbn::has('stocks')->count();
        $linkedUnits = (int) CppBookStock::whereNotNull('cpp_book_isbn_id')->sum('ending_stock');

        $typeCount = $types->count();
        $typePreview = $typeCount > 0
            ? $types->take(2)->map(function ($t) use ($languages) {
                if (! isset($languages[$t])) {
                    return $t;
                }
                $shortLabel = str_replace('Bahasa ', '', $languages[$t]);

                return strcasecmp($shortLabel, $t) === 0
                    ? $languages[$t]
                    : strtoupper($t).' ('.$shortLabel.')';
            })->implode(', ').($typeCount > 2 ? ' +'.($typeCount - 2).' lainnya' : '')
            : 'Belum ada bahasa';

        $summary = [
            'total_all' => $totalAll,
            'type_count' => $typeCount,
            'type_preview' => $typePreview,
            'highest_price' => (float) ($highestBook?->selling_price ?? 0),
            'highest_book_name' => (string) ($highestBook?->book_name ?? '-'),
            'linked_items' => $linkedItems,
            'linked_units' => $linkedUnits,
        ];

        $query = CppBookIsbn::query()
            ->withCount('stocks')
            ->withSum('stocks', 'ending_stock')
            ->with([
                'stocks' => fn ($q) => $q
                    ->select(['id', 'cpp_book_isbn_id', 'isbn', 'code', 'book_name', 'type', 'ending_stock', 'minimum_stock'])
                    ->orderBy('book_name'),
            ]);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $matchedLangCodes = [];
            foreach ($languages as $code => $label) {
                if (str_contains(mb_strtolower($code), $needle) || str_contains(mb_strtolower($label), $needle)) {
                    $matchedLangCodes[] = $code;
                }
            }

            $query->where(function ($q) use ($search, $matchedLangCodes) {
                $like = '%'.$search.'%';
                $normalized = CppBookIsbn::normalize($search);

                $q->where('isbn', 'like', '%'.($normalized ?? $search).'%')
                    ->orWhere('book_name', 'like', $like)
                    ->orWhere('vendor', 'like', $like)
                    ->orWhere('type', 'like', $like);

                if (! empty($matchedLangCodes)) {
                    $q->orWhereIn('type', $matchedLangCodes);
                }
            });
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        $isbns = $query
            ->orderBy($sort, $dir)
            ->orderBy('id', 'asc')
            ->paginate(15)
            ->withQueryString();

        return view('princecpp.isbns.index', compact(
            'isbns',
            'search',
            'type',
            'types',
            'languages',
            'filterOptions',
            'sort',
            'dir',
            'summary'
        ));
    }

    public function create()
    {
        return view('princecpp.isbns.form', [
            'isbnItem' => new CppBookIsbn,
            'languages' => config('folder.languages', []),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateIsbn($request->all());
        $data['code'] = null;
        $data['minimum_stock'] = 0;
        $data['created_by'] = $request->user()?->id;

        CppBookIsbn::create($data);

        return redirect()->route('princecpp.isbns.index')
            ->with('success', 'Master ISBN buku berhasil ditambahkan.');
    }

    public function edit(CppBookIsbn $isbn)
    {
        return view('princecpp.isbns.form', [
            'isbnItem' => $isbn,
            'languages' => config('folder.languages', []),
        ]);
    }

    public function update(Request $request, CppBookIsbn $isbn)
    {
        $data = $this->validateIsbn($request->all(), $isbn);
        $oldIsbn = $isbn->isbn;

        DB::transaction(function () use ($isbn, $data, $oldIsbn) {
            $isbn->update($data);

            if ($oldIsbn !== $data['isbn']) {
                CppBookStock::where('cpp_book_isbn_id', $isbn->id)
                    ->update(['isbn' => $data['isbn']]);
            }
        });

        return redirect()->route('princecpp.isbns.index')
            ->with('success', 'Master ISBN buku berhasil diperbarui.');
    }

    public function destroy(CppBookIsbn $isbn)
    {
        $isbn->delete();

        return redirect()->route('princecpp.isbns.index')
            ->with('success', 'Master ISBN berhasil dihapus. Data stok buku yang sudah ada tetap aman.');
    }

    public function lookup(Request $request)
    {
        $isbn = CppBookIsbn::normalize((string) $request->query('isbn', ''));

        if ($isbn === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Masukkan atau scan ISBN terlebih dahulu.',
            ], 422);
        }

        $master = CppBookIsbn::where('isbn', $isbn)->first();
        $languages = config('folder.languages', []);

        $stock = CppBookStock::where('isbn', $isbn)->first()
            ?? ($master ? CppBookStock::where('cpp_book_isbn_id', $master->id)->first() : null)
            ?? CppBookStock::where('code', $isbn)->first();

        $masterType = (string) ($master->type ?? '');

        return response()->json([
            'ok' => true,
            'isbn' => $isbn,
            'found_master' => (bool) $master,
            'master' => $master ? [
                'id' => $master->id,
                'isbn' => $master->isbn,
                'book_name' => $master->book_name,
                'type' => $masterType,
                'type_label' => $languages[$masterType] ?? $masterType,
                'selling_price' => (string) $master->selling_price,
                'vendor' => $master->vendor ?? '',
            ] : null,
            'found_stock' => (bool) $stock,
            'stock' => $stock ? [
                'id' => $stock->id,
                'isbn' => $stock->isbn ?? '',
                'book_name' => $stock->book_name,
                'ending_stock' => (int) $stock->ending_stock,
                'edit_url' => route('princecpp.stocks.edit', $stock, false),
            ] : null,
            'create_url' => route('princecpp.stocks.create', ['isbn' => $isbn], false),
        ]);
    }

    private function validateIsbn(array $input, ?CppBookIsbn $isbnItem = null): array
    {
        $input['isbn'] = CppBookIsbn::normalize(isset($input['isbn']) ? (string) $input['isbn'] : null);
        $rawType = isset($input['type']) ? trim((string) $input['type']) : '';
        $input['type'] = $rawType === '' ? null : $rawType;

        $unique = Rule::unique('cpp_book_isbns', 'isbn');
        if ($isbnItem) {
            $unique->ignore($isbnItem->id);
        }

        $allowedTypes = array_keys(config('folder.languages', []));

        return Validator::make($input, [
            'isbn' => ['required', 'string', 'max:50', $unique],
            'book_name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255', Rule::in($allowedTypes)],
            'selling_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'vendor' => ['nullable', 'string', 'max:255'],
        ], [
            'isbn.required' => 'ISBN / Barcode wajib diisi.',
            'isbn.unique' => 'ISBN ini sudah terdaftar di Master ISBN.',
            'book_name.required' => 'Nama buku wajib diisi.',
            'type.in' => 'Pilihan bahasa tidak valid.',
        ])->validate();
    }
}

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

        $query = CppBookIsbn::query()->withCount('stocks');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.$search.'%';
                $normalized = CppBookIsbn::normalize($search);

                $q->where('isbn', 'like', '%'.($normalized ?? $search).'%')
                    ->orWhere('book_name', 'like', $like)
                    ->orWhere('vendor', 'like', $like)
                    ->orWhere('type', 'like', $like);
            });
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        $types = CppBookIsbn::query()
            ->whereNotNull('type')
            ->where('type', '!=', '')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        $isbns = $query
            ->orderBy('book_name')
            ->paginate(15)
            ->withQueryString();

        return view('princecpp.isbns.index', compact('isbns', 'search', 'type', 'types'));
    }

    public function create()
    {
        return view('princecpp.isbns.form', ['isbnItem' => new CppBookIsbn]);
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
        return view('princecpp.isbns.form', ['isbnItem' => $isbn]);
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

        $stock = CppBookStock::where('isbn', $isbn)->first()
            ?? ($master ? CppBookStock::where('cpp_book_isbn_id', $master->id)->first() : null)
            ?? CppBookStock::where('code', $isbn)->first();

        return response()->json([
            'ok' => true,
            'isbn' => $isbn,
            'found_master' => (bool) $master,
            'master' => $master ? [
                'id' => $master->id,
                'isbn' => $master->isbn,
                'book_name' => $master->book_name,
                'type' => $master->type ?? '',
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

        $unique = Rule::unique('cpp_book_isbns', 'isbn');
        if ($isbnItem) {
            $unique->ignore($isbnItem->id);
        }

        return Validator::make($input, [
            'isbn' => ['required', 'string', 'max:50', $unique],
            'book_name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'selling_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'vendor' => ['nullable', 'string', 'max:255'],
        ], [
            'isbn.required' => 'ISBN / Barcode wajib diisi.',
            'isbn.unique' => 'ISBN ini sudah terdaftar di Master ISBN.',
            'book_name.required' => 'Nama buku wajib diisi.',
        ])->validate();
    }
}

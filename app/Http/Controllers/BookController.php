<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Folder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BookController extends Controller
{
    // Daftar buku
    public function index(Request $request)
    {
        $books = Book::where('user_id', auth()->id())
            ->with('folder')
            ->when($request->search, function ($query, $search) {
                $query->where('title', 'like', "%{$search}%");
            })
            ->when($request->folder, function ($query, $folder) {
                $query->where('folder_id', $folder);
            })
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $folders = Folder::where('user_id', auth()->id())
            ->orderBy('name')
            ->get();

        return view('books.index', compact('books', 'folders'));
    }

    // Form tambah buku
    public function create()
    {
        $folders = Folder::where('user_id', auth()->id())
            ->orderBy('name')
            ->get();

        return view('books.create', compact('folders'));
    }

    // Simpan buku
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'folder_id' => 'nullable|exists:folders,id',
            'description' => 'nullable|string|max:1000',
            'pdf' => 'required|file|mimes:pdf|max:1048576',
        ], [
            'pdf.required' => 'Silakan pilih file PDF.',
            'pdf.mimes' => 'File harus berformat PDF.',
            'pdf.max' => 'Ukuran PDF maksimal 1 GB.',
        ]);

        // Pastikan folder milik user yang login
        if (! empty($validated['folder_id'])) {
            Folder::where('user_id', auth()->id())
                ->findOrFail($validated['folder_id']);
        }

        $file = $request->file('pdf');

        $filename = Str::uuid().'.pdf';

        // Simpan PDF secara privat
        $path = $file->storeAs(
            'private/books/'.auth()->id(),
            $filename,
            'local'
        );

        Book::create([
            'user_id' => auth()->id(),
            'folder_id' => $validated['folder_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'original_file_path' => $path,
            'file_size' => $file->getSize(),
            'processing_status' => 'uploaded',
            'visibility' => 'private',
            'allow_download' => false,
        ]);

        return redirect()->route('books.index')
            ->with('success', 'Buku berhasil di-upload!');
    }

    // Form edit buku
    public function edit(Book $book)
    {
        $this->authorizeBook($book);

        $folders = Folder::where('user_id', auth()->id())
            ->orderBy('name')
            ->get();

        return view('books.edit', compact('book', 'folders'));
    }

    // Update buku
    public function update(Request $request, Book $book)
    {
        $this->authorizeBook($book);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'folder_id' => 'nullable|exists:folders,id',
            'description' => 'nullable|string|max:1000',
        ]);

        // Pastikan folder tujuan milik user yang login
        if (! empty($validated['folder_id'])) {
            Folder::where('user_id', auth()->id())
                ->findOrFail($validated['folder_id']);
        }

        $book->update($validated);

        return redirect()->route('books.index')
            ->with('success', 'Buku berhasil diperbarui!');
    }

    // Hapus buku
    public function destroy(Book $book)
    {
        $this->authorizeBook($book);

        // Hapus file PDF dari storage
        if ($book->original_file_path) {
            Storage::disk('local')->delete($book->original_file_path);
        }

        $book->delete();

        return redirect()->route('books.index')
            ->with('success', 'Buku berhasil dihapus!');
    }

    // Cek kepemilikan buku
    private function authorizeBook(Book $book)
    {
        abort_unless(
            $book->user_id === auth()->id(),
            403,
            'Kamu tidak memiliki akses ke buku ini.'
        );
    }

    public function show(Book $book)
    {
        $this->authorizeBook($book);

        return view('books.show', compact('book'));
    }

    public function reader(Book $book)
    {
        $this->authorizeBook($book);

        return view('books.reader', compact('book'));
    }

    public function file(Book $book)
    {
        $this->authorizeBook($book);
        $path = $book->original_file_path;
        abort_unless(
            $path && Storage::disk('local')->exists($path),
            404,
            'File PDF Tidak Ditemukan.'
        );

        return response()->file(
            Storage::disk('local')->path($path),
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.
                    basename($book->title).'.pdf"',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Folder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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

    public function reader(Request $request, Book $book)
    {
        $this->authorizeBook($book);

        // Cek apakah buku terkunci
        if (! $this->isBookUnlocked($request, $book)) {
            return redirect()->route(
                'books.unlock',
                $book
            );
        }

        return response()
            ->view('books.reader', compact('book'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function file(Request $request, Book $book)
    {
        $this->authorizeBook($book);

        // Cegah akses langsung ke PDF
        abort_unless(
            $this->isBookUnlocked($request, $book),
            403,
            'Buku masih terkunci.'
        );

        $path = $book->original_file_path;

        abort_unless(
            $path && Storage::disk('local')->exists($path),
            404,
            'File PDF tidak ditemukan.'
        );

        $response = response()->file(
            Storage::disk('local')->path($path),
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );

        $response->headers->set(
            'Cache-Control',
            'private, no-store, max-age=0'
        );

        return $response;
    }

    public function updatePassword(Request $request, Book $book)
    {
        $this->authorizeBook($book);
        $validate = $request->validate([
            'password' => [
                'required',
                'string',
                'min:6',
                'max:64',
                'confirmed',
                function ($attribute, $value, $fail) {
                    if (strlen($value) > 72) {
                        $fail('Password terlalu Panjang.');
                    }
                },
            ],
        ],
            [
                'password.required' => 'password wajib diisi.',
                'password.min' => 'Password minimal 6 Karakter.',
                'password.confirmed' => 'konfirmasi Password tidak cocok.',
            ]);
        $book->password = Hash::make($validate['password']);
        $book->save();
        $request->session()->forget($this->bookUnlockKey($book));

        return redirect()
            ->route('books.edit', $book)
            ->with('success', 'password buku berhasil disimpan');
    }

    public function removePassword(Request $request, Book $book)
    {
        $this->authorizeBook($book);
        $book->password = null;
        $book->save();
        $request->session()->forget(
            $this->bookUnlockKey($book)
        );

        return redirect()
            ->route('books.edit', $book)
            ->with('success', 'Password buku berhasil dihapus.');
    }

    private function bookUnlockKey(Book $book)
    {
        return 'unlocked_books.'
            .auth()->id()
            .'.'
            .$book->id;
    }

    private function isBookUnlocked(
        Request $request,
        Book $book
    ): bool {
        // Buku tidak memiliki password
        if (! $book->password) {
            return true;
        }

        $sessionValue = $request->session()->get(
            $this->bookUnlockKey($book)
        );

        $fingerprint = hash(
            'sha256',
            $book->password
        );

        return is_string($sessionValue)
            && hash_equals($fingerprint, $sessionValue);
    }

    public function showUnlock(Request $request, Book $book)
    {
        $this->authorizeBook($book);

        if ($this->isBookUnlocked($request, $book)) {
            return redirect()->route('books.read', $book);
        }

        return response()
            ->view('books.unlock', compact('book'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function unlock(Request $request, Book $book)
    {
        $this->authorizeBook($book);

        if ($this->isBookUnlocked($request, $book)) {
            return redirect()->route('books.read', $book);
        }

        $request->validate([
            'password' => 'required|string|max:64',
        ]);

        if (
            strlen($request->password) > 72 ||
            ! Hash::check($request->password, $book->password)
        ) {
            return back()->withErrors([
                'password' => 'Password buku salah.',
            ]);
        }

        // Simpan akses buku ke session
        $request->session()->put(
            $this->bookUnlockKey($book),
            hash('sha256', $book->password)
        );

        return redirect()->route('books.read', $book);
    }
}

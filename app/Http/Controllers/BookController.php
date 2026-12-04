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
            ->when($request->filled('folder_id'), function ($query) use ($request) {

                $query->where(
                    'folder_id',
                    $request->input('folder_id')
                );

            })
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $folders = Folder::where('user_id', auth()->id())
            ->orderBy('name', 'asc')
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
        if (!empty($validated['folder_id'])) {
            Folder::where('user_id', auth()->id())
                ->findOrFail($validated['folder_id']);
        }

        $file = $request->file('pdf');

        $filename = Str::uuid() . '.pdf';

        // Simpan PDF secara privat
        $path = $file->storeAs(
            'private/books/' . auth()->id(),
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
    public function edit(Request $request, Book $book)
    {
        $this->authorizeBook($book);

        $request->session()->reflash();

        return redirect()->route('books.read', $book);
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
        if (!empty($validated['folder_id'])) {
            Folder::where('user_id', auth()->id())
                ->findOrFail($validated['folder_id']);
        }

        $book->update($validated);

        return redirect()
            ->route('books.read', $book)
            ->with('success', 'Informasi buku berhasil diperbarui.');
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
        Storage::disk('local')->deleteDirectory(
            'private/book-audios/' . $book->id
        );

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

        $folders = Folder::where('user_id', auth()->id())
            ->orderBy('name')
            ->get();

        $isUnlocked = $this->isBookUnlocked($request, $book);

        $book->load([
            'audioHotspots' => function ($query) {
                $query->orderBy('page_number')->orderBy('id');
            },
        ]);

        return response()
            ->view('books.studio', compact(
                'book',
                'folders',
                'isUnlocked'
            ))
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
        $validate = $request->validate(
            [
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
            ]
        );
        $book->password = Hash::make($validate['password']);
        $book->save();
        $request->session()->forget($this->bookUnlockKey($book));

        return redirect()
            ->route('books.read', [
                'book' => $book,
                'panel' => 'security',
            ])
            ->with('success', 'Password buku berhasil disimpan.');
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
            ->route('books.read', [
                'book' => $book,
                'panel' => 'security',
            ])
            ->with('success', 'Password buku berhasil dihapus.');
    }

    private function bookUnlockKey(Book $book)
    {
        return 'unlocked_books.'
            . auth()->id()
            . '.'
            . $book->id;
    }

    private function isBookUnlocked(
        Request $request,
        Book $book
    ): bool {
        // Buku tidak memiliki password
        if (!$book->password) {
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
            !Hash::check($request->password, $book->password)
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

    public function updateTotalPages(Request $request, Book $book)
    {
        $this->authorizeBook($book);

        abort_unless(
            $this->isBookUnlocked($request, $book),
            403
        );

        $validated = $request->validate([
            'total_pages' => 'required|integer|min:1|max:100000',
            'thumbnail' => 'required|string|max:2000000',
        ]);

        // Decode gambar dari PDF.js
        $prefix = 'data:image/png;base64,';

        abort_unless(
            str_starts_with($validated['thumbnail'], $prefix),
            422,
            'Format thumbnail tidak valid.'
        );

        $image = base64_decode(
            substr($validated['thumbnail'], strlen($prefix)),
            true
        );

        abort_unless($image !== false, 422);

        $info = @getimagesizefromstring($image);

        abort_unless(
            $info &&
            $info[2] === IMAGETYPE_PNG &&
            $info[0] <= 2000 &&
            $info[1] <= 2000,
            422,
            'Gambar thumbnail tidak valid.'
        );

        // Lokasi penyimpanan thumbnail
        $path = 'private/book-thumbnails/'
            . $book->id . '/cover.png';

        abort_unless(
            Storage::disk('local')->put($path, $image),
            500,
            'Gagal menyimpan thumbnail.'
        );

        // Update database
        $book->total_pages = $validated['total_pages'];
        $book->thumbnail_path = $path;

        $book->save();

        return response()->json([
            'success' => true,
            'total_pages' => $book->total_pages,
        ]);
    }

    public function thumbnail(Book $book)
    {
        $this->authorizeBook($book);

        $disk = Storage::disk('local');

        abort_unless(
            $book->thumbnail_path &&
            str_starts_with(
                $book->thumbnail_path,
                'private/book-thumbnails/' . $book->id . '/'
            ) &&
            $disk->exists($book->thumbnail_path),
            404
        );

        return response()->file(
            $disk->path($book->thumbnail_path),
            [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function updateDownloadSettings(Request $request, Book $book)
    {
        $this->authorizeBook($book);
        $request->validate([
            'allow_download' => 'required|boolean',
        ]);
        $book->allow_download = $request->boolean('allow_download');
        $book->save();

        return redirect()
            ->route('books.read', [
                'book' => $book,
                'panel' => 'download',
            ])
            ->with(
                'success',
                $book->allow_download
                ? 'Download berhasil diaktifkan.'
                : 'Download berhasil dinonaktifkan.'
            );
    }

    public function download(Request $request, Book $book)
    {
        $this->authorizeBook($book);
        abort_unless(
            $book->allow_download,
            403,
            'Download buku Tidak diizinkan.'
        );
        if (!$this->isBookUnlocked($request, $book)) {
            return redirect()->route('books.unlock', $book);
        }

        return $this->downloadPdf($book);
    }

    public function downloadPdf(Book $book)
    {
        $disk = Storage::disk('local');
        $path = $book->original_file_path;

        abort_unless(
            $path && $disk->exists($path),
            404,
            'file pdf tidak ditemukan',
        );
        $filename = Str::slug($book->title);
        if (!$filename) {
            $filename = 'book-' . $book->id;
        }

        return $disk->download(
            $path,
            $filename . '.pdf',
            [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function updateAudioPosition(
        Request $request,
        Book $book,
        $audio
    ) {
        $this->authorizeBook($book);
        abort_unless(
            $this->isBookUnlocked($request, $book),
            403
        );
        $hotspot = $book->audioHotspots()
            ->findOrFail($audio);
        $validated = $request->validate([
            'position_x' => 'required|numeric|min:5|max:95',
            'position_y' => 'required|numeric|min:5|max:95',
        ]);

        $hotspot->update($validated);

        return response()->json([
            'success' => true,
            'position_x' => $hotspot->position_x,
            'position_y' => $hotspot->position_y,
        ]);
    }

    public function audioFile(Request $request, Book $book, $audio)
    {
        $this->authorizeBook($book);
        abort_unless(
            $this->isBookUnlocked($request, $book),
            403,
            'Buku masih Terkunci'
        );
        $hotspot = $book->audioHotspots()->findOrFail($audio);
        $disk = Storage::disk('local');
        abort_unless(
            $disk->exists($hotspot->audio_path),
            404,
            'File audio tidak ditemukan.'
        );

        return response()->file(
            $disk->path($hotspot->audio_path),
            [
                'Content-Type' => 'audio/mpeg',
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function destroyAudio(
        Request $request,
        Book $book,
        $audio
    ) {
        $this->authorizeBook($book);

        abort_unless(
            $this->isBookUnlocked($request, $book),
            403
        );

        $hotspot = $book->audioHotspots()
            ->findOrFail($audio);

        $path = $hotspot->audio_path;

        $hotspot->delete();

        Storage::disk('local')->delete($path);

        return redirect()
            ->route('books.read', [
                'book' => $book,
                'panel' => 'audio',
            ])
            ->with('success', 'Audio hotspot berhasil dihapus.');
    }

    public function storeAudio(Request $request, Book $book)
    {
        $this->authorizeBook($book);

        abort_unless(
            $this->isBookUnlocked($request, $book),
            403,
            'Buku masih terkunci.'
        );

        abort_unless(
            $book->total_pages > 0,
            422,
            'Jumlah halaman PDF belum diproses.'
        );

        $validated = $request->validate([
            'audio_title' => 'required|string|max:255',
            'page_number' => 'required|integer|min:1|max:' . $book->total_pages,
            'audio_file' => 'required|file|mimes:mp3|max:102400',
            'position_x' => 'required|numeric|min:5|max:95',
            'position_y' => 'required|numeric|min:5|max:95',
            'loop' => 'required|boolean',
        ]);

        // Simpan file MP3 ke private storage
        $path = $request->file('audio_file')->storeAs(
            'private/book-audios/' . $book->id,
            Str::uuid() . '.mp3',
            'local'
        );

        abort_unless(
            $path,
            500,
            'Gagal menyimpan audio.'
        );

        // Simpan metadata audio
        try {
            $book->audioHotspots()->create([
                'title' => $validated['audio_title'],
                'page_number' => $validated['page_number'],
                'audio_path' => $path,
                'position_x' => $validated['position_x'],
                'position_y' => $validated['position_y'],
                'loop' => $request->boolean('loop'),
            ]);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);

            throw $error;
        }

        return redirect()
            ->route('books.read', [
                'book' => $book,
                'panel' => 'audio',
            ])
            ->with('success', 'Audio hotspot berhasil ditambahkan.');
    }

    public function storeVideo(Request $request, Book $book)
    {
        $this->authorizeBook($book);

        abort_unless(
            $this->isBookUnlocked($request, $book),
            403,
            'Buku masih terkunci.'
        );

        abort_unless(
            $book->total_pages > 0,
            422,
            'Jumlah halaman belum diproses.'
        );

        $validated = $request->validate([
            'video_title' => 'required|string|max:255',

            'video_page' => 'required|integer|min:1|max:'
                . $book->total_pages,

            'video_file' => 'required|file|mimes:mp4|max:102400',

            'video_size' => 'required|integer|min:28|max:72',
        ]);

        // Simpan video ke private storage

        $path = $request->file('video_file')->storeAs(
            'private/book-videos/' . $book->id,
            Str::uuid() . '.mp4',
            'local'
        );

        abort_unless(
            $path,
            500,
            'Gagal menyimpan video.'
        );

        try {

            $book->videoHotspots()->create([
                'title' => $validated['video_title'],

                'page_number' => $validated['video_page'],

                'video_path' => $path,

                'position_x' => 50,

                'position_y' => 50,

                'size' => $validated['video_size'],
            ]);

        } catch (\Throwable $error) {

            Storage::disk('local')->delete($path);

            throw $error;
        }

        return redirect()
            ->route('books.read', [
                'book' => $book,
                'panel' => 'video',
            ])
            ->with(
                'success',
                'Video hotspot berhasil ditambahkan.'
            );
    }

    public function videoFile(
        Request $request,
        Book $book,
        $video
    ) {
        $this->authorizeBook($book);

        abort_unless(
            $this->isBookUnlocked($request, $book),
            403,
            'Buku masih terkunci.'
        );

        $hotspot = $book->videoHotspots()
            ->findOrFail($video);

        $disk = Storage::disk('local');

        abort_unless(
            $hotspot->video_path &&
            $disk->exists($hotspot->video_path),
            404,
            'File video tidak ditemukan.'
        );

        return response()->file(
            $disk->path($hotspot->video_path),
            [
                'Content-Type' => 'video/mp4',
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function updateVideoPosition(
        Request $request,
        Book $book,
        $video
    ) {
        $this->authorizeBook($book);

        abort_unless(
            $this->isBookUnlocked($request, $book),
            403,
            'Buku masih terkunci.'
        );

        $hotspot = $book->videoHotspots()
            ->findOrFail($video);

        $validated = $request->validate([
            'position_x' => 'sometimes|required|numeric|min:5|max:95',
            'position_y' => 'sometimes|required|numeric|min:5|max:95',
            'size' => 'sometimes|required|integer|min:28|max:72',
        ]);

        $hotspot->update($validated);

        // Response untuk drag and drop
        if ($request->expectsJson()) {

            return response()->json([
                'success' => true,
                'position_x' => $hotspot->position_x,
                'position_y' => $hotspot->position_y,
                'size' => $hotspot->size,
            ]);
        }

        // Response untuk form update ukuran
        return redirect()->route('books.read', [
            'book' => $book,
            'panel' => 'video',
        ])->with(
                'success',
                'Video hotspot berhasil diperbarui.'
            );
    }

    public function destroyVideo(
        Request $request,
        Book $book,
        $video
    ) {
        $this->authorizeBook($book);

        abort_unless(
            $this->isBookUnlocked($request, $book),
            403,
            'Buku masih terkunci.'
        );

        // Cari video berdasarkan buku
        $hotspot = $book->videoHotspots()
            ->findOrFail($video);

        // Simpan lokasi file sebelum menghapus record
        $path = $hotspot->video_path;

        // Hapus data video dari database
        $hotspot->delete();

        // Hapus file MP4 dari private storage
        if ($path && Storage::disk('local')->exists($path)) {

            Storage::disk('local')->delete($path);
        }

        return redirect()
            ->route('books.read', [
                'book' => $book,
                'panel' => 'video',
            ])
            ->with(
                'success',
                'Video hotspot berhasil dihapus.'
            );
    }
}

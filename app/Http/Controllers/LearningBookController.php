<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\BookAssignmentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class LearningBookController extends Controller
{
    public function __construct(private BookAssignmentAccess $access)
    {
    }

    public function index(Request $request)
    {
        $data = $request->validate(['search' => 'nullable|string|max:255']);
        $books = $this->access->books($request->user())
            ->when(!empty($data['search']), fn($q) => $q->where('title', 'like', '%' . $data['search'] . '%'))
            ->latest()->paginate(12)->withQueryString();
        return view('learning-books.index', compact('books'));
    }

    public function show(Request $request, Book $book)
    {
        $user = $request->user();

        // Validasi assignment dan masa akses buku
        $this->access->authorizeRead($user, $book);

        // Validasi password buku
        if (!$this->unlocked($request, $book)) {

            return response()->view(
                'learning-books.unlock',
                compact('book'),
                200,
                $this->headers()
            );

        }

        $book->load([
            'audioHotspots',
            'videoHotspots'
        ]);

        // ============================
        // TEACHING MODE
        // ============================

        if ($user->role === 'pengajar') {

            $audioData = $book->audioHotspots
                ->map(function ($audio) use ($book) {

                    return [
                        'id' => $audio->id,
                        'page' => $audio->page_number,
                        'title' => $audio->title ?? 'Audio',
                        'x' => $audio->position_x,
                        'y' => $audio->position_y,
                        'loop' => (bool) $audio->loop,

                        'url' => route('learning.books.audio', [
                            'book' => $book->id,
                            'hotspot' => $audio->id,
                        ], false),
                    ];

                })->values();

            $videoData = $book->videoHotspots

                ->filter(fn($video) => !empty($video->video_path))

                ->map(function ($video) use ($book) {

                    return [
                        'id' => $video->id,
                        'page' => $video->page_number,
                        'title' => $video->title ?? 'Video',
                        'x' => $video->position_x,
                        'y' => $video->position_y,
                        'size' => $video->size,

                        'url' => route('learning.books.video', [
                            'book' => $book->id,
                            'hotspot' => $video->id,
                        ], false),
                    ];

                })->values();

            return response()->view(
                'learning-books.teacher-reader',
                compact(
                    'book',
                    'audioData',
                    'videoData'
                ),
                200,
                $this->headers()
            );

        }

        // ============================
        // READER BIASA
        // ============================

        return response()->view(
            'learning-books.reader',
            compact('book'),
            200,
            $this->headers()
        );
    }

    public function unlock(Request $request, Book $book)
    {
        $this->access->authorizeRead($request->user(), $book);
        if (!$this->unlocked($request, $book)) {
            $data = $request->validate(['password' => 'required|string|max:64']);
            if (strlen($data['password']) > 72 || !Hash::check($data['password'], $book->password)) {
                return back()->withErrors(['password' => 'Password buku salah.']);
            }
            $request->session()->put($this->key($book), $this->fingerprint($request, $book));
        }
        return redirect()->to(route('learning.books.show', $book, false));
    }

    public function file(Request $request, Book $book)
    {
        $this->authorizeFile($request, $book);
        return $this->inlineFile($book->original_file_path, 'application/pdf');
    }

    public function audio(Request $request, Book $book, int $hotspot)
    {
        $this->authorizeFile($request, $book);
        $audio = $book->audioHotspots()->findOrFail($hotspot);
        return $this->inlineFile($audio->audio_path, 'audio/mpeg');
    }

    public function video(Request $request, Book $book, int $hotspot)
    {
        $this->authorizeFile($request, $book);
        $video = $book->videoHotspots()->findOrFail($hotspot);
        return $this->inlineFile($video->video_path, 'video/mp4');
    }

    public function download(Request $request, Book $book)
    {
        $this->authorizeFile($request, $book);
        abort_unless($book->allow_download, 403, 'Download dinonaktifkan.');
        return response()->download(
            $this->localPath($book->original_file_path),
            'book-' . $book->id . '.pdf',
            $this->headers() + ['Content-Type' => 'application/pdf']
        );
    }

    private function key(Book $book): string
    {
        return 'learning_books.' . $book->id;
    }

    private function fingerprint(Request $request, Book $book): string
    {
        return hash('sha256', $request->user()->id . '|' . $book->password);
    }

    private function unlocked(Request $request, Book $book): bool
    {
        if (!$book->password)
            return true;
        $saved = $request->session()->get($this->key($book));
        return is_string($saved) && hash_equals($this->fingerprint($request, $book), $saved);
    }

    private function authorizeFile(Request $request, Book $book): void
    {
        $this->access->authorizeRead($request->user(), $book);
        abort_unless($this->unlocked($request, $book), 403, 'Buku masih terkunci.');
    }

    private function headers(): array
    {
        return [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'X-Frame-Options' => 'SAMEORIGIN',
        ];
    }

    private function localPath(?string $path): string
    {
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404, 'File tidak ditemukan.');
        return $disk->path($path);
    }

    private function inlineFile(?string $path, string $mime)
    {
        return response()->file($this->localPath($path), $this->headers() + [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline',
        ]);
    }
}

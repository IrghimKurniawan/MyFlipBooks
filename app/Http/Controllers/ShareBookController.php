<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ShareBookController extends Controller
{
    // ============================
    // OWNER SHARE SETTINGS
    // ============================

    public function update(Request $request, Book $book)
    {
        abort_unless(
            (int) $book->user_id === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'share_action' => 'required|in:enable,disable,regenerate',
        ]);

        switch ($validated['share_action']) {

            case 'enable':

                if (! $book->share_token) {
                    $book->share_token = bin2hex(random_bytes(32));
                }

                $book->share_enabled = true;

                $message = 'Share link berhasil diaktifkan.';

                break;

            case 'disable':

                $book->share_enabled = false;

                $message = 'Share link berhasil dinonaktifkan.';

                break;

            case 'regenerate':

                abort_unless($book->share_enabled, 422);

                $book->share_token = bin2hex(random_bytes(32));

                $message = 'Link baru berhasil dibuat. Link lama tidak berlaku.';

                break;
        }

        $book->save();

        return redirect()
            ->route('books.read', [
                'book' => $book,
                'panel' => 'share',
            ])
            ->with('success', $message);
    }

    // ============================
    // FIND SHARED BOOK
    // ============================

    private function findSharedBook(string $token): Book
    {
        return Book::query()
            ->where('share_token', $token)
            ->where('share_enabled', true)
            ->firstOrFail();
    }

    // ============================
    // PASSWORD SESSION
    // ============================

    private function sessionKey(Book $book): string
    {
        return 'shared_books.'.$book->id;
    }

    private function fingerprint(Book $book): string
    {
        return hash(
            'sha256',
            $book->share_token.'|'.$book->password
        );
    }

    private function isUnlocked(
        Request $request,
        Book $book
    ): bool {
        if (! $book->password) {
            return true;
        }

        $value = $request->session()->get(
            $this->sessionKey($book)
        );

        return is_string($value) && hash_equals(
            $this->fingerprint($book),
            $value
        );
    }

    private function authorizeSharedBook(
        Request $request,
        string $token
    ): Book {
        $book = $this->findSharedBook($token);

        abort_unless(
            $this->isUnlocked($request, $book),
            403,
            'Buku masih terkunci.'
        );

        return $book;
    }

    // ============================
    // SHARED PAGE HEADERS
    // ============================

    private function viewHeaders(): array
    {
        return [
            'Cache-Control' => 'private, no-store, max-age=0',

            'Referrer-Policy' => 'no-referrer',

            'Content-Security-Policy' => 'frame-ancestors '
                .config('myflipbook.frame_ancestors', "'self'"),

            'X-Content-Type-Options' => 'nosniff',
        ];
    }

    // ============================
    // SHOW SHARED READER
    // ============================

    public function show(Request $request, string $token)
    {
        $book = $this->findSharedBook($token);

        // Tampilkan halaman password jika terkunci

        if (! $this->isUnlocked($request, $book)) {

            return response()->view(
                'share.unlock',
                compact('book', 'token'),
                200,
                $this->viewHeaders()
            );
        }

        $book->load([
            'audioHotspots' => function ($query) {
                $query->orderBy('page_number')->orderBy('id');
            },

            'videoHotspots' => function ($query) {
                $query->orderBy('page_number')->orderBy('id');
            },
        ]);

        // ============================
        // SHARED AUDIO DATA
        // ============================

        $audioData = $book->audioHotspots
            ->map(function ($audio) use ($token) {

                return [
                    'id' => $audio->id,

                    'page' => $audio->page_number,

                    'title' => $audio->title,

                    'x' => $audio->position_x,

                    'y' => $audio->position_y,

                    'loop' => $audio->loop,

                    'url' => route('share.audio', [
                        'token' => $token,
                        'audio' => $audio->id,
                    ]),
                ];

            })->values();

        // ============================
        // SHARED VIDEO DATA
        // ============================

        $videoData = $book->videoHotspots
            ->filter(fn ($video) => ! empty($video->video_path))
            ->map(function ($video) use ($token) {

                return [
                    'id' => $video->id,

                    'page' => $video->page_number,

                    'title' => $video->title,

                    'x' => $video->position_x,

                    'y' => $video->position_y,

                    'size' => $video->size,

                    'url' => route('share.video', [
                        'token' => $token,
                        'video' => $video->id,
                    ]),
                ];

            })->values();

        return response()->view(
            'share.reader',
            compact(
                'book',
                'token',
                'audioData',
                'videoData'
            ),
            200,
            $this->viewHeaders()
        );
    }

    // ============================
    // UNLOCK SHARED BOOK
    // ============================

    public function unlock(Request $request, string $token)
    {
        $book = $this->findSharedBook($token);

        if ($this->isUnlocked($request, $book)) {
            return redirect()->route('share.show', $token);
        }

        $validated = $request->validate([
            'password' => 'required|string|max:64',
        ]);

        if (
            strlen($validated['password']) > 72 ||
            ! Hash::check(
                $validated['password'],
                $book->password
            )
        ) {

            return redirect()
                ->route('share.show', $token)
                ->withErrors([
                    'password' => 'Password buku salah.',
                ]);
        }

        $request->session()->put(
            $this->sessionKey($book),
            $this->fingerprint($book)
        );

        return redirect()->route('share.show', $token);
    }

    // ============================
    // PRIVATE FILE RESPONSE
    // ============================

    private function inlineFile(
        ?string $path,
        string $mime
    ) {
        $disk = Storage::disk('local');

        abort_unless(
            $path && $disk->exists($path),
            404,
            'File tidak ditemukan.'
        );

        return response()->file(
            $disk->path($path),
            [
                'Content-Type' => $mime,

                'Content-Disposition' => 'inline',

                'Cache-Control' => 'private, no-store, max-age=0',

                'X-Content-Type-Options' => 'nosniff',

                'Referrer-Policy' => 'no-referrer',
            ]
        );
    }

    // ============================
    // SHARED PDF
    // ============================

    public function file(Request $request, string $token)
    {
        $book = $this->authorizeSharedBook(
            $request,
            $token
        );

        return $this->inlineFile(
            $book->original_file_path,
            'application/pdf'
        );
    }

    // ============================
    // SHARED AUDIO
    // ============================

    public function audio(
        Request $request,
        string $token,
        $audio
    ) {
        $book = $this->authorizeSharedBook(
            $request,
            $token
        );

        $hotspot = $book->audioHotspots()
            ->findOrFail($audio);

        return $this->inlineFile(
            $hotspot->audio_path,
            'audio/mpeg'
        );
    }

    // ============================
    // SHARED VIDEO
    // ============================

    public function video(
        Request $request,
        string $token,
        $video
    ) {
        $book = $this->authorizeSharedBook(
            $request,
            $token
        );

        $hotspot = $book->videoHotspots()
            ->findOrFail($video);

        return $this->inlineFile(
            $hotspot->video_path,
            'video/mp4'
        );
    }

    // ============================
    // SHARED PDF DOWNLOAD
    // ============================

    public function download(
        Request $request,
        string $token
    ) {
        $book = $this->authorizeSharedBook(
            $request,
            $token
        );

        abort_unless(
            $book->allow_download,
            403,
            'Download buku tidak diizinkan.'
        );

        $disk = Storage::disk('local');

        $path = $book->original_file_path;

        abort_unless(
            $path && $disk->exists($path),
            404
        );

        $filename = Str::slug($book->title)
            ?: 'book-'.$book->id;

        return $disk->download(
            $path,
            $filename.'.pdf',
            [
                'Content-Type' => 'application/pdf',

                'Cache-Control' => 'private, no-store',

                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }
}

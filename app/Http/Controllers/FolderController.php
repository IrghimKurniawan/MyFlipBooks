<?php

namespace App\Http\Controllers;

use App\Models\Folder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FolderController extends Controller
{
    public function index()
    {
        $folders = Folder::where('user_id', auth()->id())
            ->withCount('books')
            ->latest()
            ->get();

        return view('folder.index', compact('folders'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        Folder::create([
            'user_id' => auth()->id(),
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('books.index')
            ->with('success', 'Folder berhasil diperbarui.');
    }

    public function update(Request $request, Folder $folder)
    {
        $this->authorizeFolder($folder);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);

        $folder->update($validated);

        return redirect()
            ->route('books.index')
            ->with('success', 'Folder berhasil diperbarui.');
    }

    public function destroy(Folder $folder)
    {
        $this->authorizeFolder($folder);

        // Buku tidak ikut dihapus ketika folder dihapus.
        $folder->books()->update(['folder_id' => null]);

        $folder->delete();

        return redirect()
            ->route('books.index')
            ->with('success', 'Folder berhasil diperbarui.');
    }

    private function authorizeFolder(Folder $folder)
    {
        abort_unless(
            $folder->user_id === auth()->id(),
            403,
            'Kamu tidak memiliki akses ke folder ini.'
        );
    }
    public function show(Folder $folder)
    {
        // Pastikan folder milik user yang sedang login
        abort_unless($folder->user_id === auth()->id(), 403);

        // Ambil buku yang berada di dalam folder
        $books = $folder->books()
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(12);

        return view('folder.show', compact('folder', 'books'));
    }
}

<?php

namespace App\Http\Controllers\Cpp;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CppBrotherPrintController extends Controller
{
    private function ensureLocalPrinting(Request $request): void
    {
        abort_unless(
            PHP_OS_FAMILY === 'Windows'
            && app()->environment('local')
            && in_array($request->ip(), ['127.0.0.1', '::1'], true),
            409,
            'Direct print ini membutuhkan Laravel lokal di komputer printer.'
        );
    }

    private function directory(Request $request): string
    {
        return storage_path(
            'app/brother/temp/' . $request->user()->id
        );
    }

    public function store(Request $request)
    {
        $this->ensureLocalPrinting($request);

        $validated = $request->validate([
            'type' => 'required|in:books,address',
            'image' => 'required|file|mimes:jpg,jpeg|max:2048',
        ]);

        $isAddress = $validated['type'] === 'address';

        $templatePath = storage_path(
            'app/brother/' .
            ($isAddress ? 'Address.lbx' : 'Layout.lbx')
        );

        abort_unless(
            File::exists($templatePath),
            422,
            'Template Brother belum tersedia.'
        );

        $image = $request->file('image');

        $size = getimagesize($image->getRealPath());

        $width = $isAddress ? 1181 : 1063;
        $height = $isAddress ? 732 : 449;

        abort_unless(
            $size !== false
            && $size[0] === $width
            && $size[1] === $height
            && $size[2] === IMAGETYPE_JPEG,
            422,
            'Format atau ukuran gambar label tidak sesuai.'
        );

        $directory = $this->directory($request);

        File::ensureDirectoryExists($directory);

        // Bersihkan file sementara milik pengguna
        // yang berumur lebih dari satu jam.
        foreach (File::files($directory) as $file) {
            if ($file->getMTime() < time() - 3600) {
                File::delete($file->getPathname());
            }
        }

        $token = (string) Str::uuid();
        $filename = $token . '.jpg';

        $image->move($directory, $filename);

        $imagePath = $directory . DIRECTORY_SEPARATOR . $filename;

        return response()->json([
            'token' => $token,
            'image_path' => str_replace('/', '\\', $imagePath),
            'template_path' => str_replace('/', '\\', $templatePath),
        ])->header('Cache-Control', 'no-store');
    }

    public function destroy(Request $request, string $token)
    {
        $this->ensureLocalPrinting($request);

        abort_unless(Str::isUuid($token), 404);

        File::delete(
            $this->directory($request)
            . DIRECTORY_SEPARATOR
            . $token . '.jpg'
        );

        return response()->noContent();
    }
}
<?php

namespace App\Http\Controllers\Wrm;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\User;

class WrmDashboardController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->role === 'wrm', 403);

        $definitions = [
            ['label' => 'Jumlah Staff', 'unit' => 'Staff', 'roles' => ['wrm', 'aa'], 'icon' => 'bi-shield-check', 'color' => 'indigo'],
            ['label' => 'Jumlah Pengajar', 'unit' => 'Pengajar', 'roles' => ['pengajar'], 'icon' => 'bi-person-video3', 'color' => 'blue'],
            ['label' => 'Jumlah Murid / Peserta', 'unit' => 'Murid', 'roles' => ['murid'], 'icon' => 'bi-people', 'color' => 'amber'],
        ];

        $stats = collect($definitions)->map(function ($item) {
            $query = User::query()->whereIn('role', $item['roles']);
            $total = (clone $query)->count();
            $active = (clone $query)->where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('access_expires_at')
                        ->orWhere('access_expires_at', '>', now());
                })->count();

            return array_merge($item, ['total' => $total, 'active' => $active]);
        });

        // Seluruh koleksi buku (WRM), dikelompokkan menurut folder.
        $groups = Book::query()
            ->leftJoin('folders', 'folders.id', '=', 'books.folder_id')
            ->select('folders.name as folder_name')
            ->selectRaw('COUNT(books.id) as book_count, COALESCE(SUM(books.file_size), 0) as total_bytes')
            ->groupBy('folders.name')
            ->orderByDesc('total_bytes')
            ->get();

        $palette = ['#120d54', '#e07a5f', '#6d4c6b', '#f4a261', '#2a9d8f', '#10b981', '#3b82f6', '#64748b'];
        $usedBytes = (float) $groups->sum('total_bytes');
        $totalBooks = (int) $groups->sum('book_count');
        $quotaGB = (float) config('wrm_dashboard.book_capacity_gb', 0);
        $capacityBytes = $quotaGB > 0 ? $quotaGB * 1000000000 : null;
        $freeBytes = $capacityBytes !== null ? max(0, $capacityBytes - $usedBytes) : null;
        $usedPercent = $capacityBytes !== null ? $usedBytes / $capacityBytes * 100 : null;
        // Jika melebihi kuota, donut menampilkan komposisi data aktual.
        $chartTotal = max($usedBytes, $capacityBytes ?? 0);

        $categories = $groups->values()->map(function ($group, $i) use ($palette, $usedBytes) {
            $bytes = (float) $group->total_bytes;
            return [
                'label' => $group->folder_name ?? 'Tanpa Folder',
                'count' => (int) $group->book_count,
                'bytes' => $bytes,
                'size' => $this->formatBytes($bytes),
                'color' => $palette[$i % count($palette)],
                'share' => $usedBytes > 0 ? $bytes / $usedBytes * 100 : 0,
            ];
        });

        $segments = $categories->map(function ($item) use ($chartTotal) {
            $item['percent'] = $chartTotal > 0 ? $item['bytes'] / $chartTotal * 100 : 0;
            return $item;
        })->all();

        if ($freeBytes !== null) {
            $segments[] = [
                'label' => 'Storage Tersedia', 'count' => null,
                'bytes' => $freeBytes, 'size' => $this->formatBytes($freeBytes),
                'color' => '#d1d5db', 'percent' => $chartTotal > 0 ? $freeBytes / $chartTotal * 100 : 0,
            ];
        }

        $offset = 0;
        foreach ($segments as &$segment) {
            $segment['offset'] = $offset;
            $offset += $segment['percent'];
        }
        unset($segment);

        $recentBooks = Book::query()
            ->leftJoin('folders', 'folders.id', '=', 'books.folder_id')
            ->select('books.id', 'books.title', 'books.file_size', 'books.created_at', 'folders.name as folder_name')
            ->orderByDesc('books.created_at')
            ->orderByDesc('books.id')
            ->limit(5)->get()
            ->map(function ($book) {
                return [
                    'title' => $book->title,
                    'folder' => $book->folder_name ?? 'Tanpa Folder',
                    'size' => $this->formatBytes($book->file_size ?? 0),
                    'time' => $book->created_at ? $book->created_at->locale('id')->diffForHumans() : '-',
                ];
            });

        return view('dashboards.wrm', [
            'stats' => $stats,
            'categories' => $categories,
            'segments' => $segments,
            'totalBooks' => $totalBooks,
            'usedSize' => $this->formatBytes($usedBytes),
            'capacitySize' => $capacityBytes !== null ? $this->formatBytes($capacityBytes) : null,
            'usedPercent' => $usedPercent,
            'largest' => $categories->first(),
            'recentBooks' => $recentBooks,
        ]);
    }

    private function formatBytes($bytes): string
    {
        $bytes = max(0, (float) $bytes);
        foreach (['TB' => 1e12, 'GB' => 1e9, 'MB' => 1e6, 'KB' => 1e3] as $unit => $divisor) {
            if ($bytes >= $divisor) {
                return number_format($bytes / $divisor, 2, ',', '.') . ' ' . $unit;
            }
        }
        return number_format($bytes, 0, ',', '.') . ' B';
    }
}

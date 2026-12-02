<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookAudioHotspot;
use App\Models\BookVideoHotspot;
use App\Models\Folder;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        // Query buku milik user yang sedang login

        $books = Book::where('user_id', $userId);

        // ============================
        // BOOK STATISTICS
        // ============================

        $totalBooks = (clone $books)->count();

        $totalPages = (clone $books)->sum('total_pages');

        $totalFolders = Folder::where(
            'user_id',
            $userId
        )->count();

        $sharedBooks = (clone $books)
            ->where('share_enabled', true)
            ->whereNotNull('share_token')
            ->count();

        $privateBooks = $totalBooks - $sharedBooks;

        // ============================
        // SECURITY STATISTICS
        // ============================

        $protectedBooks = (clone $books)
            ->whereNotNull('password')
            ->where('password', '!=', '')
            ->count();

        $downloadableBooks = (clone $books)
            ->where('allow_download', true)
            ->count();

        // ============================
        // AUDIO STATISTICS
        // ============================

        $totalAudios = BookAudioHotspot::whereHas(
            'book',
            function ($query) use ($userId) {

                $query->where('user_id', $userId);
            }
        )->count();

        // ============================
        // VIDEO STATISTICS
        // ============================

        $totalVideos = BookVideoHotspot::whereHas(
            'book',
            function ($query) use ($userId) {

                $query->where('user_id', $userId);
            }
        )->count();

        // ============================
        // PDF STORAGE
        // ============================

        $storageUsed = (clone $books)
            ->sum('file_size');

        $formattedStorage = $this->formatBytes(
            (int) $storageUsed
        );

        // ============================
        // RECENT BOOKS
        // ============================

        $recentBooks = (clone $books)
            ->with('folder')
            ->withCount([
                'audioHotspots',
                'videoHotspots',
            ])
            ->latest()
            ->limit(5)
            ->get();

        // ============================
        // SHARING PERCENTAGE
        // ============================

        $sharedPercentage = $totalBooks > 0
            ? round(($sharedBooks / $totalBooks) * 100)
            : 0;

        return view('dashboard.index', compact(
            'totalBooks',
            'totalPages',
            'totalFolders',
            'sharedBooks',
            'privateBooks',
            'protectedBooks',
            'downloadableBooks',
            'totalAudios',
            'totalVideos',
            'formattedStorage',
            'recentBooks',
            'sharedPercentage'
        ));
    }

    // ============================
    // FORMAT FILE SIZE
    // ============================

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        $index = min(
            (int) floor(log($bytes, 1024)),
            count($units) - 1
        );

        return round(
            $bytes / pow(1024, $index),
            2
        ).' '.$units[$index];
    }
}

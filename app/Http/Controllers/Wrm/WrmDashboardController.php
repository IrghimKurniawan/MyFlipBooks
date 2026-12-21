<?php

namespace App\Http\Controllers\Wrm;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class WrmDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user && strtolower((string) $user->role) === 'wrm', 403);

        $now = now();

        $staffUsers = User::query()
            ->whereRaw('LOWER(role) = ?', ['aa'])
            ->get();

        $pengajarUsers = User::query()
            ->whereRaw('LOWER(role) = ?', ['pengajar'])
            ->get();

        $muridUsers = User::query()
            ->whereRaw('LOWER(role) = ?', ['murid'])
            ->get();

                $assignedStudents = \Illuminate\Support\Facades\Schema::hasTable('marketing_records')
            ? \App\Models\MarketingRecord::query()
                ->where('record_type', 'student_registration')
                ->where('status', 'siap_assign')
                ->whereNotNull('language_1')
                ->whereNotNull('registered_branch_1')
                ->where(function ($q) {
                    $q->where('sent_to_role', 'like', '%wrm%')
                        ->orWhere('assigned_roles', 'like', '%wrm%');
                })
                ->latest('sent_at')
                ->latest('id')
                ->limit(100)
                ->get()
            : collect();

        $countStats = function ($usersCollection) use ($now) {
            $total = $usersCollection->count();
            $aktif = 0;

            foreach ($usersCollection as $u) {
                $isActiveFlag = !isset($u->is_active) || (bool) $u->is_active;
                $expiryRaw = $u->access_expires_at ?? $u->expires_at ?? null;
                $notExpired = true;

                if (!empty($expiryRaw)) {
                    try {
                        $notExpired = Carbon::parse($expiryRaw)->isFuture();
                    } catch (\Throwable $e) {
                        $notExpired = true;
                    }
                }

                if ($isActiveFlag && $notExpired) {
                    $aktif++;
                }
            }

            return [
                'total' => $total,
                'aktif' => $aktif,
                'nonaktif_atau_kedaluwarsa' => max(0, $total - $aktif),
            ];
        };

        $staffStats = $countStats($staffUsers);
        $pengajarStats = $countStats($pengajarUsers);
        $muridStats = $countStats($muridUsers);

        $hasFoldersTable = Schema::hasTable('folders');
        $bookFolderColumn = Schema::hasColumn('books', 'folder_id')
            ? 'folder_id'
            : (Schema::hasColumn('books', 'book_folder_id') ? 'book_folder_id' : null);

        $folderNameColumn = null;
        if ($hasFoldersTable) {
            $folderNameColumn = Schema::hasColumn('folders', 'name')
                ? 'name'
                : (Schema::hasColumn('folders', 'title') ? 'title' : null);
        }

        $folderMap = collect();
        if ($hasFoldersTable && $folderNameColumn) {
            $folderMap = DB::table('folders')
                ->select('id', DB::raw("{$folderNameColumn} as name"))
                ->get()
                ->keyBy(fn ($f) => (int) $f->id);
        }

        $bookLangColumn = Schema::hasColumn('books', 'language')
            ? 'language'
            : (Schema::hasColumn('books', 'program_language')
                ? 'program_language'
                : (Schema::hasColumn('books', 'bahasa') ? 'bahasa' : null));

        $fileColumn = Schema::hasColumn('books', 'file_path')
            ? 'file_path'
            : (Schema::hasColumn('books', 'pdf_path') ? 'pdf_path' : null);

        $sizeColumn = Schema::hasColumn('books', 'file_size')
            ? 'file_size'
            : (Schema::hasColumn('books', 'size') ? 'size' : null);

        $allBooks = Book::query()->orderByDesc('id')->get();

        $totalStorageBytes = 0;
        $folderStorageMap = [];
        $recentUploads = collect();

        foreach ($allBooks as $index => $book) {
            $bytes = 0;
            if ($sizeColumn && isset($book->{$sizeColumn}) && is_numeric($book->{$sizeColumn})) {
                $bytes = (int) $book->{$sizeColumn};
            } elseif ($fileColumn && !empty($book->{$fileColumn})) {
                $relPath = ltrim((string) $book->{$fileColumn}, '/');
                foreach (['public', 'local'] as $disk) {
                    try {
                        if (Storage::disk($disk)->exists($relPath)) {
                            $bytes = (int) Storage::disk($disk)->size($relPath);
                            break;
                        }
                    } catch (\Throwable $e) {
                        // abaikan jika file belum ada di disk
                    }
                }
            }

            $totalStorageBytes += $bytes;

            $fId = ($bookFolderColumn && isset($book->{$bookFolderColumn}) && $book->{$bookFolderColumn} !== null)
                ? (int) $book->{$bookFolderColumn}
                : 0;
            $fName = ($fId > 0 && $folderMap->has($fId))
                ? (string) $folderMap->get($fId)->name
                : '';
            $langLabel = $fName !== ''
                ? $fName
                : (($bookLangColumn && !empty($book->{$bookLangColumn}))
                    ? (string) $book->{$bookLangColumn}
                    : 'Tanpa Folder');

            if (!isset($folderStorageMap[$langLabel])) {
                $folderStorageMap[$langLabel] = [
                    'name' => $langLabel,
                    'book_count' => 0,
                    'bytes' => 0,
                ];
            }
            $folderStorageMap[$langLabel]['book_count']++;
            $folderStorageMap[$langLabel]['bytes'] += $bytes;

            if ($index < 5) {
                $createdAtRaw = $book->created_at ?? now();
                $recentUploads->push((object) [
                    'title' => (string) ($book->title ?? 'Buku'),
                    'folder_label' => $langLabel,
                    'size_bytes' => $bytes,
                    'created_at' => Carbon::parse($createdAtRaw),
                ]);
            }
        }

        $folderSummaries = collect($folderStorageMap)
            ->sortByDesc('bytes')
            ->values()
            ->map(function ($item) use ($totalStorageBytes) {
                $pct = $totalStorageBytes > 0
                    ? round(($item['bytes'] / $totalStorageBytes) * 100, 1)
                    : 0.0;
                $item['percent'] = $pct;
                return $item;
            });

        $topFolder = $folderSummaries->first();

        $userTimeCol = Schema::hasColumn('users', 'updated_at')
            ? 'updated_at'
            : (Schema::hasColumn('users', 'created_at') ? 'created_at' : null);

        $roleGrantQuery = User::query()
            ->whereIn(DB::raw('LOWER(role)'), ['aa', 'pengajar', 'murid']);

        if ($userTimeCol) {
            $roleGrantQuery->orderByDesc($userTimeCol);
        } else {
            $roleGrantQuery->orderByDesc('id');
        }

        $roleGrantActivities = $roleGrantQuery
            ->limit(8)
            ->get()
            ->map(function ($account) use ($userTimeCol) {
                $roleLower = strtolower(trim((string) $account->role));
                $roleBadge = match ($roleLower) {
                    'aa' => 'AA',
                    'pengajar' => 'Pengajar',
                    'murid' => 'Murid',
                    default => ucfirst($roleLower),
                };

                $isActive = !isset($account->is_active) || (bool) $account->is_active;
                $expiryRaw = $account->access_expires_at ?? $account->expires_at ?? null;
                $expiryLabel = 'Permanen';
                $isExpired = false;

                if (!empty($expiryRaw)) {
                    try {
                        $expCarbon = Carbon::parse($expiryRaw)->timezone('Asia/Jakarta');
                        $isExpired = $expCarbon->isPast();
                        $expiryLabel = ($isExpired ? 'Kedaluwarsa ' : 's.d. ') . $expCarbon->format('d M Y');
                    } catch (\Throwable $e) {
                        $expiryLabel = '-';
                    }
                }

                $tsRaw = ($userTimeCol && !empty($account->{$userTimeCol}))
                    ? $account->{$userTimeCol}
                    : ($account->created_at ?? now());

                return (object) [
                    'id' => $account->id,
                    'name' => (string) ($account->name ?? '-'),
                    'email' => (string) ($account->email ?? ''),
                    'role_key' => $roleLower,
                    'role_badge' => $roleBadge,
                    'is_active' => $isActive,
                    'is_expired' => $isExpired,
                    'expiry_label' => $expiryLabel,
                    'timestamp' => Carbon::parse($tsRaw),
                ];
            });

        return view('dashboards.wrm', compact(
            'staffStats',
            'pengajarStats',
            'muridStats',
            'assignedStudents',
            'totalStorageBytes',
            'folderSummaries',
            'topFolder',
            'recentUploads',
            'roleGrantActivities'
        ));
    }
}

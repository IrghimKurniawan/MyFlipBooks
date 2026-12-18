<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\BookAssignmentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class BookAssignmentController extends Controller
{
    public function __construct(private BookAssignmentAccess $access)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $admin = $this->access->isAdmin($user);
        abort_unless($admin || $user->role === 'pengajar', 403);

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
            $folderQuery = DB::table('folders')->select('id', DB::raw("{$folderNameColumn} as name"));
            if (Schema::hasColumn('folders', 'user_id') && !$admin) {
                $folderQuery->where('user_id', $user->id);
            }
            $folderMap = $folderQuery->orderBy('name')->get()->keyBy('id');
        }

        $bookLangColumn = Schema::hasColumn('books', 'language')
            ? 'language'
            : (Schema::hasColumn('books', 'program_language')
                ? 'program_language'
                : (Schema::hasColumn('books', 'bahasa') ? 'bahasa' : null));

        $bookColumns = ['id', 'title'];
        if ($bookFolderColumn) {
            $bookColumns[] = DB::raw("{$bookFolderColumn} as folder_id");
        }
        if ($bookLangColumn) {
            $bookColumns[] = DB::raw("{$bookLangColumn} as language");
        }

        $books = $this->access->books($user)
            ->orderBy('title')
            ->get($bookColumns)
            ->map(function ($book) use ($folderMap) {
                $folderId = isset($book->folder_id) && $book->folder_id !== null
                    ? (string) $book->folder_id
                    : '';
                $folderName = $folderId !== '' && $folderMap->has((int) $folderId)
                    ? (string) $folderMap->get((int) $folderId)->name
                    : '';

                $book->folder_id = $folderId;
                $book->folder_name = $folderName;
                $book->display_language = $folderName !== ''
                    ? $folderName
                    : (string) ($book->language ?? '');

                return $book;
            });

        $bookLangLookup = $books->mapWithKeys(function ($book) {
            $labels = collect([
                $book->folder_name ?? '',
                $book->language ?? '',
                $book->display_language ?? '',
            ])->map(fn ($v) => trim((string) $v))->filter()->unique()->values()->all();

            return [(int) $book->id => $labels];
        });

        $activeAssignmentRows = DB::table('book_assignments')
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->select('recipient_id', 'book_id')
            ->get();

        $recipientAssignedLanguagesMap = [];
        foreach ($activeAssignmentRows as $row) {
            $rId = (int) $row->recipient_id;
            $bId = (int) $row->book_id;
            $labels = $bookLangLookup->get($bId, []);
            if (!empty($labels)) {
                $recipientAssignedLanguagesMap[$rId] = array_values(array_unique(array_merge(
                    $recipientAssignedLanguagesMap[$rId] ?? [],
                    $labels
                )));
            }
        }

        $recipientColumns = Schema::hasColumn('users', 'language')
            ? ['id', 'name', 'role', 'language']
            : ['id', 'name', 'role'];

        $recipients = $this->access->activeRecipients($admin ? ['pengajar', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed'] : ['murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed'])
            ->orderBy('name')
            ->get($recipientColumns);

        $assignmentSelects = [
            'a.id',
            'a.parent_id',
            'a.created_at',
            'a.expires_at',
            'b.title',
            'r.name as recipient_name',
            'r.role as recipient_role',
            'g.name as grantor_name',
            'g.role as grantor_role',
            'pg.name as parent_grantor_name',
            'pg.role as parent_grantor_role',
        ];
        if ($bookFolderColumn) {
            $assignmentSelects[] = DB::raw("b.{$bookFolderColumn} as book_folder_id");
        }
        if ($bookLangColumn) {
            $assignmentSelects[] = DB::raw("b.{$bookLangColumn} as book_language");
        }

        $assignments = DB::table('book_assignments as a')
            ->join('books as b', 'b.id', '=', 'a.book_id')
            ->join('users as r', 'r.id', '=', 'a.recipient_id')
            ->join('users as g', 'g.id', '=', 'a.assigned_by')
            ->leftJoin('book_assignments as pa', 'pa.id', '=', 'a.parent_id')
            ->leftJoin('users as pg', 'pg.id', '=', 'pa.assigned_by')
            ->when(!$admin, function ($q) use ($user) {
                $q->where('a.assigned_by', $user->id);
            })
            ->select($assignmentSelects)
            ->orderByDesc('a.id')
            ->paginate(15)
            ->through(function ($row) use ($folderMap) {
                $fId = isset($row->book_folder_id) && $row->book_folder_id !== null
                    ? (string) $row->book_folder_id
                    : '';
                $fName = $fId !== '' && $folderMap->has((int) $fId)
                    ? (string) $folderMap->get((int) $fId)->name
                    : '';
                $row->book_language_label = $fName !== ''
                    ? $fName
                    : (string) ($row->book_language ?? '');

                $rawRole = strtolower(trim((string) ($row->parent_id
                    ? ($row->parent_grantor_role ?: $row->grantor_role)
                    : $row->grantor_role)));

                $effectiveName = (string) ($row->parent_id
                    ? ($row->parent_grantor_name ?: $row->grantor_name)
                    : $row->grantor_name);

                if ($row->parent_id) {
                    $row->source_type = 'pengajar';
                    $row->source_label = 'Diteruskan Pengajar';
                } elseif (in_array($rawRole, ['wrm', 'admin', 'superadmin'], true)) {
                    $row->source_type = 'admin';
                    $row->source_label = 'Admin';
                } else {
                    $row->source_type = 'staff';
                    $row->source_label = 'Staff';
                }

                $row->source_name = $effectiveName !== '' ? $effectiveName : '-';

                return $row;
            });

        $folderOptions = $folderMap->values()->map(fn ($f) => [
            'id' => (string) $f->id,
            'name' => (string) $f->name,
        ])->all();

        return view('book-assignments.index', compact(
            'books',
            'recipients',
            'assignments',
            'admin',
            'folderOptions',
            'recipientAssignedLanguagesMap'
        ));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $admin = $this->access->isAdmin($user);
        abort_unless($admin || $user->role === 'pengajar', 403);

        $minDate = now()->addDay()->toDateString();
        $maxDate = now()->addDays(365)->toDateString();

        $targetBookIds = collect(array_merge(
            (array) $request->input('book_ids', []),
            $request->filled('book_id') ? [$request->input('book_id')] : []
        ))
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $request->merge(['book_ids' => $targetBookIds]);

        $data = $request->validate([
            'book_ids' => 'required|array|min:1|max:50',
            'book_ids.*' => 'required|integer|min:1|distinct',
            'recipient_ids' => 'required|array|min:1|max:200',
            'recipient_ids.*' => 'required|integer|min:1|distinct',
            'expires_at' => [
                'required',
                'date',
                "after_or_equal:{$minDate}",
                "before_or_equal:{$maxDate}",
            ],
        ], [
            'book_ids.required' => 'Silakan pilih minimal satu buku pada List Buku.',
            'expires_at.required' => 'Silakan pilih tanggal berakhir akses buku.',
            'expires_at.date' => 'Format tanggal berakhir tidak valid.',
            'expires_at.after_or_equal' => 'Tanggal berakhir minimal besok (1 hari dari sekarang).',
            'expires_at.before_or_equal' => 'Tanggal berakhir maksimal 365 hari dari sekarang.',
        ]);

        $result = DB::transaction(function () use ($data, $user, $admin) {
            $now = now();
            $expiresAt = Carbon::parse($data['expires_at'])->endOfDay();

            $ids = $this->access->activeRecipients($admin ? ['pengajar', 'murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed'] : ['murid,manager_marketing,marketing_so,marketing_sc,marketing_sosmed'])
                ->whereIn('id', $data['recipient_ids'])
                ->pluck('id');

            if ($ids->count() !== count($data['recipient_ids'])) {
                throw ValidationException::withMessages([
                    'recipient_ids' => 'Ada penerima yang tidak aktif atau tidak diizinkan.',
                ]);
            }

            $added = 0;
            $renewed = 0;
            $skipped = 0;
            $durationLimited = false;

            foreach ($data['book_ids'] as $bookId) {
                $book = Book::query()
                    ->lockForUpdate()
                    ->findOrFail($bookId);

                $this->access->authorizeRead($user, $book);

                $bookExpiresAt = $expiresAt->copy();
                $parentId = null;

                if (!$admin) {
                    $parent = $this->access->grants($user)
                        ->where('a.book_id', $book->id)
                        ->whereNull('a.parent_id')
                        ->orderByRaw('CASE WHEN a.expires_at IS NULL THEN 0 ELSE 1 END')
                        ->orderByDesc('a.expires_at')
                        ->orderBy('a.id')
                        ->first(['a.id', 'a.expires_at']);

                    abort_unless($parent, 403, 'Buku belum di-assign atau masa akses sudah habis.');

                    $parentId = $parent->id;

                    if ($parent->expires_at !== null) {
                        $parentExpiry = Carbon::parse($parent->expires_at);
                        if ($bookExpiresAt->greaterThan($parentExpiry)) {
                            $bookExpiresAt = $parentExpiry;
                            $durationLimited = true;
                        }
                    }
                }

                abort_unless($bookExpiresAt->greaterThan($now), 422, 'Masa akses buku sudah habis.');

                foreach ($ids as $id) {
                    $key = [
                        'book_id' => $book->id,
                        'recipient_id' => $id,
                        'assigned_by' => $user->id,
                    ];

                    $existing = DB::table('book_assignments')
                        ->where($key)
                        ->first();

                    if ($existing) {
                        if ($existing->expires_at === null || Carbon::parse($existing->expires_at)->greaterThan($now)) {
                            $skipped++;
                            continue;
                        }

                        DB::table('book_assignments')
                            ->where('id', $existing->id)
                            ->delete();

                        $renewed++;
                    } else {
                        $added++;
                    }

                    DB::table('book_assignments')->insert(
                        $key + [
                            'parent_id' => $parentId,
                            'expires_at' => $bookExpiresAt,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                }
            }

            return [
                'added' => $added,
                'renewed' => $renewed,
                'skipped' => $skipped,
                'duration_limited' => $durationLimited,
            ];
        });

        $message =
            $result['added'] . ' assignment baru, ' .
            $result['renewed'] . ' assignment diperbarui, ' .
            $result['skipped'] . ' assignment aktif dilewati.';

        if ($result['duration_limited']) {
            $message .= ' Tanggal berakhir disesuaikan dengan masa akses buku pengajar.';
        }

        return back()->with('success', $message);
    }

    public function update(Request $request, int $assignmentId)
    {
        $user = $request->user();
        $admin = $this->access->isAdmin($user);
        abort_unless($admin || $user->role === 'pengajar', 403);

        $minDate = now()->addDay()->toDateString();
        $maxDate = now()->addDays(365)->toDateString();

        $data = $request->validate([
            'expires_at' => [
                'required',
                'date',
                "after_or_equal:{$minDate}",
                "before_or_equal:{$maxDate}",
            ],
        ], [
            'expires_at.required' => 'Silakan pilih tanggal berakhir akses buku.',
            'expires_at.date' => 'Format tanggal berakhir tidak valid.',
            'expires_at.after_or_equal' => 'Tanggal berakhir minimal besok (1 hari dari sekarang).',
            'expires_at.before_or_equal' => 'Tanggal berakhir maksimal 365 hari dari sekarang.',
        ]);

        $durationLimited = false;

        DB::transaction(function () use ($user, $admin, $assignmentId, $data, &$durationLimited) {
            $assignment = DB::table('book_assignments')
                ->where('id', $assignmentId)
                ->lockForUpdate()
                ->first();

            abort_unless($assignment, 404);
            abort_unless($admin || (int) $assignment->assigned_by === (int) $user->id, 403);

            Book::query()->lockForUpdate()->findOrFail($assignment->book_id);

            $newExpiresAt = Carbon::parse($data['expires_at'])->endOfDay();

            if (!$admin && $assignment->parent_id) {
                $parent = DB::table('book_assignments')
                    ->where('id', $assignment->parent_id)
                    ->first(['expires_at']);

                if ($parent && $parent->expires_at !== null) {
                    $parentExpiry = Carbon::parse($parent->expires_at);
                    if ($newExpiresAt->greaterThan($parentExpiry)) {
                        $newExpiresAt = $parentExpiry;
                        $durationLimited = true;
                    }
                }
            }

            abort_unless($newExpiresAt->greaterThan(now()), 422, 'Tanggal berakhir harus lebih besar dari waktu saat ini.');

            DB::table('book_assignments')
                ->where('id', $assignmentId)
                ->update([
                    'expires_at' => $newExpiresAt,
                    'updated_at' => now(),
                ]);
        });

        $message = 'Durasi akses buku berhasil diperbarui.';
        if ($durationLimited) {
            $message .= ' Tanggal berakhir disesuaikan dengan masa akses buku pengajar.';
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, int $assignmentId)
    {
        $user = $request->user();
        $admin = $this->access->isAdmin($user);
        abort_unless($admin || $user->role === 'pengajar', 403);

        DB::transaction(function () use ($user, $admin, $assignmentId) {
            $bookId = DB::table('book_assignments')->where('id', $assignmentId)->value('book_id');
            abort_unless($bookId, 404);
            Book::query()->lockForUpdate()->findOrFail($bookId);
            $assignment = DB::table('book_assignments')->where('id', $assignmentId)->first();
            abort_unless($assignment, 404);
            abort_unless($admin || (int) $assignment->assigned_by === (int) $user->id, 403);
            DB::table('book_assignments')->where('id', $assignmentId)->delete();
        });

        return back()->with('success', 'Akses buku dicabut. Assignment turunannya ikut dicabut.');
    }
}


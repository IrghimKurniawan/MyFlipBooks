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
    private const LANGUAGES = [
        'Jerman',
        'Korea',
        'Spanyol',
        'Indonesia/BIPA',
        'Rusia',
        'Mandarin',
        'Arab',
        'Prancis',
        'Italia',
        'Belanda',
        'Inggris',
        'Jepang',
    ];

    public function __construct(private BookAssignmentAccess $access) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $admin = $this->access->isAdmin($user);
        abort_unless($admin || $user->role === 'pengajar', 403);

        $bookLangColumn = Schema::hasColumn('books', 'language')
            ? 'language'
            : (Schema::hasColumn('books', 'program_language')
                ? 'program_language'
                : (Schema::hasColumn('books', 'bahasa') ? 'bahasa' : null));

        $bookColumns = $bookLangColumn
            ? ['id', 'title', DB::raw("{$bookLangColumn} as language")]
            : ['id', 'title'];

        $books = $this->access->books($user)
            ->orderBy('title')
            ->get($bookColumns);

        $recipientColumns = Schema::hasColumn('users', 'language')
            ? ['id', 'name', 'role', 'language']
            : ['id', 'name', 'role'];

        $recipients = $this->access->activeRecipients($admin ? ['pengajar', 'murid'] : ['murid'])
            ->orderBy('name')
            ->get($recipientColumns);

        $assignments = DB::table('book_assignments as a')
            ->join(
                'books as b',
                'b.id',
                '=',
                'a.book_id'
            )
            ->join(
                'users as r',
                'r.id',
                '=',
                'a.recipient_id'
            )
            ->join(
                'users as g',
                'g.id',
                '=',
                'a.assigned_by'
            )
            ->when(! $admin, function ($q) use ($user) {
                $q->where('a.assigned_by', $user->id);
            })
            ->select(
                'a.id',
                'a.parent_id',
                'a.created_at',
                'a.expires_at',
                'b.title',
                'r.name as recipient_name',
                'r.role as recipient_role',
                'g.name as grantor_name'
            )
            ->orderByDesc('a.id')
            ->paginate(15);

        $languages = self::LANGUAGES;

        return view('book-assignments.index', compact(
            'books',
            'recipients',
            'assignments',
            'admin',
            'languages'
        ));
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $admin = $this->access->isAdmin($user);

        abort_unless(
            $admin || $user->role === 'pengajar',
            403
        );

        // ============================
        // VALIDATION
        // ============================

        $minDate = now()->addDay()->toDateString();
        $maxDate = now()->addDays(365)->toDateString();

        $data = $request->validate([
            'book_id' => 'required|integer|min:1',
            'recipient_ids' => 'required|array|min:1|max:200',
            'recipient_ids.*' => 'required|integer|min:1|distinct',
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

        // ============================
        // SAVE ASSIGNMENT
        // ============================

        $result = DB::transaction(function () use ($data, $user, $admin) {
            $book = Book::query()
                ->lockForUpdate()
                ->findOrFail($data['book_id']);

            $this->access->authorizeRead(
                $user,
                $book
            );

            $now = now();

            // Berakhir pukul 23:59:59 pada tanggal yang dipilih
            $expiresAt = Carbon::parse($data['expires_at'])->endOfDay();

            $parentId = null;

            $durationLimited = false;

            // ============================
            // PENGAJAR ASSIGNMENT
            // ============================

            if (! $admin) {
                $parent = $this->access->grants($user)
                    ->where('a.book_id', $book->id)
                    ->whereNull('a.parent_id')
                    // Prioritaskan akses tanpa batas,
                    // lalu masa akses terpanjang
                    ->orderByRaw(
                        'CASE WHEN a.expires_at IS NULL THEN 0 ELSE 1 END'
                    )
                    ->orderByDesc('a.expires_at')
                    ->orderBy('a.id')
                    ->first([
                        'a.id',
                        'a.expires_at',
                    ]);

                abort_unless(
                    $parent,
                    403,
                    'Buku belum di-assign atau masa akses sudah habis.'
                );

                $parentId = $parent->id;

                // Tanggal berakhir murid tidak boleh melebihi
                // tanggal berakhir akses buku pengajar
                if ($parent->expires_at !== null) {
                    $parentExpiry = Carbon::parse(
                        $parent->expires_at
                    );

                    if ($expiresAt->greaterThan($parentExpiry)) {
                        $expiresAt = $parentExpiry;
                        $durationLimited = true;
                    }
                }
            }

            abort_unless(
                $expiresAt->greaterThan($now),
                422,
                'Masa akses buku sudah habis.'
            );

            // ============================
            // VALIDATE RECIPIENTS
            // ============================

            $ids = $this->access->activeRecipients(
                $admin
                ? ['pengajar', 'murid']
                : ['murid']
            )
                ->whereIn('id', $data['recipient_ids'])
                ->pluck('id');

            if ($ids->count() !== count($data['recipient_ids'])) {
                throw ValidationException::withMessages([
                    'recipient_ids' => 'Ada penerima yang tidak aktif atau tidak diizinkan.',
                ]);
            }

            // ============================
            // INSERT ASSIGNMENTS
            // ============================

            $added = 0;
            $renewed = 0;
            $skipped = 0;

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
                    // Assignment masih berlaku,
                    // tidak dibuat duplikat
                    if (
                        $existing->expires_at === null
                        || Carbon::parse($existing->expires_at)
                            ->greaterThan($now)
                    ) {
                        $skipped++;

                        continue;
                    }

                    // Assignment lama sudah expired.
                    // Hapus sebelum membuat assignment baru.
                    // Assignment turunan lama ikut terhapus.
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
                        'expires_at' => $expiresAt,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }

            return [
                'added' => $added,
                'renewed' => $renewed,
                'skipped' => $skipped,
                'duration_limited' => $durationLimited,
            ];
        });

        // ============================
        // SUCCESS MESSAGE
        // ============================

        $message =
            $result['added'].' assignment baru, '.
            $result['renewed'].' assignment diperbarui, '.
            $result['skipped'].' assignment aktif dilewati.';

        if ($result['duration_limited']) {
            $message .= ' Tanggal berakhir disesuaikan dengan masa akses buku pengajar.';
        }

        return back()->with(
            'success',
            $message
        );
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
            // The self-referencing FK removes grants derived from this grant.
            DB::table('book_assignments')->where('id', $assignmentId)->delete();
        });

        return back()->with('success', 'Akses buku dicabut. Assignment turunannya ikut dicabut.');
    }
}
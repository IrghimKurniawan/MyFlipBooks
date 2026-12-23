<?php

namespace App\Http\Controllers;

use App\Services\BookAssignmentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class BookAccessCodeController extends Controller
{
    public function __construct(private BookAssignmentAccess $access) {}

    private function authorizeManager($user): void
    {
        abort_unless(
            $user && ($this->access->isAdmin($user) || $user->role === 'princecpp'),
            403
        );
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $this->authorizeManager($user);

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        [$bookFolderColumn, $folderMap] = $this->resolveFolders();

        $bookColumns = ['id', 'title'];
        if ($bookFolderColumn) {
            $bookColumns[] = DB::raw("{$bookFolderColumn} as folder_id");
        }

        $books = DB::table('books')
            ->orderBy('title')
            ->get($bookColumns)
            ->map(function ($book) use ($folderMap) {
                $fId = isset($book->folder_id) && $book->folder_id !== null ? (int) $book->folder_id : null;
                $book->folder_name = ($fId && $folderMap->has($fId))
                    ? (string) $folderMap->get($fId)->name
                    : 'Tanpa Folder';

                return $book;
            });

        $folderBookCounts = [];
        if ($bookFolderColumn) {
            $folderBookCounts = DB::table('books')
                ->whereNotNull($bookFolderColumn)
                ->select($bookFolderColumn.' as fid', DB::raw('COUNT(*) as total'))
                ->groupBy($bookFolderColumn)
                ->pluck('total', 'fid')
                ->all();
        }

        $folderOptions = $folderMap->values()->map(function ($f) use ($folderBookCounts) {
            return [
                'id' => (int) $f->id,
                'name' => (string) $f->name,
                'book_count' => (int) ($folderBookCounts[$f->id] ?? 0),
            ];
        })->all();

        // Statistik ringkas
        $now = now();
        $totalCodes = DB::table('book_access_codes')->count();
        $totalRedemptions = DB::table('book_access_code_redemptions')->count();
        // Hanya hitung kode yang masih aktif, belum habis, belum kedaluwarsa, dan belum terikat pengiriman
        $readyCodes = DB::table('book_access_codes')
            ->whereNull('cpp_shipment_id')
            ->where('is_active', true)
            ->whereColumn('used_count', '<', 'max_uses')
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('access_expires_at')->orWhere('access_expires_at', '>', $now);
            })
            ->count();

        // Query list kode beserta info pengiriman yang terhubung
        $query = DB::table('book_access_codes as c')
            ->leftJoin('users as u', 'u.id', '=', 'c.created_by')
            ->leftJoin('cpp_shipments as s', 's.id', '=', 'c.cpp_shipment_id')
            ->leftJoin('users as su', 'su.id', '=', 's.student_id')
            ->select(
                'c.*',
                'u.name as creator_name',
                's.shipment_code',
                's.status as shipment_status',
                's.access_code_slip_printed_at as shipment_slip_printed_at',
                's.access_code_packed_at as shipment_packed_at',
                'su.name as shipment_student_name'
            );

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('c.code', 'like', $like)
                    ->orWhere('c.label', 'like', $like)
                    ->orWhere('s.shipment_code', 'like', $like)
                    ->orWhere('su.name', 'like', $like);
            });
        }

        if ($status === 'active') {
            $query->where('c.is_active', true)
                ->whereColumn('c.used_count', '<', 'c.max_uses')
                ->where(function ($q) use ($now) {
                    $q->whereNull('c.expires_at')->orWhere('c.expires_at', '>', $now);
                })
                ->where(function ($q) use ($now) {
                    $q->whereNull('c.access_expires_at')->orWhere('c.access_expires_at', '>', $now);
                });
        } elseif ($status === 'used') {
            $query->whereColumn('c.used_count', '>=', 'c.max_uses');
        } elseif ($status === 'expired') {
            $query->where(function ($q) use ($now) {
                $q->where(function ($sub) use ($now) {
                    $sub->whereNotNull('c.expires_at')->where('c.expires_at', '<=', $now);
                })->orWhere(function ($sub) use ($now) {
                    $sub->whereNotNull('c.access_expires_at')->where('c.access_expires_at', '<=', $now);
                });
            });
        } elseif ($status === 'inactive') {
            $query->where('c.is_active', false);
        } elseif ($status === 'linked') {
            $query->whereNotNull('c.cpp_shipment_id');
        } elseif ($status === 'unlinked') {
            $query->whereNull('c.cpp_shipment_id');
        }

        $codes = $query->orderByDesc('c.id')->paginate(20)->withQueryString();
        $codeIds = $codes->pluck('id')->all();

        $itemsByCode = collect();
        $redemptionsByCode = collect();

        if (! empty($codeIds)) {
            $itemsByCode = DB::table('book_access_code_items as i')
                ->join('books as b', 'b.id', '=', 'i.book_id')
                ->whereIn('i.access_code_id', $codeIds)
                ->select('i.access_code_id', 'b.id as book_id', 'b.title')
                ->orderBy('b.title')
                ->get()
                ->groupBy('access_code_id');

            $redemptionsByCode = DB::table('book_access_code_redemptions as r')
                ->join('users as u', 'u.id', '=', 'r.user_id')
                ->whereIn('r.access_code_id', $codeIds)
                ->select('r.access_code_id', 'r.books_granted', 'r.redeemed_at', 'u.name', 'u.email')
                ->orderByDesc('r.redeemed_at')
                ->get()
                ->groupBy('access_code_id');
        }

        return view('book-access-codes.index', compact(
            'codes',
            'books',
            'folderOptions',
            'folderMap',
            'itemsByCode',
            'redemptionsByCode',
            'search',
            'status',
            'totalCodes',
            'readyCodes',
            'totalRedemptions'
        ));
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $this->authorizeManager($user);

        $todayWib = Carbon::today('Asia/Jakarta')->toDateString();

        $data = $request->validate([
            'scope_type' => 'required|in:books,folder',
            'book_ids' => 'required_if:scope_type,books|array',
            'book_ids.*' => 'integer|exists:books,id|distinct',
            'folder_id' => 'required_if:scope_type,folder|nullable|integer',
            'quantity' => 'required|integer|min:1|max:100',
            'max_uses' => 'required|integer|min:1|max:1000',
            'access_expires_at' => "nullable|date|after_or_equal:{$todayWib}",
            'expires_at' => "nullable|date|after_or_equal:{$todayWib}",
            'label' => 'nullable|string|max:150',
        ], [
            'book_ids.required_if' => 'Pilih minimal satu buku.',
            'folder_id.required_if' => 'Pilih folder buku.',
            'quantity.max' => 'Sekali generate maksimal 100 kode.',
            'access_expires_at.after_or_equal' => 'Tanggal aktif akses buku minimal hari ini.',
            'expires_at.after_or_equal' => 'Batas klaim kode minimal hari ini.',
        ]);

        $appTz = config('app.timezone', 'UTC');

        $expiresAt = ! empty($data['expires_at'])
            ? Carbon::parse($data['expires_at'], 'Asia/Jakarta')->endOfDay()->setTimezone($appTz)
            : null;

        $accessExpiresAt = ! empty($data['access_expires_at'])
            ? Carbon::parse($data['access_expires_at'], 'Asia/Jakarta')->endOfDay()->setTimezone($appTz)
            : null;

        if ($expiresAt && $accessExpiresAt && $accessExpiresAt->lessThan($expiresAt)) {
            throw ValidationException::withMessages([
                'access_expires_at' => 'Tanggal aktif akses buku tidak boleh lebih awal dari batas klaim kode.',
            ]);
        }

        [$bookFolderColumn, $folderMap] = $this->resolveFolders();
        $scopeLabel = '';

        if ($data['scope_type'] === 'folder') {
            $fid = (int) $data['folder_id'];
            if (! $bookFolderColumn || ! $folderMap->has($fid)) {
                throw ValidationException::withMessages([
                    'folder_id' => 'Folder tidak ditemukan.',
                ]);
            }

            $folderBookCount = DB::table('books')->where($bookFolderColumn, $fid)->count();
            if ($folderBookCount === 0) {
                throw ValidationException::withMessages([
                    'folder_id' => 'Folder ini belum berisi buku.',
                ]);
            }

            $scopeLabel = 'Folder: '.$folderMap->get($fid)->name." ({$folderBookCount} buku)";
        } else {
            $bookIds = array_values(array_unique(array_map('intval', $data['book_ids'] ?? [])));
            if (empty($bookIds)) {
                throw ValidationException::withMessages([
                    'book_ids' => 'Pilih minimal satu buku.',
                ]);
            }

            $titles = DB::table('books')->whereIn('id', $bookIds)->pluck('title')->all();
            $scopeLabel = count($titles) === 1 ? $titles[0] : count($titles).' buku pilihan';
        }

        $label = trim((string) ($data['label'] ?? '')) ?: null;

        $generatedCodes = DB::transaction(function () use ($data, $user, $expiresAt, $accessExpiresAt, $label) {
            $now = now();
            $created = [];

            for ($i = 0; $i < (int) $data['quantity']; $i++) {
                $codeStr = $this->generateUniqueCode();

                $codeId = DB::table('book_access_codes')->insertGetId([
                    'code' => $codeStr,
                    'label' => $label,
                    'cpp_shipment_id' => null,
                    'folder_id' => $data['scope_type'] === 'folder' ? (int) $data['folder_id'] : null,
                    'access_days' => null,
                    'access_expires_at' => $accessExpiresAt,
                    'max_uses' => (int) $data['max_uses'],
                    'used_count' => 0,
                    'expires_at' => $expiresAt,
                    'is_active' => true,
                    'created_by' => $user->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                if ($data['scope_type'] === 'books') {
                    $rows = [];
                    foreach (array_unique(array_map('intval', $data['book_ids'])) as $bookId) {
                        $rows[] = [
                            'access_code_id' => $codeId,
                            'book_id' => $bookId,
                        ];
                    }
                    DB::table('book_access_code_items')->insert($rows);
                }

                $created[] = $codeStr;
            }

            return $created;
        });

        return redirect()
            ->route('book-access-codes.index')
            ->with('success', count($generatedCodes).' kode akses buku berhasil dibuat.')
            ->with('generated_codes', [
                'codes' => $generatedCodes,
                'scope' => $scopeLabel,
                'label' => $label,
                'access_expires_at' => $accessExpiresAt
                    ? $accessExpiresAt->copy()->timezone('Asia/Jakarta')->format('d M Y')
                    : null,
                'expires_at' => $expiresAt
                    ? $expiresAt->copy()->timezone('Asia/Jakarta')->format('d M Y')
                    : null,
            ]);
    }

    public function toggle(Request $request, int $codeId)
    {
        $this->authorizeManager($request->user());

        $code = DB::table('book_access_codes')->where('id', $codeId)->first();
        abort_unless($code, 404);

        DB::table('book_access_codes')
            ->where('id', $codeId)
            ->update([
                'is_active' => ! $code->is_active,
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Status kode '.$code->code.' diperbarui.');
    }

    public function destroy(Request $request, int $codeId)
    {
        $this->authorizeManager($request->user());

        $code = DB::table('book_access_codes')->where('id', $codeId)->first();
        abort_unless($code, 404);

        if ($code->cpp_shipment_id !== null) {
            $shipmentCode = DB::table('cpp_shipments')
                ->where('id', $code->cpp_shipment_id)
                ->value('shipment_code');
            $shipmentLabel = $shipmentCode ?: '#'.$code->cpp_shipment_id;

            return back()->withErrors([
                'code' => "Kode {$code->code} sedang terhubung ke pengiriman {$shipmentLabel}. Hapus pengiriman tersebut terlebih dahulu jika ingin menghapus kode ini.",
            ]);
        }

        DB::table('book_access_codes')->where('id', $codeId)->delete();

        return back()->with('success', 'Kode akses berhasil dihapus. Akses buku yang sudah telanjur diklaim tetap aktif.');
    }

    public function redeem(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->role === 'murid', 403);
        abort_unless($user->hasActiveAccess(), 403);

        $raw = (string) $request->input('code', '');
        $normalized = strtoupper((string) preg_replace('/\s+/', '', trim($raw)));
        $request->merge(['code' => $normalized]);

        $request->validate([
            'code' => 'required|string|min:4|max:40',
        ], [
            'code.required' => 'Masukkan kode akses buku terlebih dahulu.',
            'code.min' => 'Format kode tidak valid.',
        ]);

        [$bookFolderColumn] = $this->resolveFolders();

        $result = DB::transaction(function () use ($normalized, $user, $bookFolderColumn) {
            $now = now();

            $code = DB::table('book_access_codes')
                ->where('code', $normalized)
                ->lockForUpdate()
                ->first();

            if (! $code) {
                throw ValidationException::withMessages([
                    'code' => 'Kode akses tidak ditemukan. Periksa kembali penulisan kode.',
                ]);
            }

            if (! $code->is_active) {
                throw ValidationException::withMessages([
                    'code' => 'Kode akses ini sedang dinonaktifkan.',
                ]);
            }

            if ($code->expires_at && Carbon::parse($code->expires_at)->lessThanOrEqualTo($now)) {
                throw ValidationException::withMessages([
                    'code' => 'Masa berlaku klaim kode ini sudah berakhir.',
                ]);
            }

            if ($code->access_expires_at && Carbon::parse($code->access_expires_at)->lessThanOrEqualTo($now)) {
                throw ValidationException::withMessages([
                    'code' => 'Masa aktif akses buku pada kode ini sudah berakhir.',
                ]);
            }

            $alreadyRedeemed = DB::table('book_access_code_redemptions')
                ->where('access_code_id', $code->id)
                ->where('user_id', $user->id)
                ->exists();

            if ($alreadyRedeemed) {
                throw ValidationException::withMessages([
                    'code' => 'Kamu sudah pernah mengklaim kode ini sebelumnya.',
                ]);
            }

            if ((int) $code->used_count >= (int) $code->max_uses) {
                throw ValidationException::withMessages([
                    'code' => 'Kuota pemakaian kode ini sudah habis.',
                ]);
            }

            $itemBookIds = DB::table('book_access_code_items')
                ->where('access_code_id', $code->id)
                ->pluck('book_id')
                ->all();

            $folderBookIds = [];
            if ($code->folder_id && $bookFolderColumn) {
                $folderBookIds = DB::table('books')
                    ->where($bookFolderColumn, $code->folder_id)
                    ->pluck('id')
                    ->all();
            }

            $targetBookIds = collect(array_merge($itemBookIds, $folderBookIds))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            if (empty($targetBookIds)) {
                throw ValidationException::withMessages([
                    'code' => 'Kode ini belum terhubung ke buku yang tersedia. Hubungi admin.',
                ]);
            }

            $validBooks = DB::table('books')
                ->whereIn('id', $targetBookIds)
                ->get(['id', 'title']);

            if ($validBooks->isEmpty()) {
                throw ValidationException::withMessages([
                    'code' => 'Buku pada kode ini sudah tidak tersedia.',
                ]);
            }

            if ($code->access_expires_at) {
                $newExpiresAt = Carbon::parse($code->access_expires_at);
            } elseif ($code->access_days) {
                $newExpiresAt = $now->copy()->addDays((int) $code->access_days)->endOfDay();
            } else {
                $newExpiresAt = null;
            }

            $added = 0;
            $extended = 0;
            $skipped = 0;

            foreach ($validBooks as $book) {
                $key = [
                    'book_id' => $book->id,
                    'recipient_id' => $user->id,
                    'assigned_by' => $code->created_by,
                ];

                $existing = DB::table('book_assignments')
                    ->where($key)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $existingExpiry = $existing->expires_at ? Carbon::parse($existing->expires_at) : null;
                    $isActiveExisting = $existingExpiry === null || $existingExpiry->greaterThan($now);

                    if ($isActiveExisting) {
                        if ($existingExpiry === null) {
                            $skipped++;

                            continue;
                        }

                        if ($newExpiresAt === null || $newExpiresAt->greaterThan($existingExpiry)) {
                            DB::table('book_assignments')
                                ->where('id', $existing->id)
                                ->update([
                                    'parent_id' => null,
                                    'expires_at' => $newExpiresAt,
                                    'updated_at' => $now,
                                ]);
                            $extended++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        DB::table('book_assignments')
                            ->where('id', $existing->id)
                            ->update([
                                'parent_id' => null,
                                'expires_at' => $newExpiresAt,
                                'updated_at' => $now,
                            ]);
                        $added++;
                    }
                } else {
                    DB::table('book_assignments')->insert($key + [
                        'parent_id' => null,
                        'expires_at' => $newExpiresAt,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $added++;
                }
            }

            DB::table('book_access_codes')
                ->where('id', $code->id)
                ->increment('used_count', 1, ['updated_at' => $now]);

            DB::table('book_access_code_redemptions')->insert([
                'access_code_id' => $code->id,
                'user_id' => $user->id,
                'books_granted' => $validBooks->count(),
                'redeemed_at' => $now,
            ]);

            return [
                'count' => $validBooks->count(),
                'added' => $added,
                'extended' => $extended,
                'skipped' => $skipped,
                'titles' => $validBooks->pluck('title')->take(3)->all(),
            ];
        });

        $summary = count($result['titles']) === 1
            ? '"'.$result['titles'][0].'"'
            : $result['count'].' buku';

        return redirect()
            ->route('learning.books.index')
            ->with('success', "Berhasil mengklaim kode! Akses {$summary} sudah aktif di daftar bukumu.");
    }

    private function generateUniqueCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 25; $attempt++) {
            $part1 = '';
            $part2 = '';
            for ($i = 0; $i < 4; $i++) {
                $part1 .= $alphabet[random_int(0, $maxIndex)];
                $part2 .= $alphabet[random_int(0, $maxIndex)];
            }
            $candidate = "KL-{$part1}-{$part2}";

            if (! DB::table('book_access_codes')->where('code', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Gagal membuat kode unik. Silakan coba lagi.');
    }

    private function resolveFolders(): array
    {
        $bookFolderColumn = Schema::hasColumn('books', 'folder_id')
            ? 'folder_id'
            : (Schema::hasColumn('books', 'book_folder_id') ? 'book_folder_id' : null);

        $folderMap = collect();
        if (Schema::hasTable('folders')) {
            $folderNameColumn = Schema::hasColumn('folders', 'name')
                ? 'name'
                : (Schema::hasColumn('folders', 'title') ? 'title' : null);

            if ($folderNameColumn) {
                $folderMap = DB::table('folders')
                    ->select('id', DB::raw("{$folderNameColumn} as name"))
                    ->orderBy('name')
                    ->get()
                    ->keyBy('id');
            }
        }

        return [$bookFolderColumn, $folderMap];
    }
}

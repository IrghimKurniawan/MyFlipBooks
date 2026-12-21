<?php

namespace App\Http\Controllers\Cpp;

use App\Http\Controllers\Controller;
use App\Models\CppBookStock;
use App\Models\CppShipment;
use App\Models\User;
use App\Services\CppActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CppShipmentController extends Controller
{
    public const COURIERS = [
        'Lion Parcel',
        'Gojek',
        'Tim GA',
    ];

    public const BRANCHES = [
        'Pajajaran',
        'Sholeh Iskandar',
        'Pondok Indah',
        'Fatmawati',
        'Taman Palem',
        'Kelapa Gading',
        'Riau Bandung',
        'Paskal Bandung',
        'Online',
    ];

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $status = trim((string) $request->input('status', ''));
        $branch = trim((string) $request->input('branch', ''));

        // Ringkasan 4 kartu status berdasarkan data pengiriman
        $statusCounts = CppShipment::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalStudents = User::where('role', 'murid')->count();

        $summary = [
            'pending' => (int) ($statusCounts[CppShipment::STATUS_PENDING] ?? 0),
            'packing' => (int) ($statusCounts[CppShipment::STATUS_PACKING] ?? 0),
            'shipping' => (int) ($statusCounts[CppShipment::STATUS_SHIPPING] ?? 0),
            'delivered' => (int) ($statusCounts[CppShipment::STATUS_DELIVERED] ?? 0),
            'total_all' => (int) $statusCounts->sum(),
            'total_students' => $totalStudents,
        ];

        // Query utama: list semua peserta (role = murid)
        $query = User::query()
            ->where('role', 'murid')
            ->select(['id', 'name', 'email', 'language']);

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('language', 'like', $like)
                    ->orWhereExists(function ($sub) use ($like) {
                        $sub->selectRaw('1')
                            ->from('cpp_shipments')
                            ->whereColumn('cpp_shipments.student_id', 'users.id')
                            ->where(function ($sq) use ($like) {
                                $sq->where('cpp_shipments.shipment_code', 'like', $like)
                                    ->orWhere('cpp_shipments.branch', 'like', $like)
                                    ->orWhere('cpp_shipments.tracking_number', 'like', $like)
                                    ->orWhere('cpp_shipments.courier', 'like', $like)
                                    ->orWhere('cpp_shipments.recipient_phone', 'like', $like)
                                    ->orWhereExists(function ($itemSub) use ($like) {
                                        $itemSub->selectRaw('1')
                                            ->from('cpp_shipment_items')
                                            ->whereColumn('cpp_shipment_items.cpp_shipment_id', 'cpp_shipments.id')
                                            ->where(function ($iq) use ($like) {
                                                $iq->where('cpp_shipment_items.book_name', 'like', $like)
                                                    ->orWhere('cpp_shipment_items.isbn', 'like', $like);
                                            });
                                    });
                            });
                    });
            });
        }

        $hasValidStatus = $status !== '' && array_key_exists($status, CppShipment::STATUSES);
        $hasValidBranch = $branch !== '' && in_array($branch, self::BRANCHES, true);

        if ($status === 'none') {
            if ($hasValidBranch) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereNotExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('cpp_shipments')
                        ->whereColumn('cpp_shipments.student_id', 'users.id');
                });
            }
        } elseif ($branch === 'none') {
            if ($hasValidStatus) {
                $query->whereExists(function ($sub) use ($status) {
                    $sub->selectRaw('1')
                        ->from('cpp_shipments')
                        ->whereColumn('cpp_shipments.student_id', 'users.id')
                        ->where('cpp_shipments.status', $status)
                        ->where(function ($bq) {
                            $bq->whereNull('cpp_shipments.branch')
                                ->orWhere('cpp_shipments.branch', '');
                        });
                });
            } else {
                $query->whereNotExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('cpp_shipments')
                        ->whereColumn('cpp_shipments.student_id', 'users.id')
                        ->whereNotNull('cpp_shipments.branch')
                        ->where('cpp_shipments.branch', '!=', '');
                });
            }
        } elseif ($hasValidStatus || $hasValidBranch) {
            $query->whereExists(function ($sub) use ($hasValidStatus, $status, $hasValidBranch, $branch) {
                $sub->selectRaw('1')
                    ->from('cpp_shipments')
                    ->whereColumn('cpp_shipments.student_id', 'users.id');

                if ($hasValidStatus) {
                    $sub->where('cpp_shipments.status', $status);
                }
                if ($hasValidBranch) {
                    $sub->where('cpp_shipments.branch', $branch);
                }
            });
        }

        $students = $query
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $studentIds = $students->getCollection()->pluck('id')->all();

        $shipmentsByStudent = $studentIds === []
            ? collect()
            : CppShipment::with('items')
                ->whereIn('student_id', $studentIds)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->groupBy('student_id');

        $statuses = CppShipment::STATUSES;
        $branches = self::BRANCHES;

        return view('princecpp.shipments.index', compact(
            'students',
            'shipmentsByStudent',
            'search',
            'status',
            'branch',
            'statuses',
            'branches',
            'summary'
        ));
    }

    public function create(Request $request)
    {
        $prefillStudentId = $request->integer('student_id') ?: null;
        if ($prefillStudentId && ! User::where('role', 'murid')->whereKey($prefillStudentId)->exists()) {
            $prefillStudentId = null;
        }

        $lastShipment = null;
        if ($prefillStudentId) {
            $lastShipment = CppShipment::where('student_id', $prefillStudentId)
                ->orderByDesc('id')
                ->first();
        }

        // Nanti jika users.branch sudah tersedia di pendaftaran akun,
        // ubah jadi: $selectedUser?->branch ?? $lastShipment?->branch
        $shipment = new CppShipment([
            'student_id' => $prefillStudentId,
            'branch' => $lastShipment?->branch,
            'status' => CppShipment::STATUS_PENDING,
            'recipient_phone' => $lastShipment?->recipient_phone,
            'shipping_address' => $lastShipment?->shipping_address,
            'shipped_at' => now('Asia/Jakarta')->toDateString(),
        ]);

        $students = User::where('role', 'murid')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'language']);

        $stocks = CppBookStock::orderBy('book_name')
            ->get(['id', 'isbn', 'book_name', 'type', 'ending_stock']);

        $allocatedByStock = [];
        $statuses = CppShipment::STATUSES;
        $couriers = self::COURIERS;
        $branches = self::BRANCHES;

        return view('princecpp.shipments.form', compact(
            'shipment',
            'students',
            'stocks',
            'allocatedByStock',
            'statuses',
            'couriers',
            'branches'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateShipment($request->all());
        $mergedItems = $this->mergeItemsByStock($validated['items']);
        $newStatus = $validated['status'];
        $shouldDeduct = CppShipment::shouldDeductStock($newStatus);

        $today = now('Asia/Jakarta')->toDateString();
        $shippedAt = $today;
        $deliveredAt = $validated['delivered_at'] ?: ($newStatus === CppShipment::STATUS_DELIVERED ? $today : null);

        DB::transaction(function () use ($request, $validated, $mergedItems, $newStatus, $shouldDeduct, $shippedAt, $deliveredAt) {
            $stockIds = array_keys($mergedItems);
            sort($stockIds);

            $lockedStocks = CppBookStock::whereIn('id', $stockIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($mergedItems as $stockId => $qty) {
                $stock = $lockedStocks->get($stockId);
                if (! $stock) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu buku yang dipilih sudah tidak tersedia di Stok Buku.',
                    ]);
                }

                if ($shouldDeduct && (int) $stock->ending_stock < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok \"{$stock->book_name}\" tidak mencukupi (tersisa {$stock->ending_stock} unit, dibutuhkan {$qty} unit).",
                    ]);
                }
            }

            $shipment = CppShipment::create([
                'shipment_code' => $this->generateShipmentCode(),
                'student_id' => $validated['student_id'],
                'branch' => $validated['branch'] ?: null,
                'status' => $newStatus,
                'stock_deducted' => $shouldDeduct,
                'courier' => $validated['courier'] ?: null,
                'tracking_number' => $validated['tracking_number'] ?: null,
                'recipient_phone' => $validated['recipient_phone'] ?: null,
                'shipping_address' => $validated['shipping_address'] ?: null,
                'shipped_at' => $shippedAt,
                'delivered_at' => $deliveredAt,
                'notes' => $validated['notes'] ?: null,
                'created_by' => $request->user()?->id,
            ]);

            foreach ($mergedItems as $stockId => $qty) {
                $stock = $lockedStocks->get($stockId);

                if ($shouldDeduct) {
                    CppActivityLogger::save($stock, [
                        'stock_out' => (int) $stock->stock_out + $qty,
                    ]);
                }

                $shipment->items()->create([
                    'cpp_book_stock_id' => $stock->id,
                    'isbn' => $stock->isbn,
                    'book_name' => $stock->book_name,
                    'qty' => $qty,
                    'deducted_qty' => $shouldDeduct ? $qty : 0,
                ]);
            }
        });

        $note = $shouldDeduct
            ? ' Stok keluar pada Stok Buku otomatis diperbarui.'
            : ' Belum memotong stok keluar karena status masih Pending.';

        return redirect()->route('princecpp.shipments.index')
            ->with('success', 'Data pengiriman berhasil ditambahkan.'.$note);
    }

    public function edit(CppShipment $shipment)
    {
        $shipment->load(['student', 'items']);

        $students = User::withTrashed()
            ->where('role', 'murid')
            ->where(function ($q) use ($shipment) {
                $q->whereNull('deleted_at')
                    ->orWhere('id', $shipment->student_id);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'language', 'deleted_at']);

        $stocks = CppBookStock::orderBy('book_name')
            ->get(['id', 'isbn', 'book_name', 'type', 'ending_stock']);

        $allocatedByStock = [];
        foreach ($shipment->items as $item) {
            if ($item->cpp_book_stock_id && $item->deducted_qty > 0) {
                $allocatedByStock[$item->cpp_book_stock_id] =
                    ($allocatedByStock[$item->cpp_book_stock_id] ?? 0) + (int) $item->deducted_qty;
            }
        }

        $statuses = CppShipment::STATUSES;
        $couriers = self::COURIERS;
        $branches = self::BRANCHES;

        return view('princecpp.shipments.form', compact(
            'shipment',
            'students',
            'stocks',
            'allocatedByStock',
            'statuses',
            'couriers',
            'branches'
        ));
    }

    public function update(Request $request, CppShipment $shipment)
    {
        $validated = $this->validateShipment($request->all(), $shipment);
        $mergedItems = $this->mergeItemsByStock($validated['items']);
        $newStatus = $validated['status'];
        $shouldDeduct = CppShipment::shouldDeductStock($newStatus);

        DB::transaction(function () use ($shipment, $validated, $mergedItems, $newStatus, $shouldDeduct) {
            $lockedShipment = CppShipment::whereKey($shipment->id)
                ->lockForUpdate()
                ->with('items')
                ->firstOrFail();

            $oldMap = [];
            foreach ($lockedShipment->items as $item) {
                if ($item->cpp_book_stock_id && $item->deducted_qty > 0) {
                    $oldMap[$item->cpp_book_stock_id] =
                        ($oldMap[$item->cpp_book_stock_id] ?? 0) + (int) $item->deducted_qty;
                }
            }

            $newMap = [];
            foreach ($mergedItems as $stockId => $qty) {
                $newMap[$stockId] = $shouldDeduct ? $qty : 0;
            }

            $allStockIds = array_unique(array_merge(array_keys($oldMap), array_keys($mergedItems)));
            sort($allStockIds);

            $lockedStocks = CppBookStock::whereIn('id', $allStockIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach (array_keys($mergedItems) as $stockId) {
                if (! $lockedStocks->has($stockId)) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu buku yang dipilih sudah tidak tersedia di Stok Buku.',
                    ]);
                }
            }

            foreach ($allStockIds as $stockId) {
                $stock = $lockedStocks->get($stockId);
                if (! $stock) {
                    continue;
                }

                $delta = ($newMap[$stockId] ?? 0) - ($oldMap[$stockId] ?? 0);
                if ($delta > 0 && (int) $stock->ending_stock < $delta) {
                    $maxAllowed = (int) $stock->ending_stock + ($oldMap[$stockId] ?? 0);
                    throw ValidationException::withMessages([
                        'items' => "Stok \"{$stock->book_name}\" tidak mencukupi (maksimal {$maxAllowed} unit untuk pengiriman ini, diminta {$newMap[$stockId]} unit).",
                    ]);
                }
            }

            foreach ($allStockIds as $stockId) {
                $stock = $lockedStocks->get($stockId);
                if (! $stock) {
                    continue;
                }

                $delta = ($newMap[$stockId] ?? 0) - ($oldMap[$stockId] ?? 0);
                if ($delta === 0) {
                    continue;
                }

                $nextOut = max(0, (int) $stock->stock_out + $delta);
                CppActivityLogger::save($stock, ['stock_out' => $nextOut]);
            }

            $today = now('Asia/Jakarta')->toDateString();
            // Tanggal kirim otomatis: pertahankan yang sudah tercatat, atau isi hari ini jika masih kosong
            $shippedAt = $lockedShipment->shipped_at?->toDateString() ?: $today;
            $deliveredAt = $validated['delivered_at'];

            if ($newStatus === CppShipment::STATUS_DELIVERED) {
                $deliveredAt = $deliveredAt ?: $today;
            } else {
                $deliveredAt = null;
            }

            $lockedShipment->update([
                'student_id' => $validated['student_id'],
                'branch' => $validated['branch'] ?: null,
                'status' => $newStatus,
                'stock_deducted' => $shouldDeduct,
                'courier' => $validated['courier'] ?: null,
                'tracking_number' => $validated['tracking_number'] ?: null,
                'recipient_phone' => $validated['recipient_phone'] ?: null,
                'shipping_address' => $validated['shipping_address'] ?: null,
                'shipped_at' => $shippedAt,
                'delivered_at' => $deliveredAt,
                'notes' => $validated['notes'] ?: null,
            ]);

            $lockedShipment->items()->delete();

            foreach ($mergedItems as $stockId => $qty) {
                $stock = $lockedStocks->get($stockId);
                $lockedShipment->items()->create([
                    'cpp_book_stock_id' => $stock->id,
                    'isbn' => $stock->isbn,
                    'book_name' => $stock->book_name,
                    'qty' => $qty,
                    'deducted_qty' => $shouldDeduct ? $qty : 0,
                ]);
            }
        });

        return redirect()->route('princecpp.shipments.index')
            ->with('success', 'Data pengiriman berhasil diperbarui dan stok keluar telah disinkronkan.');
    }

    public function updateStatus(Request $request, CppShipment $shipment)
    {
        $validator = Validator::make($request->all(), [
            'status' => ['required', Rule::in(array_keys(CppShipment::STATUSES))],
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            return back()->withErrors($validator);
        }

        $newStatus = $validator->validated()['status'];
        $shouldDeduct = CppShipment::shouldDeductStock($newStatus);

        try {
            $result = DB::transaction(function () use ($shipment, $newStatus, $shouldDeduct) {
                $lockedShipment = CppShipment::whereKey($shipment->id)
                    ->lockForUpdate()
                    ->with('items')
                    ->firstOrFail();

                $stockIds = $lockedShipment->items
                    ->pluck('cpp_book_stock_id')
                    ->filter()
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $lockedStocks = CppBookStock::whereIn('id', $stockIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $deltaMap = [];
                foreach ($lockedShipment->items as $item) {
                    $targetDeduct = $shouldDeduct ? (int) $item->qty : 0;
                    $delta = $targetDeduct - (int) $item->deducted_qty;

                    if ($delta === 0) {
                        continue;
                    }

                    if (! $item->cpp_book_stock_id || ! $lockedStocks->has($item->cpp_book_stock_id)) {
                        if ($delta > 0) {
                            throw ValidationException::withMessages([
                                'status' => "Buku \"{$item->book_name}\" sudah dihapus dari Stok Buku. Edit pengiriman terlebih dahulu.",
                            ]);
                        }

                        continue;
                    }

                    $deltaMap[$item->cpp_book_stock_id] =
                        ($deltaMap[$item->cpp_book_stock_id] ?? 0) + $delta;
                }

                foreach ($deltaMap as $stockId => $delta) {
                    if ($delta <= 0) {
                        continue;
                    }

                    $stock = $lockedStocks->get($stockId);
                    if ((int) $stock->ending_stock < $delta) {
                        throw ValidationException::withMessages([
                            'status' => "Stok \"{$stock->book_name}\" tidak mencukupi (tersisa {$stock->ending_stock} unit, dibutuhkan {$delta} unit).",
                        ]);
                    }
                }

                foreach ($deltaMap as $stockId => $delta) {
                    $stock = $lockedStocks->get($stockId);
                    $nextOut = max(0, (int) $stock->stock_out + $delta);
                    CppActivityLogger::save($stock, ['stock_out' => $nextOut]);
                }

                foreach ($lockedShipment->items as $item) {
                    $targetDeduct = ($shouldDeduct && $item->cpp_book_stock_id && $lockedStocks->has($item->cpp_book_stock_id))
                        ? (int) $item->qty
                        : 0;

                    if ((int) $item->deducted_qty !== $targetDeduct) {
                        $item->update(['deducted_qty' => $targetDeduct]);
                    }
                }

                $today = now('Asia/Jakarta')->toDateString();
                $shippedAt = $lockedShipment->shipped_at?->toDateString() ?: $today;
                $deliveredAt = $lockedShipment->delivered_at?->toDateString();

                if ($newStatus === CppShipment::STATUS_DELIVERED) {
                    $deliveredAt = $deliveredAt ?: $today;
                } else {
                    $deliveredAt = null;
                }

                $lockedShipment->update([
                    'status' => $newStatus,
                    'stock_deducted' => $shouldDeduct,
                    'shipped_at' => $shippedAt,
                    'delivered_at' => $deliveredAt,
                ]);

                $statusCounts = CppShipment::query()
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status');

                return [
                    'shipment' => $lockedShipment->fresh(),
                    'summary' => [
                        'pending' => (int) ($statusCounts[CppShipment::STATUS_PENDING] ?? 0),
                        'packing' => (int) ($statusCounts[CppShipment::STATUS_PACKING] ?? 0),
                        'shipping' => (int) ($statusCounts[CppShipment::STATUS_SHIPPING] ?? 0),
                        'delivered' => (int) ($statusCounts[CppShipment::STATUS_DELIVERED] ?? 0),
                    ],
                ];
            });
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Gagal memperbarui status pengiriman.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return back()->withErrors(['status' => $message]);
        }

        $updated = $result['shipment'];
        $msg = "Status {$updated->shipment_code} diubah ke \"{$updated->statusLabel()}\""
            .($updated->stock_deducted ? ' (stok keluar aktif).' : ' (stok keluar dikembalikan).');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $msg,
                'shipment_id' => $updated->id,
                'status' => $updated->status,
                'status_label' => $updated->statusLabel(),
                'stock_deducted' => $updated->stock_deducted,
                'shipped_at' => $updated->shipped_at?->format('d M Y'),
                'delivered_at' => $updated->delivered_at?->format('d M Y'),
                'summary' => $result['summary'],
            ]);
        }

        return back()->with('success', $msg);
    }

    public function destroy(CppShipment $shipment)
    {
        DB::transaction(function () use ($shipment) {
            $lockedShipment = CppShipment::whereKey($shipment->id)
                ->lockForUpdate()
                ->with('items')
                ->firstOrFail();

            $restoreMap = [];
            foreach ($lockedShipment->items as $item) {
                if ($item->cpp_book_stock_id && $item->deducted_qty > 0) {
                    $restoreMap[$item->cpp_book_stock_id] =
                        ($restoreMap[$item->cpp_book_stock_id] ?? 0) + (int) $item->deducted_qty;
                }
            }

            if ($restoreMap !== []) {
                $stockIds = array_keys($restoreMap);
                sort($stockIds);

                $lockedStocks = CppBookStock::whereIn('id', $stockIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($restoreMap as $stockId => $restoreQty) {
                    $stock = $lockedStocks->get($stockId);
                    if (! $stock) {
                        continue;
                    }

                    $nextOut = max(0, (int) $stock->stock_out - $restoreQty);
                    CppActivityLogger::save($stock, ['stock_out' => $nextOut]);
                }
            }

            $lockedShipment->delete();
        });

        return redirect()->route('princecpp.shipments.index')
            ->with('success', 'Data pengiriman dihapus dan stok keluar yang sebelumnya terpotong telah dikembalikan.');
    }

    private function validateShipment(array $input, ?CppShipment $shipment = null): array
    {
        return Validator::make($input, [
            'student_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($shipment) {
                    $query->where('role', 'murid');
                    if ($shipment) {
                        $query->where(function ($q) use ($shipment) {
                            $q->whereNull('deleted_at')->orWhere('id', $shipment->student_id);
                        });
                    } else {
                        $query->whereNull('deleted_at');
                    }
                }),
            ],
            'branch' => ['nullable', 'string', Rule::in(self::BRANCHES)],
            'status' => ['required', Rule::in(array_keys(CppShipment::STATUSES))],
            'courier' => ['nullable', 'string', Rule::in(self::COURIERS)],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'recipient_phone' => ['nullable', 'string', 'max:40'],
            'shipping_address' => ['nullable', 'string', 'max:1000'],
            'delivered_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.cpp_book_stock_id' => ['required', 'integer', 'exists:cpp_book_stocks,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'student_id.required' => 'Pilih murid penerima terlebih dahulu.',
            'student_id.exists' => 'Murid yang dipilih tidak valid.',
            'branch.in' => 'Cabang harus dipilih dari daftar cabang yang tersedia.',
            'status.required' => 'Status pengiriman wajib dipilih.',
            'courier.in' => 'Ekspedisi harus dipilih dari Lion Parcel, Gojek, atau Tim GA.',
            'items.required' => 'Tambahkan minimal 1 buku untuk dikirim.',
            'items.min' => 'Tambahkan minimal 1 buku untuk dikirim.',
            'items.*.cpp_book_stock_id.required' => 'Pilih buku pada setiap baris paket.',
            'items.*.qty.required' => 'Jumlah buku wajib diisi.',
            'items.*.qty.min' => 'Jumlah buku minimal 1.',
        ])->validate();
    }

    private function mergeItemsByStock(array $items): array
    {
        $merged = [];
        foreach ($items as $item) {
            $stockId = (int) $item['cpp_book_stock_id'];
            $qty = (int) $item['qty'];
            $merged[$stockId] = ($merged[$stockId] ?? 0) + $qty;
        }

        return $merged;
    }

    private function generateShipmentCode(): string
    {
        $prefix = 'SHP-'.now('Asia/Jakarta')->format('Ymd').'-';

        $lastCode = CppShipment::where('shipment_code', 'like', $prefix.'%')
            ->orderByDesc('shipment_code')
            ->lockForUpdate()
            ->value('shipment_code');

        $next = 1;
        if ($lastCode && preg_match('/(\d+)$/', $lastCode, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}

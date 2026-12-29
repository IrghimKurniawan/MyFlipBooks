<?php

namespace App\Http\Controllers\Cpp;

use App\Http\Controllers\Controller;
use App\Models\CppBookStock;
use App\Models\CppShipment;
use App\Models\MarketingRecord;
use App\Models\User;
use App\Services\CppActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Mail;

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

    public const BRANCH_CODES = [
        'Pajajaran' => 'PJJ',
        'Sholeh Iskandar' => 'SLI',
        'Pondok Indah' => 'PI',
        'Fatmawati' => 'FTW',
        'Taman Palem' => 'TPL',
        'Kelapa Gading' => 'KGD',
        'Riau Bandung' => 'RIA',
        'Paskal Bandung' => 'PSK',
        'Online' => 'ONL',
    ];

    // Isi alamat & no. telp cabang di sini agar Label Alamat Offline otomatis terisi penuh.
    public const BRANCH_PROFILES = [
        'Pajajaran' => ['address' => '', 'phone' => ''],
        'Sholeh Iskandar' => ['address' => '', 'phone' => ''],
        'Pondok Indah' => ['address' => '', 'phone' => ''],
        'Fatmawati' => ['address' => '', 'phone' => ''],
        'Taman Palem' => ['address' => '', 'phone' => ''],
        'Kelapa Gading' => ['address' => '', 'phone' => ''],
        'Riau Bandung' => ['address' => '', 'phone' => ''],
        'Paskal Bandung' => ['address' => '', 'phone' => ''],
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

        $missingCodeCount = CppShipment::query()
            ->where('skip_access_code', false)
            ->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('book_access_codes')
                    ->whereColumn('book_access_codes.cpp_shipment_id', 'cpp_shipments.id');
            })
            ->count();

        $unprintedSlipCount = CppShipment::query()
            ->whereNull('access_code_slip_printed_at')
            ->whereExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('book_access_codes')
                    ->whereColumn('book_access_codes.cpp_shipment_id', 'cpp_shipments.id');
            })
            ->count();

        $summary = [
            'pending' => (int) ($statusCounts[CppShipment::STATUS_PENDING] ?? 0),
            'packing' => (int) ($statusCounts[CppShipment::STATUS_PACKING] ?? 0),
            'shipping' => (int) ($statusCounts[CppShipment::STATUS_SHIPPING] ?? 0),
            'delivered' => (int) ($statusCounts[CppShipment::STATUS_DELIVERED] ?? 0),
            'total_all' => (int) $statusCounts->sum(),
            'total_students' => $totalStudents,
            'missing_code' => $missingCodeCount,
            'unprinted_slip' => $unprintedSlipCount,
        ];

        // Query utama: list semua peserta (role = murid)
        $query = User::query()
            ->where('role', 'murid')
            ->select(['id', 'name', 'email', 'language']);

        if ($search !== '') {
            $like = '%' . $search . '%';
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
                                    })
                                    ->orWhereExists(function ($codeSub) use ($like) {
                                        $codeSub->selectRaw('1')
                                            ->from('book_access_codes')
                                            ->whereColumn('book_access_codes.cpp_shipment_id', 'cpp_shipments.id')
                                            ->where(function ($cq) use ($like) {
                                                $cq->where('book_access_codes.code', 'like', $like)
                                                    ->orWhere('book_access_codes.label', 'like', $like);
                                            });
                                    });
                            });
                    })
                    ->orWhereExists(function ($mr) use ($like) {
                        $mr->selectRaw('1')
                            ->from('marketing_records')
                            ->whereNotNull('marketing_records.email')
                            ->whereRaw('LOWER(TRIM(marketing_records.email)) = LOWER(TRIM(users.email))')
                            ->where(function ($mq) use ($like) {
                                $mq->where('marketing_records.phone', 'like', $like)
                                    ->orWhere('marketing_records.whatsapp_number', 'like', $like)
                                    ->orWhere('marketing_records.registered_branch_1', 'like', $like)
                                    ->orWhere('marketing_records.branch', 'like', $like)
                                    ->orWhere('marketing_records.city', 'like', $like);
                            });
                    });
            });
        }

        $hasValidStatus = $status !== '' && array_key_exists($status, CppShipment::STATUSES);
        $hasValidBranch = $branch !== '' && in_array($branch, self::BRANCHES, true);
        $branchValues = $hasValidBranch ? $this->branchSqlValues($branch) : [];
        $includeOnlineMode = $branch === 'Online';

        if ($status === 'none') {
            $query->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('cpp_shipments')
                    ->whereColumn('cpp_shipments.student_id', 'users.id');
            });

            if ($hasValidBranch) {
                $query->whereExists(function ($mr) use ($branchValues, $includeOnlineMode) {
                    $this->applyMarketingBranchExists($mr, $branchValues, $includeOnlineMode);
                });
            } elseif ($branch === 'none') {
                $query->whereNotExists(function ($mr) {
                    $this->applyMarketingHasAnyBranch($mr);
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
                })->whereNotExists(function ($mr) {
                    $this->applyMarketingHasAnyBranch($mr);
                });
            } else {
                $query->whereNotExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('cpp_shipments')
                        ->whereColumn('cpp_shipments.student_id', 'users.id')
                        ->whereNotNull('cpp_shipments.branch')
                        ->where('cpp_shipments.branch', '!=', '');
                })->whereNotExists(function ($mr) {
                    $this->applyMarketingHasAnyBranch($mr);
                });
            }
        } elseif ($hasValidStatus && $hasValidBranch) {
            $query->whereExists(function ($sub) use ($status, $branch, $branchValues, $includeOnlineMode) {
                $sub->selectRaw('1')
                    ->from('cpp_shipments')
                    ->whereColumn('cpp_shipments.student_id', 'users.id')
                    ->where('cpp_shipments.status', $status)
                    ->where(function ($bq) use ($branch, $branchValues, $includeOnlineMode) {
                        $bq->where('cpp_shipments.branch', $branch)
                            ->orWhere(function ($fb) use ($branchValues, $includeOnlineMode) {
                                $fb->where(function ($empty) {
                                    $empty->whereNull('cpp_shipments.branch')
                                        ->orWhere('cpp_shipments.branch', '');
                                })->whereExists(function ($mr) use ($branchValues, $includeOnlineMode) {
                                    $this->applyMarketingBranchExists($mr, $branchValues, $includeOnlineMode);
                                });
                            });
                    });
            });
        } elseif ($hasValidStatus) {
            $query->whereExists(function ($sub) use ($status) {
                $sub->selectRaw('1')
                    ->from('cpp_shipments')
                    ->whereColumn('cpp_shipments.student_id', 'users.id')
                    ->where('cpp_shipments.status', $status);
            });
        } elseif ($hasValidBranch) {
            $query->where(function ($outer) use ($branch, $branchValues, $includeOnlineMode) {
                $outer->whereExists(function ($sub) use ($branch) {
                    $sub->selectRaw('1')
                        ->from('cpp_shipments')
                        ->whereColumn('cpp_shipments.student_id', 'users.id')
                        ->where('cpp_shipments.branch', $branch);
                })->orWhere(function ($fb) use ($branchValues, $includeOnlineMode) {
                    $fb->whereNotExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('cpp_shipments')
                            ->whereColumn('cpp_shipments.student_id', 'users.id')
                            ->whereNotNull('cpp_shipments.branch')
                            ->where('cpp_shipments.branch', '!=', '');
                    })->whereExists(function ($mr) use ($branchValues, $includeOnlineMode) {
                        $this->applyMarketingBranchExists($mr, $branchValues, $includeOnlineMode);
                    });
                });
            });
        }

        $students = $query
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $studentCollection = $students->getCollection();
        $studentIds = $studentCollection->pluck('id')->all();

        $shipmentsByStudent = $studentIds === []
            ? collect()
            : CppShipment::with('items')
                ->whereIn('student_id', $studentIds)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->groupBy('student_id');

        $allShipmentIds = $shipmentsByStudent->flatten(1)->pluck('id')->all();
        $accessCodesByShipment = collect();

        if ($allShipmentIds !== []) {
            [$bookFolderColumn, $folderMap] = $this->resolveFolders();
            $rawCodes = DB::table('book_access_codes')
                ->whereIn('cpp_shipment_id', $allShipmentIds)
                ->orderBy('id')
                ->get();

            $enriched = $this->attachScopeLabels($rawCodes, $bookFolderColumn, $folderMap);
            $accessCodesByShipment = $enriched->groupBy('cpp_shipment_id');
        }

        $marketingByEmail = $this->getMarketingProfilesByEmails($studentCollection->pluck('email')->all());
        $marketingProfiles = [];
        foreach ($studentCollection as $student) {
            $emailKey = strtolower(trim((string) $student->email));
            if ($emailKey !== '' && isset($marketingByEmail[$emailKey])) {
                $marketingProfiles[$student->id] = $marketingByEmail[$emailKey];
            }
        }

        $statuses = CppShipment::STATUSES;
        $branches = self::BRANCHES;

        return view('princecpp.shipments.index', compact(
            'students',
            'shipmentsByStudent',
            'accessCodesByShipment',
            'marketingProfiles',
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
        if ($prefillStudentId && !User::where('role', 'murid')->whereKey($prefillStudentId)->exists()) {
            $prefillStudentId = null;
        }

        $students = User::where('role', 'murid')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'language']);

        $studentAutofill = $this->buildStudentAutofillMap($students);
        $prefill = $prefillStudentId ? ($studentAutofill[(string) $prefillStudentId] ?? null) : null;

        $shipment = new CppShipment([
            'student_id' => $prefillStudentId,
            'branch' => ($prefill['branch'] ?? null) ?: null,
            'status' => CppShipment::STATUS_PENDING,
            'recipient_phone' => ($prefill['phone'] ?? '') !== '' ? $prefill['phone'] : null,
            'shipping_address' => ($prefill['address'] ?? '') !== '' ? $prefill['address'] : null,
            'shipped_at' => now('Asia/Jakarta')->toDateString(),
        ]);

        $stocks = CppBookStock::orderBy('book_name')
            ->get(['id', 'book_id', 'isbn', 'book_name', 'type', 'ending_stock']);

        $allocatedByStock = [];
        $statuses = CppShipment::STATUSES;
        $couriers = self::COURIERS;
        $branches = self::BRANCHES;

        $codeOptions = $this->getAccessCodeFormOptions();
        $books = $codeOptions['books'];
        $folderOptions = $codeOptions['folderOptions'];
        $readyAccessCodes = $codeOptions['readyAccessCodes'];
        $linkedAccessCodes = collect();

        return view('princecpp.shipments.form', compact(
            'shipment',
            'students',
            'studentAutofill',
            'stocks',
            'allocatedByStock',
            'statuses',
            'couriers',
            'branches',
            'books',
            'folderOptions',
            'readyAccessCodes',
            'linkedAccessCodes'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateShipment($request->all(), null, false);
        $mergedItems = $this->mergeItemsByStock($validated['items']);
        $newStatus = $validated['status'];
        $shouldDeduct = CppShipment::shouldDeductStock($newStatus);
        $accessMode = $validated['access_code_mode'];

        [$bookFolderColumn, $folderMap] = $this->resolveFolders();
        $preparedGenerate = $accessMode === 'generate'
            ? $this->prepareGenerateAccessCode($validated, $bookFolderColumn, $folderMap)
            : null;

        $today = now('Asia/Jakarta')->toDateString();
        $shippedAt = $today;
        $deliveredAt = $validated['delivered_at'] ?: ($newStatus === CppShipment::STATUS_DELIVERED ? $today : null);
        $studentName = (string) (User::whereKey($validated['student_id'])->value('name') ?? 'Peserta');

        $txResult = DB::transaction(function () use ($request, $validated, $mergedItems, $newStatus, $shouldDeduct, $shippedAt, $deliveredAt, $accessMode, $preparedGenerate, $studentName, $bookFolderColumn, $folderMap) {
            $stockIds = array_keys($mergedItems);
            sort($stockIds);

            $lockedStocks = CppBookStock::whereIn('id', $stockIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($mergedItems as $stockId => $qty) {
                $stock = $lockedStocks->get($stockId);
                if (!$stock) {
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
                'skip_access_code' => $accessMode === 'skip',
                'skip_access_code_reason' => $accessMode === 'skip'
                    ? trim((string) $validated['skip_access_code_reason'])
                    : null,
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

            $popupCodes = [];
            if ($accessMode === 'generate' && $preparedGenerate !== null) {
                $popupCodes[] = $this->createLinkedAccessCode(
                    $shipment,
                    $studentName,
                    $preparedGenerate,
                    (int) $request->user()->id
                );
            } elseif ($accessMode === 'existing') {
                $popupCodes[] = $this->attachExistingAccessCode(
                    $shipment,
                    $studentName,
                    (int) $validated['existing_access_code_id'],
                    $bookFolderColumn,
                    $folderMap
                );
            }

            return [
                'shipment' => $shipment,
                'popup_codes' => $popupCodes,
            ];
        });

        /** @var CppShipment $createdShipment */
        $createdShipment = $txResult['shipment'];
        $popupCodes = $txResult['popup_codes'];

        $stockNote = $shouldDeduct
            ? ' Stok keluar pada Stok Buku otomatis diperbarui.'
            : ' Belum memotong stok keluar karena status masih Pending.';

        $codeNote = match ($accessMode) {
            'generate' => ' Kode akses e-book berhasil dibuat — segera cetak & selipkan ke dalam kardus.',
            'existing' => ' Kode akses e-book berhasil dihubungkan — segera cetak & selipkan ke dalam kardus.',
            default => ' Ditandai tanpa kode e-book.',
        };

        return redirect()->route('princecpp.shipments.index')
            ->with('success', 'Data pengiriman berhasil ditambahkan.' . $stockNote . $codeNote)
            ->with('created_shipment_popup', $this->buildShipmentPopupPayload(
                $createdShipment,
                $studentName,
                $popupCodes
            ));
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

        $studentAutofill = $this->buildStudentAutofillMap($students);

        $stocks = CppBookStock::orderBy('book_name')
            ->get(['id', 'book_id', 'isbn', 'book_name', 'type', 'ending_stock']);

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

        $codeOptions = $this->getAccessCodeFormOptions();
        $books = $codeOptions['books'];
        $folderOptions = $codeOptions['folderOptions'];
        $readyAccessCodes = $codeOptions['readyAccessCodes'];

        $rawLinked = DB::table('book_access_codes')
            ->where('cpp_shipment_id', $shipment->id)
            ->orderBy('id')
            ->get();
        $linkedAccessCodes = $this->attachScopeLabels(
            $rawLinked,
            $codeOptions['bookFolderColumn'],
            $codeOptions['folderMap']
        );

        return view('princecpp.shipments.form', compact(
            'shipment',
            'students',
            'studentAutofill',
            'stocks',
            'allocatedByStock',
            'statuses',
            'couriers',
            'branches',
            'books',
            'folderOptions',
            'readyAccessCodes',
            'linkedAccessCodes'
        ));
    }

    public function update(Request $request, CppShipment $shipment)
    {
        $hasLinkedCodes = $shipment->hasAccessCode();
        $validated = $this->validateShipment($request->all(), $shipment, $hasLinkedCodes);
        $mergedItems = $this->mergeItemsByStock($validated['items']);
        $newStatus = $validated['status'];
        $shouldDeduct = CppShipment::shouldDeductStock($newStatus);
        $accessMode = $validated['access_code_mode'];

        [$bookFolderColumn, $folderMap] = $this->resolveFolders();
        $preparedGenerate = $accessMode === 'generate'
            ? $this->prepareGenerateAccessCode($validated, $bookFolderColumn, $folderMap)
            : null;

        $studentName = (string) (User::withTrashed()->whereKey($validated['student_id'])->value('name') ?? 'Peserta');

        $txResult = DB::transaction(function () use ($request, $shipment, $validated, $mergedItems, $newStatus, $shouldDeduct, $accessMode, $preparedGenerate, $studentName, $bookFolderColumn, $folderMap) {
            $lockedShipment = CppShipment::whereKey($shipment->id)
                ->lockForUpdate()
                ->with('items')
                ->firstOrFail();

            $currentlyHasCodes = DB::table('book_access_codes')
                ->where('cpp_shipment_id', $lockedShipment->id)
                ->exists();

            if ($accessMode === 'skip' && $currentlyHasCodes) {
                throw ValidationException::withMessages([
                    'access_code_mode' => 'Pengiriman ini sudah memiliki kode akses e-book yang terhubung. Pilih "Pertahankan Kode Saat Ini".',
                ]);
            }

            if ($accessMode === 'keep' && !$currentlyHasCodes) {
                throw ValidationException::withMessages([
                    'access_code_mode' => 'Belum ada kode e-book yang terhubung. Pilih buat kode baru, pakai kode tersedia, atau tandai tanpa kode.',
                ]);
            }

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
                if (!$lockedStocks->has($stockId)) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu buku yang dipilih sudah tidak tersedia di Stok Buku.',
                    ]);
                }
            }

            foreach ($allStockIds as $stockId) {
                $stock = $lockedStocks->get($stockId);
                if (!$stock) {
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
                if (!$stock) {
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

            $updatePayload = [
                'student_id' => $validated['student_id'],
                'branch' => $validated['branch'] ?: null,
                'status' => $newStatus,
                'stock_deducted' => $shouldDeduct,
                'skip_access_code' => $accessMode === 'skip',
                'skip_access_code_reason' => $accessMode === 'skip'
                    ? trim((string) $validated['skip_access_code_reason'])
                    : null,
                'courier' => $validated['courier'] ?: null,
                'tracking_number' => $validated['tracking_number'] ?: null,
                'recipient_phone' => $validated['recipient_phone'] ?: null,
                'shipping_address' => $validated['shipping_address'] ?: null,
                'shipped_at' => $shippedAt,
                'delivered_at' => $deliveredAt,
                'notes' => $validated['notes'] ?: null,
            ];

            // Reset flag cetak & masuk kardus jika ada kode baru ditambahkan atau diubah ke skip
            if (in_array($accessMode, ['generate', 'existing', 'skip'], true)) {
                $updatePayload['access_code_slip_printed_at'] = null;
                $updatePayload['access_code_packed_at'] = null;
            }
            if (
                (int) $lockedShipment->student_id !== (int) $validated['student_id']
                || in_array($accessMode, ['generate', 'existing', 'skip'], true)
            ) {
                $updatePayload['ebook_email_status'] = 'pending';
                $updatePayload['ebook_email_sent_at'] = null;
                $updatePayload['ebook_email_sent_to'] = null;
            }

            $lockedShipment->update($updatePayload);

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

            $popupCodes = [];
            if ($accessMode === 'generate' && $preparedGenerate !== null) {
                $popupCodes[] = $this->createLinkedAccessCode(
                    $lockedShipment,
                    $studentName,
                    $preparedGenerate,
                    (int) $request->user()->id
                );
            } elseif ($accessMode === 'existing') {
                $popupCodes[] = $this->attachExistingAccessCode(
                    $lockedShipment,
                    $studentName,
                    (int) $validated['existing_access_code_id'],
                    $bookFolderColumn,
                    $folderMap
                );
            }

            return [
                'shipment' => $lockedShipment->fresh(),
                'popup_codes' => $popupCodes,
            ];
        });

        $redirect = redirect()->route('princecpp.shipments.index')
            ->with('success', 'Data pengiriman berhasil diperbarui dan stok keluar telah disinkronkan.');

        if ($txResult['popup_codes'] !== []) {
            $redirect->with('created_shipment_popup', $this->buildShipmentPopupPayload(
                $txResult['shipment'],
                $studentName,
                $txResult['popup_codes']
            ));
        }

        return $redirect;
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

                // Gerbang wajib: tidak boleh masuk Packing/Pengiriman/Selesai tanpa kode e-book (kecuali skip)
                if ($shouldDeduct) {
                    $hasLinkedCode = DB::table('book_access_codes')
                        ->where('cpp_shipment_id', $lockedShipment->id)
                        ->exists();

                    if (!$lockedShipment->skip_access_code && !$hasLinkedCode) {
                        $targetLabel = CppShipment::STATUSES[$newStatus] ?? $newStatus;
                        throw ValidationException::withMessages([
                            'status' => "Pengiriman {$lockedShipment->shipment_code} belum memiliki kode akses e-book. Edit pengiriman untuk generate/pilih kode terlebih dahulu sebelum mengubah ke status \"{$targetLabel}\".",
                        ]);
                    }
                }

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

                    if (!$item->cpp_book_stock_id || !$lockedStocks->has($item->cpp_book_stock_id)) {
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
            . ($updated->stock_deducted ? ' (stok keluar aktif).' : ' (stok keluar dikembalikan).');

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

    public function slip(CppShipment $shipment)
    {
        $shipment->load([
            'student' => fn($q) => $q->withTrashed(),
            'items',
        ]);

        [$bookFolderColumn, $folderMap] = $this->resolveFolders();
        $rawCodes = DB::table('book_access_codes')
            ->where('cpp_shipment_id', $shipment->id)
            ->orderBy('id')
            ->get();

        $accessCodes = $this->attachScopeLabels($rawCodes, $bookFolderColumn, $folderMap);

        $printMarkUrl = route('princecpp.shipments.slip-printed', $shipment, false);
        $packToggleUrl = route('princecpp.shipments.code-packed', $shipment, false);
        $labelsBooksUrl = route('princecpp.shipments.label', ['shipment' => $shipment, 'type' => 'books'], false);
        $labelsAddressUrl = route('princecpp.shipments.label', ['shipment' => $shipment, 'type' => 'address'], false);
        $isBatch = false;

        return view('princecpp.shipments.slip', compact(
            'shipment',
            'accessCodes',
            'printMarkUrl',
            'packToggleUrl',
            'labelsBooksUrl',
            'labelsAddressUrl',
            'isBatch'
        ));
    }

    public function slipsBatch(Request $request)
    {
        $ids = $this->parseBatchIds($request);
        if ($ids === []) {
            return redirect()->route('princecpp.shipments.index')
                ->withErrors(['slips' => 'Pilih minimal satu pengiriman untuk mencetak slip kode.']);
        }

        $shipments = CppShipment::with([
            'student' => fn($q) => $q->withTrashed(),
            'items',
        ])
            ->whereIn('id', $ids)
            ->orderByRaw("CASE WHEN branch IS NULL OR branch = '' THEN 1 ELSE 0 END ASC")
            ->orderBy('branch')
            ->orderBy('shipment_code')
            ->get();

        if ($shipments->isEmpty()) {
            return redirect()->route('princecpp.shipments.index')
                ->withErrors(['slips' => 'Data pengiriman yang dipilih tidak ditemukan.']);
        }

        [$bookFolderColumn, $folderMap] = $this->resolveFolders();
        $rawCodes = DB::table('book_access_codes')
            ->whereIn('cpp_shipment_id', $shipments->pluck('id')->all())
            ->orderBy('id')
            ->get();

        $codesByShipment = $this->attachScopeLabels($rawCodes, $bookFolderColumn, $folderMap)
            ->groupBy('cpp_shipment_id');

        $slips = $shipments->map(fn(CppShipment $s) => [
            'shipment' => $s,
            'accessCodes' => $codesByShipment->get($s->id, collect()),
            'printMarkUrl' => route('princecpp.shipments.slip-printed', $s, false),
            'packToggleUrl' => route('princecpp.shipments.code-packed', $s, false),
        ])->values()->all();

        $idsParam = $shipments->pluck('id')->implode(',');
        $first = $shipments->first();
        $shipment = $first;
        $accessCodes = $slips[0]['accessCodes'];
        $printMarkUrl = $slips[0]['printMarkUrl'];
        $packToggleUrl = $slips[0]['packToggleUrl'];
        $labelsBooksUrl = route('princecpp.shipments.labels-batch', ['ids' => $idsParam, 'type' => 'books'], false);
        $labelsAddressUrl = route('princecpp.shipments.labels-batch', ['ids' => $idsParam, 'type' => 'address'], false);
        $isBatch = true;

        return view('princecpp.shipments.slip', compact(
            'slips',
            'shipment',
            'accessCodes',
            'printMarkUrl',
            'packToggleUrl',
            'labelsBooksUrl',
            'labelsAddressUrl',
            'idsParam',
            'isBatch'
        ));
    }

    public function label(Request $request, CppShipment $shipment)
    {
        $shipment->load([
            'student' => fn($q) => $q->withTrashed(),
            'items',
        ]);

        $rawType = strtolower(trim((string) $request->query('type', 'books')));
        $labelType = in_array($rawType, ['books', 'address'], true) ? $rawType : 'books';
        $boxCount = max(1, min(100, $request->integer('boxes', 1)));

        $collections = $this->buildLabelCollections(collect([$shipment]), $boxCount, false);
        $bookEntries = $collections['bookEntries'];
        $addressEntries = $collections['addressEntries'];
        $entries = $bookEntries;

        $isBatch = false;
        $isOnline = $this->isOnlineBranch($shipment->branch);
        $idsParam = (string) $shipment->id;
        $slipsUrl = route('princecpp.shipments.slip', $shipment, false);
        $branchProfiles = self::BRANCH_PROFILES;

        return view('princecpp.shipments.label', compact(
            'entries',
            'bookEntries',
            'addressEntries',
            'labelType',
            'isBatch',
            'boxCount',
            'isOnline',
            'shipment',
            'idsParam',
            'slipsUrl',
            'branchProfiles'
        ));
    }

    public function labelsBatch(Request $request)
    {
        $ids = $this->parseBatchIds($request);
        if ($ids === []) {
            return redirect()->route('princecpp.shipments.index')
                ->withErrors(['labels' => 'Pilih minimal satu pengiriman untuk mencetak label.']);
        }

        $shipments = CppShipment::with([
            'student' => fn($q) => $q->withTrashed(),
            'items',
        ])
            ->whereIn('id', $ids)
            ->orderByRaw("CASE WHEN branch IS NULL OR branch = '' THEN 1 ELSE 0 END ASC")
            ->orderBy('branch')
            ->orderBy('shipment_code')
            ->get();

        if ($shipments->isEmpty()) {
            return redirect()->route('princecpp.shipments.index')
                ->withErrors(['labels' => 'Data pengiriman yang dipilih tidak ditemukan.']);
        }

        $rawType = strtolower(trim((string) $request->query('type', 'books')));
        $labelType = in_array($rawType, ['books', 'address'], true) ? $rawType : 'books';

        $collections = $this->buildLabelCollections($shipments, 1, true);
        $bookEntries = $collections['bookEntries'];
        $addressEntries = $collections['addressEntries'];
        $entries = $bookEntries;

        $boxCount = 1;
        $isBatch = true;
        $shipment = $shipments->count() === 1 ? $shipments->first() : null;
        $isOnline = $shipments->every(fn(CppShipment $s) => $this->isOnlineBranch($s->branch));
        $idsParam = $shipments->pluck('id')->implode(',');
        $slipsUrl = $shipments->count() === 1
            ? route('princecpp.shipments.slip', $shipments->first(), false)
            : route('princecpp.shipments.slips-batch', ['ids' => $idsParam], false);
        $branchProfiles = self::BRANCH_PROFILES;

        return view('princecpp.shipments.label', compact(
            'entries',
            'bookEntries',
            'addressEntries',
            'labelType',
            'isBatch',
            'boxCount',
            'isOnline',
            'shipment',
            'idsParam',
            'slipsUrl',
            'branchProfiles'
        ));
    }

    public function markSlipPrinted(Request $request, CppShipment $shipment)
    {
        $now = now();
        $shipment->update(['access_code_slip_printed_at' => $now]);

        $formatted = $now->copy()->timezone('Asia/Jakarta')->format('d M Y H:i');
        $message = "Slip kode {$shipment->shipment_code} ditandai sudah dicetak.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'shipment_id' => $shipment->id,
                'printed' => true,
                'printed_at' => $formatted,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function toggleCodePacked(Request $request, CppShipment $shipment)
    {
        if (!$shipment->hasAccessCode()) {
            $msg = 'Pengiriman ini belum memiliki kode akses e-book yang terhubung.';
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return back()->withErrors(['code_packed' => $msg]);
        }

        $nextValue = $shipment->access_code_packed_at === null ? now() : null;
        $shipment->update(['access_code_packed_at' => $nextValue]);

        $isPacked = $nextValue !== null;
        $formatted = $isPacked ? $nextValue->copy()->timezone('Asia/Jakarta')->format('d M Y H:i') : null;
        $message = $isPacked
            ? "Kode {$shipment->shipment_code} ditandai sudah masuk kardus."
            : "Tanda masuk kardus untuk {$shipment->shipment_code} dibatalkan.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'shipment_id' => $shipment->id,
                'packed' => $isPacked,
                'packed_at' => $formatted,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(CppShipment $shipment)
    {
        $releasedUnclaimed = 0;

        DB::transaction(function () use ($shipment, &$releasedUnclaimed) {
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
                    if (!$stock) {
                        continue;
                    }

                    $nextOut = max(0, (int) $stock->stock_out - $restoreQty);
                    CppActivityLogger::save($stock, ['stock_out' => $nextOut]);
                }
            }

            $releasedUnclaimed = DB::table('book_access_codes')
                ->where('cpp_shipment_id', $lockedShipment->id)
                ->whereColumn('used_count', '<', 'max_uses')
                ->count();

            DB::table('book_access_codes')
                ->where('cpp_shipment_id', $lockedShipment->id)
                ->update([
                    'cpp_shipment_id' => null,
                    'updated_at' => now(),
                ]);

            $lockedShipment->delete();
        });

        $codeMsg = $releasedUnclaimed > 0
            ? " {$releasedUnclaimed} kode e-book yang belum terpakai dilepas kembali ke daftar Kode Siap Dipakai."
            : '';

        return redirect()->route('princecpp.shipments.index')
            ->with('success', 'Data pengiriman dihapus dan stok keluar yang sebelumnya terpotong telah dikembalikan.' . $codeMsg);
    }

    private function getAccessCodeFormOptions(): array
    {
        [$bookFolderColumn, $folderMap] = $this->resolveFolders();

        $bookColumns = ['id', 'title'];
        if ($bookFolderColumn) {
            $bookColumns[] = DB::raw("{$bookFolderColumn} as folder_id");
        }
        $hasBookIsbn = Schema::hasColumn('books', 'isbn');
        if ($hasBookIsbn) {
            $bookColumns[] = 'isbn';
        }

        $books = DB::table('books')
            ->orderBy('title')
            ->get($bookColumns)
            ->map(function ($book) use ($folderMap, $hasBookIsbn) {
                $fId = isset($book->folder_id) && $book->folder_id !== null ? (int) $book->folder_id : null;
                $book->folder_name = ($fId && $folderMap->has($fId))
                    ? (string) $folderMap->get($fId)->name
                    : 'Tanpa Folder';
                if (!$hasBookIsbn) {
                    $book->isbn = null;
                }

                return $book;
            });

        $folderBookCounts = [];
        if ($bookFolderColumn) {
            $folderBookCounts = DB::table('books')
                ->whereNotNull($bookFolderColumn)
                ->select($bookFolderColumn . ' as fid', DB::raw('COUNT(*) as total'))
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

        $now = now();
        $readyRaw = DB::table('book_access_codes')
            ->whereNull('cpp_shipment_id')
            ->where('is_active', true)
            ->whereColumn('used_count', '<', 'max_uses')
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('access_expires_at')->orWhere('access_expires_at', '>', $now);
            })
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $readyAccessCodes = $this->attachScopeLabels($readyRaw, $bookFolderColumn, $folderMap, $folderBookCounts);

        return compact('books', 'folderOptions', 'readyAccessCodes', 'bookFolderColumn', 'folderMap');
    }

    private function attachScopeLabels(
        Collection $codes,
        ?string $bookFolderColumn,
        Collection $folderMap,
        ?array $folderBookCounts = null
    ): Collection {
        if ($codes->isEmpty()) {
            return $codes;
        }

        if ($folderBookCounts === null && $bookFolderColumn) {
            $folderBookCounts = DB::table('books')
                ->whereNotNull($bookFolderColumn)
                ->select($bookFolderColumn . ' as fid', DB::raw('COUNT(*) as total'))
                ->groupBy($bookFolderColumn)
                ->pluck('total', 'fid')
                ->all();
        }

        $codeIds = $codes->pluck('id')->all();
        $itemsByCode = DB::table('book_access_code_items as i')
            ->join('books as b', 'b.id', '=', 'i.book_id')
            ->whereIn('i.access_code_id', $codeIds)
            ->select('i.access_code_id', 'b.title')
            ->orderBy('b.title')
            ->get()
            ->groupBy('access_code_id');

        return $codes->map(function ($code) use ($folderMap, $folderBookCounts, $itemsByCode) {
            if ($code->folder_id !== null) {
                $fid = (int) $code->folder_id;
                $folderName = $folderMap->has($fid) ? (string) $folderMap->get($fid)->name : "Folder #{$fid}";
                $count = (int) ($folderBookCounts[$fid] ?? 0);
                $code->scope_label = $count > 0
                    ? "Folder: {$folderName} ({$count} buku)"
                    : "Folder: {$folderName}";
                $code->book_titles = [];
            } else {
                $titles = $itemsByCode->get($code->id, collect())->pluck('title')->values()->all();
                $code->book_titles = $titles;
                if (count($titles) === 0) {
                    $code->scope_label = 'Belum ada cakupan buku';
                } elseif (count($titles) === 1) {
                    $code->scope_label = $titles[0];
                } else {
                    $code->scope_label = count($titles) . ' buku pilihan';
                }
            }

            return $code;
        });
    }

    private function prepareGenerateAccessCode(array $validated, ?string $bookFolderColumn, Collection $folderMap): array
    {
        $appTz = config('app.timezone', 'UTC');

        $expiresAt = !empty($validated['code_expires_at'])
            ? Carbon::parse($validated['code_expires_at'], 'Asia/Jakarta')->endOfDay()->setTimezone($appTz)
            : null;

        $accessExpiresAt = !empty($validated['access_expires_at'])
            ? Carbon::parse($validated['access_expires_at'], 'Asia/Jakarta')->endOfDay()->setTimezone($appTz)
            : null;

        if ($expiresAt && $accessExpiresAt && $accessExpiresAt->lessThan($expiresAt)) {
            throw ValidationException::withMessages([
                'access_expires_at' => 'Tanggal aktif akses e-book tidak boleh lebih awal dari batas klaim kode.',
            ]);
        }

        $scopeType = (string) $validated['access_scope_type'];
        $folderId = null;
        $bookIds = [];
        $scopeLabel = '';
        $bookTitles = [];

        if ($scopeType === 'folder') {
            $fid = (int) ($validated['access_folder_id'] ?? 0);
            if (!$bookFolderColumn || !$folderMap->has($fid)) {
                throw ValidationException::withMessages([
                    'access_folder_id' => 'Folder e-book tidak ditemukan.',
                ]);
            }

            $folderBookCount = DB::table('books')->where($bookFolderColumn, $fid)->count();
            if ($folderBookCount === 0) {
                throw ValidationException::withMessages([
                    'access_folder_id' => 'Folder e-book ini belum berisi buku.',
                ]);
            }

            $folderId = $fid;
            $scopeLabel = 'Folder: ' . $folderMap->get($fid)->name . " ({$folderBookCount} buku)";
        } else {
            $bookIds = array_values(array_unique(array_map('intval', $validated['access_book_ids'] ?? [])));
            if ($bookIds === []) {
                throw ValidationException::withMessages([
                    'access_book_ids' => 'Pilih minimal satu e-book untuk kode akses.',
                ]);
            }

            $bookTitles = DB::table('books')->whereIn('id', $bookIds)->orderBy('title')->pluck('title')->all();
            $scopeLabel = count($bookTitles) === 1 ? $bookTitles[0] : count($bookTitles) . ' buku pilihan';
        }

        return [
            'scope_type' => $scopeType,
            'folder_id' => $folderId,
            'book_ids' => $bookIds,
            'book_titles' => $bookTitles,
            'scope_label' => $scopeLabel,
            'max_uses' => max(1, (int) ($validated['access_max_uses'] ?? 1)),
            'expires_at' => $expiresAt,
            'access_expires_at' => $accessExpiresAt,
            'label' => trim((string) ($validated['access_code_label'] ?? '')),
        ];
    }

    private function createLinkedAccessCode(
        CppShipment $shipment,
        string $studentName,
        array $prepared,
        int $creatorId
    ): array {
        $now = now();
        $codeStr = $this->generateUniqueAccessCode();
        $rawLabel = $prepared['label'] !== ''
            ? $prepared['label']
            : "Kirim {$shipment->shipment_code} - {$studentName}";
        $label = mb_substr($rawLabel, 0, 150);

        $codeId = DB::table('book_access_codes')->insertGetId([
            'code' => $codeStr,
            'label' => $label,
            'cpp_shipment_id' => $shipment->id,
            'folder_id' => $prepared['scope_type'] === 'folder' ? $prepared['folder_id'] : null,
            'access_days' => null,
            'access_expires_at' => $prepared['access_expires_at'],
            'max_uses' => $prepared['max_uses'],
            'used_count' => 0,
            'expires_at' => $prepared['expires_at'],
            'is_active' => true,
            'created_by' => $creatorId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($prepared['scope_type'] === 'books') {
            $rows = [];
            foreach ($prepared['book_ids'] as $bookId) {
                $rows[] = [
                    'access_code_id' => $codeId,
                    'book_id' => $bookId,
                ];
            }
            DB::table('book_access_code_items')->insert($rows);
        }

        return [
            'id' => $codeId,
            'code' => $codeStr,
            'label' => $label,
            'scope' => $prepared['scope_label'],
            'access_expires_at' => $prepared['access_expires_at']
                ? $prepared['access_expires_at']->copy()->timezone('Asia/Jakarta')->format('d M Y')
                : null,
            'expires_at' => $prepared['expires_at']
                ? $prepared['expires_at']->copy()->timezone('Asia/Jakarta')->format('d M Y')
                : null,
        ];
    }

    private function attachExistingAccessCode(
        CppShipment $shipment,
        string $studentName,
        int $codeId,
        ?string $bookFolderColumn,
        Collection $folderMap
    ): array {
        $now = now();
        $codeRow = DB::table('book_access_codes')
            ->where('id', $codeId)
            ->lockForUpdate()
            ->first();

        if (!$codeRow) {
            throw ValidationException::withMessages([
                'existing_access_code_id' => 'Kode akses e-book yang dipilih tidak ditemukan.',
            ]);
        }

        if ($codeRow->cpp_shipment_id !== null && (int) $codeRow->cpp_shipment_id !== (int) $shipment->id) {
            throw ValidationException::withMessages([
                'existing_access_code_id' => "Kode {$codeRow->code} sudah terhubung ke pengiriman lain.",
            ]);
        }

        if (!$codeRow->is_active) {
            throw ValidationException::withMessages([
                'existing_access_code_id' => "Kode {$codeRow->code} sedang dinonaktifkan.",
            ]);
        }

        if ((int) $codeRow->used_count >= (int) $codeRow->max_uses) {
            throw ValidationException::withMessages([
                'existing_access_code_id' => "Kuota pemakaian kode {$codeRow->code} sudah habis.",
            ]);
        }

        if ($codeRow->expires_at && Carbon::parse($codeRow->expires_at)->lessThanOrEqualTo($now)) {
            throw ValidationException::withMessages([
                'existing_access_code_id' => "Batas klaim kode {$codeRow->code} sudah berakhir.",
            ]);
        }

        if ($codeRow->access_expires_at && Carbon::parse($codeRow->access_expires_at)->lessThanOrEqualTo($now)) {
            throw ValidationException::withMessages([
                'existing_access_code_id' => "Masa aktif akses e-book pada kode {$codeRow->code} sudah berakhir.",
            ]);
        }

        $nextLabel = trim((string) ($codeRow->label ?? ''));
        if ($nextLabel === '') {
            $nextLabel = mb_substr("Kirim {$shipment->shipment_code} - {$studentName}", 0, 150);
        }

        DB::table('book_access_codes')
            ->where('id', $codeRow->id)
            ->update([
                'cpp_shipment_id' => $shipment->id,
                'label' => $nextLabel,
                'updated_at' => $now,
            ]);

        $enriched = $this->attachScopeLabels(collect([$codeRow]), $bookFolderColumn, $folderMap)->first();

        return [
            'id' => (int) $codeRow->id,
            'code' => (string) $codeRow->code,
            'label' => $nextLabel,
            'scope' => (string) ($enriched->scope_label ?? '-'),
            'access_expires_at' => $codeRow->access_expires_at
                ? Carbon::parse($codeRow->access_expires_at)->timezone('Asia/Jakarta')->format('d M Y')
                : null,
            'expires_at' => $codeRow->expires_at
                ? Carbon::parse($codeRow->expires_at)->timezone('Asia/Jakarta')->format('d M Y')
                : null,
        ];
    }

    private function buildShipmentPopupPayload(CppShipment $shipment, string $studentName, array $codes): array
    {
        return [
            'id' => $shipment->id,
            'shipment_code' => $shipment->shipment_code,
            'student_name' => $studentName,
            'status_label' => $shipment->statusLabel(),
            'skip_access_code' => (bool) $shipment->skip_access_code,
            'skip_reason' => $shipment->skip_access_code_reason,
            'codes' => $codes,
            'slip_url' => route('princecpp.shipments.slip', $shipment, false),
            'label_books_url' => route('princecpp.shipments.label', ['shipment' => $shipment, 'type' => 'books'], false),
            'label_address_url' => route('princecpp.shipments.label', ['shipment' => $shipment, 'type' => 'address'], false),
            'print_mark_url' => route('princecpp.shipments.slip-printed', $shipment, false),
            'pack_toggle_url' => route('princecpp.shipments.code-packed', $shipment, false),
            'edit_url' => route('princecpp.shipments.edit', $shipment, false),
        ];
    }

    private function generateUniqueAccessCode(): string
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

            if (!DB::table('book_access_codes')->where('code', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Gagal membuat kode akses unik. Silakan coba lagi.');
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

    private function buildStudentAutofillMap($students): array
    {
        $studentIds = $students->pluck('id')->all();
        $marketingByEmail = $this->getMarketingProfilesByEmails($students->pluck('email')->all());

        $lastShipmentsByStudent = $studentIds === []
            ? collect()
            : CppShipment::query()
                ->whereIn('id', function ($q) use ($studentIds) {
                    $q->selectRaw('MAX(id)')
                        ->from('cpp_shipments')
                        ->whereIn('student_id', $studentIds)
                        ->groupBy('student_id');
                })
                ->get(['student_id', 'branch', 'recipient_phone', 'shipping_address'])
                ->keyBy('student_id');

        $map = [];
        foreach ($students as $student) {
            $emailKey = strtolower(trim((string) $student->email));
            $mp = $emailKey !== '' ? ($marketingByEmail[$emailKey] ?? null) : null;
            $last = $lastShipmentsByStudent->get($student->id);

            $branch = ($mp['branch'] ?? null) ?: ($this->normalizeBranch($last?->branch) ?? '');
            $phone = ($mp['phone'] ?? '') !== '' ? $mp['phone'] : trim((string) ($last?->recipient_phone ?? ''));
            $address = ($mp['address'] ?? '') !== '' ? $mp['address'] : trim((string) ($last?->shipping_address ?? ''));

            $source = 'none';
            if ($mp !== null) {
                $source = 'marketing';
            } elseif ($last !== null) {
                $source = 'shipment';
            }

            $map[(string) $student->id] = [
                'branch' => $branch,
                'raw_branch' => $mp['raw_branch'] ?? '',
                'learning_mode' => $mp['learning_mode'] ?? '',
                'phone' => $phone,
                'address' => $address,
                'source' => $source,
            ];
        }

        return $map;
    }

    private function getMarketingProfilesByEmails(array $emails): array
    {
        $normalized = collect($emails)
            ->map(fn($e) => strtolower(trim((string) $e)))
            ->filter(fn($e) => $e !== '')
            ->unique()
            ->values()
            ->all();

        if ($normalized === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($normalized), '?'));

        $records = MarketingRecord::query()
            ->whereNotNull('email')
            ->whereRaw("LOWER(TRIM(email)) IN ({$placeholders})", $normalized)
            ->orderByRaw("CASE WHEN record_type = 'student_registration' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get([
                'id',
                'record_type',
                'email',
                'phone',
                'whatsapp_number',
                'address',
                'city',
                'post_code',
                'learning_mode',
                'registered_branch_1',
                'branch',
            ]);

        $byEmail = [];
        foreach ($records as $rec) {
            $key = strtolower(trim((string) $rec->email));
            if ($key === '') {
                continue;
            }

            $phone = trim((string) ($rec->phone ?: $rec->whatsapp_number));
            $address = $this->formatAddressFromMarketing($rec);
            $branch = $this->resolveBranchFromMarketing($rec);
            $rawBranch = trim((string) ($rec->registered_branch_1 ?: $rec->branch));
            $learningMode = trim((string) $rec->learning_mode);

            if (!isset($byEmail[$key])) {
                $byEmail[$key] = [
                    'branch' => $branch,
                    'raw_branch' => $rawBranch,
                    'learning_mode' => $learningMode,
                    'phone' => $phone,
                    'address' => $address,
                    'record_type' => (string) $rec->record_type,
                ];
            } else {
                if ($byEmail[$key]['phone'] === '' && $phone !== '') {
                    $byEmail[$key]['phone'] = $phone;
                }
                if ($byEmail[$key]['address'] === '' && $address !== '') {
                    $byEmail[$key]['address'] = $address;
                }
                if ($byEmail[$key]['branch'] === null && $branch !== null) {
                    $byEmail[$key]['branch'] = $branch;
                    $byEmail[$key]['raw_branch'] = $rawBranch;
                } elseif ($byEmail[$key]['raw_branch'] === '' && $rawBranch !== '') {
                    $byEmail[$key]['raw_branch'] = $rawBranch;
                }
                if ($byEmail[$key]['learning_mode'] === '' && $learningMode !== '') {
                    $byEmail[$key]['learning_mode'] = $learningMode;
                }
            }
        }

        return $byEmail;
    }

    private function formatAddressFromMarketing(MarketingRecord $rec): string
    {
        $address = trim((string) $rec->address);
        $city = trim((string) $rec->city);
        $postCode = trim((string) $rec->post_code);

        $location = implode(' ', array_filter([$city, $postCode], fn($v) => $v !== ''));

        return implode(', ', array_filter([$address, $location], fn($v) => $v !== ''));
    }

    private function resolveBranchFromMarketing(MarketingRecord $rec): ?string
    {
        foreach ([$rec->registered_branch_1, $rec->branch] as $raw) {
            $normalized = $this->normalizeBranch($raw);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        if (strtolower(trim((string) $rec->learning_mode)) === 'online') {
            return 'Online';
        }

        return null;
    }

    private function normalizeBranch(?string $raw): ?string
    {
        $clean = trim((string) $raw);
        if ($clean === '') {
            return null;
        }

        $aliases = [
            'pajajaran' => 'Pajajaran',
            'sholeh iskandar' => 'Sholeh Iskandar',
            'pondok indah' => 'Pondok Indah',
            'fatmawati' => 'Fatmawati',
            'taman palem' => 'Taman Palem',
            'kelapa gading' => 'Kelapa Gading',
            'riau' => 'Riau Bandung',
            'riau bandung' => 'Riau Bandung',
            'paskal' => 'Paskal Bandung',
            'paskal bandung' => 'Paskal Bandung',
            'online' => 'Online',
        ];

        $key = strtolower((string) preg_replace('/\s+/', ' ', $clean));

        return $aliases[$key] ?? null;
    }

    private function isOnlineBranch(?string $branch): bool
    {
        return strtolower(trim((string) $branch)) === 'online';
    }

    private function resolveBranchCode(?string $branch): string
    {
        $normalized = $this->normalizeBranch($branch);
        if ($normalized !== null && isset(self::BRANCH_CODES[$normalized])) {
            return self::BRANCH_CODES[$normalized];
        }

        return '';
    }

    private function parseBatchIds(Request $request): array
    {
        $rawIds = $request->query('ids', []);
        if (is_string($rawIds)) {
            $rawIds = explode(',', $rawIds);
        } elseif (!is_array($rawIds)) {
            $rawIds = [$rawIds];
        }

        return collect($rawIds)
            ->map(fn($id) => (int) trim((string) $id))
            ->filter(fn($id) => $id > 0)
            ->unique()
            ->take(100)
            ->values()
            ->all();
    }

    private function buildLabelEntry(CppShipment $shipment): array
    {
        $isOnline = $this->isOnlineBranch($shipment->branch);

        $items = $shipment->items->map(fn($item) => [
            'book_name' => (string) $item->book_name,
            'qty' => max(1, (int) $item->qty),
            'isbn' => (string) ($item->isbn ?? ''),
        ])->values()->all();

        return [
            'id' => (int) $shipment->id,
            'shipment_code' => (string) $shipment->shipment_code,
            'student_name' => (string) ($shipment->student?->name ?? 'Peserta'),
            'branch' => (string) ($shipment->branch ?? ''),
            'branch_code' => $this->resolveBranchCode($shipment->branch),
            'is_online' => $isOnline,
            'reference_code' => (string) $shipment->shipment_code,
            'recipient_phone' => (string) ($shipment->recipient_phone ?? ''),
            'shipping_address' => (string) ($shipment->shipping_address ?? ''),
            'notes' => (string) ($shipment->notes ?? ''),
            'items' => $items,
        ];
    }

    private function buildLabelCollections(Collection $shipments, int $singleBoxCount = 1, bool $isBatch = false): array
    {
        $bookEntries = [];
        $addressGroups = [];

        foreach ($shipments as $s) {
            $bookEntries[] = $this->buildLabelEntry($s);

            $normalizedBranch = $this->normalizeBranch($s->branch);
            $isOnline = $this->isOnlineBranch($s->branch);

            if (!$isOnline && $normalizedBranch !== null) {
                $groupKey = 'branch:' . $normalizedBranch;
                if (!isset($addressGroups[$groupKey])) {
                    $profile = self::BRANCH_PROFILES[$normalizedBranch] ?? ['address' => '', 'phone' => ''];
                    $addressGroups[$groupKey] = [
                        'group_key' => $groupKey,
                        'is_online' => false,
                        'needs_branch' => false,
                        'recipient_name' => 'KUKCHE LANGUAGES - ' . strtoupper($normalizedBranch),
                        'branch' => $normalizedBranch,
                        'branch_code' => self::BRANCH_CODES[$normalizedBranch] ?? '',
                        'address' => (string) ($profile['address'] ?? ''),
                        'phone' => (string) ($profile['phone'] ?? ''),
                        'notes' => '',
                        'box_count' => 0,
                        'shipment_codes' => [],
                        'student_names' => [],
                    ];
                }

                $addressGroups[$groupKey]['box_count'] += $isBatch ? 1 : $singleBoxCount;
                $addressGroups[$groupKey]['shipment_codes'][] = (string) $s->shipment_code;
                $addressGroups[$groupKey]['student_names'][] = (string) ($s->student?->name ?? 'Peserta');
            } else {
                $groupKey = 'shipment:' . $s->id;
                $addressGroups[$groupKey] = [
                    'group_key' => $groupKey,
                    'is_online' => $isOnline,
                    'needs_branch' => !$isOnline,
                    'recipient_name' => strtoupper((string) ($s->student?->name ?? 'Peserta')),
                    'branch' => (string) ($s->branch ?? ''),
                    'branch_code' => $this->resolveBranchCode($s->branch),
                    'address' => (string) ($s->shipping_address ?? ''),
                    'phone' => (string) ($s->recipient_phone ?? ''),
                    'notes' => (string) ($s->notes ?? ''),
                    'box_count' => $isBatch ? 1 : $singleBoxCount,
                    'shipment_codes' => [(string) $s->shipment_code],
                    'student_names' => [(string) ($s->student?->name ?? 'Peserta')],
                ];
            }
        }

        return [
            'bookEntries' => $bookEntries,
            'addressEntries' => array_values($addressGroups),
        ];
    }

    private function branchSqlValues(string $branch): array
    {
        return match ($branch) {
            'Riau Bandung' => ['Riau Bandung', 'Riau'],
            'Paskal Bandung' => ['Paskal Bandung', 'Paskal'],
            default => [$branch],
        };
    }

    private function applyMarketingBranchExists($mr, array $branchValues, bool $includeOnlineMode = false): void
    {
        $lowerVals = array_map(fn($v) => strtolower(trim($v)), $branchValues);
        $placeholders = implode(',', array_fill(0, count($lowerVals), '?'));

        $mr->selectRaw('1')
            ->from('marketing_records')
            ->whereNotNull('marketing_records.email')
            ->whereRaw('LOWER(TRIM(marketing_records.email)) = LOWER(TRIM(users.email))')
            ->where(function ($bq) use ($placeholders, $lowerVals, $includeOnlineMode) {
                $bq->whereRaw("LOWER(TRIM(COALESCE(marketing_records.registered_branch_1, ''))) IN ({$placeholders})", $lowerVals)
                    ->orWhere(function ($fb) use ($placeholders, $lowerVals) {
                        $fb->whereRaw("TRIM(COALESCE(marketing_records.registered_branch_1, '')) = ''")
                            ->whereRaw("LOWER(TRIM(COALESCE(marketing_records.branch, ''))) IN ({$placeholders})", $lowerVals);
                    });

                if ($includeOnlineMode) {
                    $bq->orWhere(function ($om) {
                        $om->whereRaw("TRIM(COALESCE(marketing_records.registered_branch_1, '')) = ''")
                            ->whereRaw("TRIM(COALESCE(marketing_records.branch, '')) = ''")
                            ->whereRaw("LOWER(TRIM(COALESCE(marketing_records.learning_mode, ''))) = 'online'");
                    });
                }
            });
    }

    private function applyMarketingHasAnyBranch($mr): void
    {
        $mr->selectRaw('1')
            ->from('marketing_records')
            ->whereNotNull('marketing_records.email')
            ->whereRaw('LOWER(TRIM(marketing_records.email)) = LOWER(TRIM(users.email))')
            ->where(function ($bq) {
                $bq->whereRaw("TRIM(COALESCE(marketing_records.registered_branch_1, '')) != ''")
                    ->orWhereRaw("TRIM(COALESCE(marketing_records.branch, '')) != ''")
                    ->orWhereRaw("LOWER(TRIM(COALESCE(marketing_records.learning_mode, ''))) = 'online'");
            });
    }

    private function validateShipment(array $input, ?CppShipment $shipment = null, bool $hasLinkedCodes = false): array
    {
        $todayWib = Carbon::today('Asia/Jakarta')->toDateString();
        $allowedModes = $hasLinkedCodes
            ? ['keep', 'generate', 'existing']
            : ['generate', 'existing', 'skip'];

        $mode = (string) ($input['access_code_mode'] ?? '');

        $rules = [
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
            'access_code_mode' => ['required', Rule::in($allowedModes)],
        ];

        if ($mode === 'generate') {
            $rules['access_scope_type'] = ['required', 'in:books,folder'];
            $rules['access_book_ids'] = ['required_if:access_scope_type,books', 'array'];
            $rules['access_book_ids.*'] = ['integer', 'exists:books,id', 'distinct'];
            $rules['access_folder_id'] = ['required_if:access_scope_type,folder', 'nullable', 'integer'];
            $rules['access_max_uses'] = ['nullable', 'integer', 'min:1', 'max:1000'];
            $rules['access_expires_at'] = ['nullable', 'date', "after_or_equal:{$todayWib}"];
            $rules['code_expires_at'] = ['nullable', 'date', "after_or_equal:{$todayWib}"];
            $rules['access_code_label'] = ['nullable', 'string', 'max:150'];
        } elseif ($mode === 'existing') {
            $rules['existing_access_code_id'] = ['required', 'integer', 'exists:book_access_codes,id'];
        } elseif ($mode === 'skip') {
            $rules['skip_access_code_reason'] = ['required', 'string', 'min:3', 'max:255'];
        }

        return Validator::make($input, $rules, [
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
            'access_code_mode.required' => 'Pilih opsi kode akses e-book sebelum menyimpan pengiriman.',
            'access_code_mode.in' => 'Pilihan mode kode akses e-book tidak valid.',
            'access_scope_type.required' => 'Pilih cakupan e-book (per buku atau per folder).',
            'access_book_ids.required_if' => 'Pilih minimal satu e-book untuk dibuatkan kode.',
            'access_folder_id.required_if' => 'Pilih folder e-book untuk dibuatkan kode.',
            'access_expires_at.after_or_equal' => 'Tanggal aktif akses e-book minimal hari ini.',
            'code_expires_at.after_or_equal' => 'Batas klaim kode minimal hari ini.',
            'existing_access_code_id.required' => 'Pilih kode akses e-book yang masih siap dipakai.',
            'existing_access_code_id.exists' => 'Kode akses e-book yang dipilih tidak ditemukan.',
            'skip_access_code_reason.required' => 'Isi alasan jika pengiriman tidak menyertakan kode e-book.',
            'skip_access_code_reason.min' => 'Alasan tanpa kode e-book minimal 3 karakter.',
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
        $prefix = 'SHP-' . now('Asia/Jakarta')->format('Ymd') . '-';

        $lastCode = CppShipment::where('shipment_code', 'like', $prefix . '%')
            ->orderByDesc('shipment_code')
            ->lockForUpdate()
            ->value('shipment_code');

        $next = 1;
        if ($lastCode && preg_match('/(\d+)$/', $lastCode, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
    public function sendEbookEmail(CppShipment $shipment)
    {
        // Cek peserta
        $student = $shipment->student;

        if (
            !$student || $student->trashed() ||
            $student->role !== 'murid' ||
            !filter_var($student->email, FILTER_VALIDATE_EMAIL)
        ) {

            return back()->withErrors([
                'ebook_email' => 'Email peserta tidak valid.',
            ]);
        }

        // Cek pengiriman tanpa e-book
        if ($shipment->skip_access_code) {
            return back()->withErrors([
                'ebook_email' => 'Pengiriman ini tidak memerlukan kode E-book.',
            ]);
        }

        // Cegah pengiriman ulang
        if (
            $shipment->ebook_email_status === 'sent' &&
            $shipment->ebook_email_sent_to === $student->email
        ) {

            return back()->withErrors([
                'ebook_email' => 'Email E-book sudah dikirim.',
            ]);
        }

        // Ambil kode yang masih dapat diklaim
        $codes = DB::table('book_access_codes')
            ->where('cpp_shipment_id', $shipment->id)
            ->where('is_active', true)
            ->whereColumn('used_count', '<', 'max_uses')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->where(function ($query) {
                $query->whereNull('access_expires_at')
                    ->orWhere('access_expires_at', '>', now());
            })
            ->pluck('code');

        if ($codes->isEmpty()) {
            return back()->withErrors([
                'ebook_email' => 'Tidak ada kode akses E-book yang valid.',
            ]);
        }

        $mailer = config('mail.default');

        $simulation = $mailer === 'log';

        // Simulasi hanya untuk development
        if ($simulation && !app()->environment('local', 'testing')) {
            return back()->withErrors([
                'ebook_email' => 'Simulasi email hanya diizinkan pada development.',
            ]);
        }

        if (!in_array($mailer, ['smtp', 'log'], true)) {
            return back()->withErrors([
                'ebook_email' => 'Mail driver belum didukung.',
            ]);
        }

        // Simulasi tidak mencatat kode akses asli ke log
        $recipient = $simulation
            ? 'test@example.com'
            : $student->email;

        $name = $simulation ? 'Peserta Test' : $student->name;

        $codeText = $simulation
            ? 'TEST-XXXX-XXXX'
            : $codes->implode("\n");

        $link = route('learning.books.index');

        $body = "Halo, {$name}!\n\n"
            . "Berikut kode akses E-book Anda:\n\n"
            . $codeText
            . "\n\nSilakan login ke LMS dan klaim kode buku."
            . "\n{$link}\n\n"
            . "Terima kasih.\nKukche Languages";

        try {

            Mail::mailer($mailer)->raw($body, function ($message) use ($recipient) {

                $message->to($recipient)
                    ->subject('Akses E-book Kukche Languages');

            });

        } catch (\Throwable $e) {

            $shipment->update([
                'ebook_email_status' => 'failed',
            ]);

            return back()->withErrors([
                'ebook_email' => 'Pengiriman email gagal. Periksa konfigurasi mail.',
            ]);
        }

        // Update status email
        $shipment->update([
            'ebook_email_status' => $simulation ? 'simulated' : 'sent',
            'ebook_email_sent_at' => $simulation ? null : now(),
            'ebook_email_sent_to' => $simulation ? null : $recipient,
        ]);

        return back()->with(
            'success',
            $simulation
            ? 'Simulasi email E-book berhasil.'
            : 'Email E-book berhasil dikirim.'
        );
    }
}

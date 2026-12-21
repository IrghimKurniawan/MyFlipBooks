<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\MarketingRecord;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $allowedRoles = [
            'wrm',
            'aa',
            'manager_marketing',
            'marketing_so',
            'marketing_sc',
            'marketing_sosmed',
        ];
        abort_unless(in_array($user->role, $allowedRoles, true), 403, 'Akses ditolak.');

        $activeTab = $request->get('tab', 'peserta_baru');
        $platformFilter = $request->get('platform');

        $baseQuery = MarketingRecord::query()->latest();

        $totalPesertaBaru = (clone $baseQuery)->where('record_type', 'student_registration')->count();
        $totalLeads = (clone $baseQuery)->whereIn('record_type', ['lead', 'student_registration'])->count();
        $totalClosing = (clone $baseQuery)->where(function ($q) {
            $q->where('record_type', 'closing')->orWhere('is_closing', true);
        })->count();
        $closingRate = $totalLeads > 0 ? round(($totalClosing / $totalLeads) * 100, 1) : 0;

        $totalAfterSales = (clone $baseQuery)->where('record_type', 'after_sales')->count();
        $totalVisitors = (clone $baseQuery)->where('record_type', 'visitor')->count();
        $totalCorpTrial = (clone $baseQuery)->where('record_type', 'corporate_trial')->count();

        $pesertaBaruList = (clone $baseQuery)
            ->where('record_type', 'student_registration')
            ->limit(100)->get();

        $leadsList = (clone $baseQuery)
            ->whereIn('record_type', ['lead', 'student_registration'])
            ->when($platformFilter, fn ($q) => $q->where('platform_source', $platformFilter))
            ->limit(100)->get();

        $closingList = (clone $baseQuery)
            ->where(function ($q) {
                $q->where('record_type', 'closing')->orWhere('is_closing', true);
            })
            ->limit(100)->get();

        $afterSalesList = (clone $baseQuery)->where('record_type', 'after_sales')->limit(100)->get();
        $visitorsList = (clone $baseQuery)->where('record_type', 'visitor')->limit(100)->get();
        $corpTrialList = (clone $baseQuery)->where('record_type', 'corporate_trial')->limit(100)->get();

        
        $cppBooksList = collect();
        $lessonPlansList = collect();

        foreach (['\App\Models\CppBook', '\App\Models\Book'] as $bookModel) {
            if (class_exists($bookModel)) {
                try {
                    $cppBooksList = $bookModel::query()->latest()->limit(15)->get();
                    break;
                } catch (\Throwable $e) {
                }
            }
        }
        if ($cppBooksList->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('cpp_books')) {
            $cppBooksList = \Illuminate\Support\Facades\DB::table('cpp_books')->latest('id')->limit(15)->get();
        } elseif ($cppBooksList->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('books')) {
            $cppBooksList = \Illuminate\Support\Facades\DB::table('books')->latest('id')->limit(15)->get();
        }

        foreach (['\App\Models\LessonPlan', '\App\Models\CppLessonPlan'] as $lpModel) {
            if (class_exists($lpModel)) {
                try {
                    $lessonPlansList = $lpModel::query()->latest()->limit(15)->get();
                    break;
                } catch (\Throwable $e) {
                }
            }
        }
        if ($lessonPlansList->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('lesson_plans')) {
            $lessonPlansList = \Illuminate\Support\Facades\DB::table('lesson_plans')->latest('id')->limit(15)->get();
        } elseif ($lessonPlansList->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('cpp_lesson_plans')) {
            $lessonPlansList = \Illuminate\Support\Facades\DB::table('cpp_lesson_plans')->latest('id')->limit(15)->get();
        }
        
        $cppBooksList = collect();
        $lessonPlansList = collect();

        foreach (['\App\Models\CppBook', '\App\Models\Book'] as $bookModel) {
            if (class_exists($bookModel)) {
                try {
                    $cppBooksList = $bookModel::query()->latest()->limit(15)->get();
                    break;
                } catch (\Throwable $e) {
                }
            }
        }
        if ($cppBooksList->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('cpp_books')) {
            $cppBooksList = \Illuminate\Support\Facades\DB::table('cpp_books')->latest('id')->limit(15)->get();
        } elseif ($cppBooksList->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('books')) {
            $cppBooksList = \Illuminate\Support\Facades\DB::table('books')->latest('id')->limit(15)->get();
        }

        foreach (['\App\Models\LessonPlan', '\App\Models\CppLessonPlan'] as $lpModel) {
            if (class_exists($lpModel)) {
                try {
                    $lessonPlansList = $lpModel::query()->latest()->limit(15)->get();
                    break;
                } catch (\Throwable $e) {
                }
            }
        }
        if ($lessonPlansList->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('lesson_plans')) {
            $lessonPlansList = \Illuminate\Support\Facades\DB::table('lesson_plans')->latest('id')->limit(15)->get();
        } elseif ($lessonPlansList->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('cpp_lesson_plans')) {
            $lessonPlansList = \Illuminate\Support\Facades\DB::table('cpp_lesson_plans')->latest('id')->limit(15)->get();
        }

        $cppItemsList = collect();
        foreach ($cppBooksList as $b) {
            $cppItemsList->push((object) [
                'item_type' => 'Buku',
                'title' => $b->title ?? ($b->name ?? ($b->book_title ?? '-')),
                'meta' => trim(($b->language_program ?? ($b->program ?? ($b->language ?? '-'))) . (!empty($b->level) ? ' - ' . $b->level : '')),
            ]);
        }
        foreach ($lessonPlansList as $lp) {
            $cppItemsList->push((object) [
                'item_type' => 'Lesson Plan',
                'title' => $lp->title ?? ($lp->name ?? ($lp->topic ?? '-')),
                'meta' => trim(($lp->program ?? ($lp->language_program ?? ($lp->level ?? ($lp->description ?? '-'))))),
            ]);
        }
                $assignedStudents = \Illuminate\Support\Facades\Schema::hasTable('marketing_records')
            ? \App\Models\MarketingRecord::query()
                ->where('record_type', 'student_registration')
                ->where('status', 'siap_assign')
                ->whereNotNull('language_1')
                ->whereNotNull('registered_branch_1')
                ->where(function ($q) {
                    $q->where('sent_to_role', 'like', '%aa%')
                        ->orWhere('assigned_roles', 'like', '%aa%');
                })
                ->latest('sent_at')
                ->latest('id')
                ->limit(100)
                ->get()
            : collect();

        return view('dashboards.marketing', compact(
            'user',
            'activeTab',
            'platformFilter',
            'assignedStudents',
            'totalPesertaBaru',
            'totalLeads',
            'totalClosing',
            'closingRate',
            'totalAfterSales',
            'totalVisitors',
            'totalCorpTrial',
            'pesertaBaruList',
            'cppItemsList',
            'cppBooksList',
            'lessonPlansList',
            'leadsList',
            'closingList',
            'afterSalesList',
            'visitorsList',
            'corpTrialList'
        ));
    }

    public function createStudentForm(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'manager_marketing', 403, 'Akses ditolak. Khusus Manager Marketing.');

        $pendingStudents = MarketingRecord::where('record_type', 'student_registration')
            ->latest('id')
            ->limit(100)
            ->get();

        $showManualForm = $request->boolean('manual');

        return view('marketing.daftar-peserta-baru', [
            'user' => $user,
            'peserta' => null,
            'isEdit' => false,
            'pendingStudents' => $pendingStudents,
            'showManualForm' => $showManualForm,
        ]);
    }

    public function storeStudentForm(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'manager_marketing', 403, 'Akses ditolak. Khusus Manager Marketing.');

        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'gender' => 'required|string|max:30',
            'mobile' => 'required|string|max:40',
            'email' => 'required|email|max:150',
            'address' => 'required|string|max:1000',
            'city' => 'required|string|max:100',
            'post_code' => 'required|string|max:25',
            'birth_date' => 'required|date',
            'place_of_birth' => 'required|string|max:100',
            'national_id' => 'required|string|max:60',
            'activate_parent_account' => 'nullable|boolean',
            'whatsapp_number' => 'nullable|string|max:40',
            'known_from' => 'nullable|string|max:150',
            'purpose_of_study' => 'nullable|string|max:150',
            'why_choose_kukche' => 'nullable|string|max:1000',
            'any_basics' => 'nullable|string|max:100',
            'age' => 'required|integer|min:1|max:120',
            'learning_mode' => 'required|string|max:30',
            'class_tier' => 'required|string|max:40',
            'registration_date' => 'required|date',
            'institution_name' => 'nullable|string|max:150',
            'language_1' => 'required|string|max:80',
            'program_1' => 'required|string|max:100',
            'speed_1' => 'required|string|max:80',
            'package_type_1' => 'required|string|max:100',
            'registered_branch_1' => 'required|string|max:100',
            'level' => 'required|string|max:80',
            'start_date' => 'required|date',
            'schedule' => 'required|string|max:150',
            'source_information' => 'nullable|string|max:150',
            'religion' => 'required|string|max:60',
            'parent_name' => 'required|string|max:120',
            'parent_number' => 'required|string|max:40',
        ]);

        $fullName = trim($validated['first_name'] . ' ' . $validated['last_name']);
        $programSummary = trim($validated['language_1'] . ' - ' . $validated['program_1'] . ' (' . $validated['level'] . ')');
        $waNumber = !empty($validated['whatsapp_number']) ? $validated['whatsapp_number'] : $validated['mobile'];
        $contactSummary = $validated['mobile'] . ($waNumber !== $validated['mobile'] ? ' / WA: ' . $waNumber : '');

        MarketingRecord::create([
            'record_type' => 'student_registration',
            'marketing_role' => $user->role,
            'created_by' => $user->id,
            'full_name' => $fullName,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'gender' => $validated['gender'],
            'phone' => $validated['mobile'],
            'whatsapp_number' => $waNumber,
            'email' => $validated['email'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'post_code' => $validated['post_code'],
            'birth_date' => $validated['birth_date'],
            'place_of_birth' => $validated['place_of_birth'],
            'national_id' => $validated['national_id'],
            'activate_parent_account' => $request->boolean('activate_parent_account'),
            'known_from' => $validated['known_from'] ?? null,
            'purpose_of_study' => $validated['purpose_of_study'] ?? null,
            'why_choose_kukche' => $validated['why_choose_kukche'] ?? null,
            'any_basics' => $validated['any_basics'] ?? null,
            'age' => $validated['age'],
            'learning_mode' => $validated['learning_mode'],
            'class_tier' => $validated['class_tier'],
            'registration_date' => $validated['registration_date'],
            'institution_name' => $validated['institution_name'] ?? null,
            'language_1' => $validated['language_1'],
            'program_1' => $validated['program_1'],
            'speed_1' => $validated['speed_1'],
            'package_type_1' => $validated['package_type_1'],
            'registered_branch_1' => $validated['registered_branch_1'],
            'level' => $validated['level'],
            'start_date' => $validated['start_date'],
            'schedule' => $validated['schedule'],
            'source_information' => $validated['source_information'] ?? null,
            'religion' => $validated['religion'],
            'parent_name' => $validated['parent_name'],
            'parent_number' => $validated['parent_number'],
            'branch' => $validated['registered_branch_1'],
            'language_program' => $programSummary,
            'platform_source' => $validated['known_from'] ?: ($validated['source_information'] ?: 'Student Academic System'),
            'event_date' => $validated['registration_date'],
            'status' => 'registered',
            'notes' => $contactSummary,
        ]);

        return redirect()
            ->route('marketing.dashboard', ['tab' => 'peserta_baru'])
            ->with('success', 'Data peserta baru (' . $fullName . ') berhasil disimpan.');
    }

    public function editStudentForm(Request $request, $id)
    {
        $user = $request->user();
        abort_unless($user->role === 'manager_marketing', 403, 'Akses ditolak. Khusus Manager Marketing.');

        $peserta = MarketingRecord::where('record_type', 'student_registration')->findOrFail($id);

        return view('marketing.daftar-peserta-baru', [
            'user' => $user,
            'peserta' => $peserta,
            'isEdit' => true,
        ]);
    }

    public function updateStudentForm(Request $request, $id)
    {
        $user = $request->user();
        abort_unless($user->role === 'manager_marketing', 403, 'Akses ditolak. Khusus Manager Marketing.');

        $peserta = MarketingRecord::where('record_type', 'student_registration')->findOrFail($id);

        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'gender' => 'required|string|max:30',
            'mobile' => 'required|string|max:40',
            'email' => 'required|email|max:150',
            'address' => 'required|string|max:1000',
            'city' => 'required|string|max:100',
            'post_code' => 'required|string|max:25',
            'birth_date' => 'required|date',
            'place_of_birth' => 'required|string|max:100',
            'national_id' => 'required|string|max:60',
            'activate_parent_account' => 'nullable|boolean',
            'whatsapp_number' => 'nullable|string|max:40',
            'known_from' => 'nullable|string|max:150',
            'purpose_of_study' => 'nullable|string|max:150',
            'why_choose_kukche' => 'nullable|string|max:1000',
            'any_basics' => 'nullable|string|max:100',
            'age' => 'required|integer|min:1|max:120',
            'learning_mode' => 'required|string|max:30',
            'class_tier' => 'required|string|max:40',
            'registration_date' => 'required|date',
            'institution_name' => 'nullable|string|max:150',
            'language_1' => 'required|string|max:80',
            'program_1' => 'required|string|max:100',
            'speed_1' => 'required|string|max:80',
            'package_type_1' => 'required|string|max:100',
            'registered_branch_1' => 'required|string|max:100',
            'level' => 'required|string|max:80',
            'start_date' => 'required|date',
            'schedule' => 'required|string|max:150',
            'source_information' => 'nullable|string|max:150',
            'religion' => 'required|string|max:60',
            'parent_name' => 'required|string|max:120',
            'parent_number' => 'required|string|max:40',
        ]);

        $fullName = trim($validated['first_name'] . ' ' . $validated['last_name']);
        $programSummary = trim($validated['language_1'] . ' - ' . $validated['program_1'] . ' (' . $validated['level'] . ')');
        $waNumber = !empty($validated['whatsapp_number']) ? $validated['whatsapp_number'] : $validated['mobile'];
        $contactSummary = $validated['mobile'] . ($waNumber !== $validated['mobile'] ? ' / WA: ' . $waNumber : '');

        $peserta->update([
            'full_name' => $fullName,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'gender' => $validated['gender'],
            'phone' => $validated['mobile'],
            'whatsapp_number' => $waNumber,
            'email' => $validated['email'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'post_code' => $validated['post_code'],
            'birth_date' => $validated['birth_date'],
            'place_of_birth' => $validated['place_of_birth'],
            'national_id' => $validated['national_id'],
            'activate_parent_account' => $request->boolean('activate_parent_account'),
            'known_from' => $validated['known_from'] ?? null,
            'purpose_of_study' => $validated['purpose_of_study'] ?? null,
            'why_choose_kukche' => $validated['why_choose_kukche'] ?? null,
            'any_basics' => $validated['any_basics'] ?? null,
            'age' => $validated['age'],
            'learning_mode' => $validated['learning_mode'],
            'class_tier' => $validated['class_tier'],
            'registration_date' => $validated['registration_date'],
            'institution_name' => $validated['institution_name'] ?? null,
            'language_1' => $validated['language_1'],
            'program_1' => $validated['program_1'],
            'speed_1' => $validated['speed_1'],
            'package_type_1' => $validated['package_type_1'],
            'registered_branch_1' => $validated['registered_branch_1'],
            'level' => $validated['level'],
            'start_date' => $validated['start_date'],
            'schedule' => $validated['schedule'],
            'source_information' => $validated['source_information'] ?? null,
            'religion' => $validated['religion'],
            'parent_name' => $validated['parent_name'],
            'parent_number' => $validated['parent_number'],
            'branch' => $validated['registered_branch_1'],
            'language_program' => $programSummary,
            'platform_source' => $validated['known_from'] ?: ($validated['source_information'] ?: 'Student Academic System'),
            'event_date' => $validated['registration_date'],
            'notes' => $contactSummary,
        ]);

        return redirect()
            ->route('marketing.dashboard', ['tab' => 'peserta_baru'])
            ->with('success', 'Data peserta (' . $fullName . ') berhasil diperbarui.');
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $canWrite = in_array($user->role, [
            'wrm',
            'aa',
            'manager_marketing',
            'marketing_so',
            'marketing_sc',
            'marketing_sosmed',
        ], true);
        abort_unless($canWrite, 403, 'Akses ditolak.');

        $validated = $request->validate([
            'record_type' => 'required|in:student_registration,lead,closing,after_sales,visitor,corporate_trial',
            'full_name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:150',
            'birth_date' => 'nullable|date',
            'branch' => 'nullable|string|max:80',
            'language_program' => 'nullable|string|max:80',
            'platform_source' => 'nullable|string|max:60',
            'organization_name' => 'nullable|string|max:120',
            'participant_count' => 'nullable|integer|min:1|max:10000',
            'event_date' => 'nullable|date',
            'status' => 'nullable|string|max:50',
            'is_closing' => 'nullable|boolean',
            'closing_amount' => 'nullable|numeric|min:0',
            'survey_rating' => 'nullable|integer|min:1|max:5',
            'notes' => 'nullable|string|max:2000',
        ]);

        $recordType = $validated['record_type'];
        $isClosing = $request->boolean('is_closing') || $recordType === 'closing';

        MarketingRecord::create([
            'record_type' => $recordType,
            'marketing_role' => str_starts_with($user->role, 'marketing_') || $user->role === 'manager_marketing'
                ? $user->role
                : 'manager_marketing',
            'created_by' => $user->id,
            'full_name' => $validated['full_name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'branch' => $validated['branch'] ?? null,
            'language_program' => $validated['language_program'] ?? null,
            'platform_source' => $validated['platform_source'] ?? 'Lainnya',
            'organization_name' => $validated['organization_name'] ?? null,
            'participant_count' => $validated['participant_count'] ?? null,
            'event_date' => $validated['event_date'] ?? now()->toDateString(),
            'status' => $validated['status'] ?? ($isClosing ? 'closing' : 'new'),
            'is_closing' => $isClosing,
            'closing_amount' => $validated['closing_amount'] ?? null,
            'survey_rating' => $validated['survey_rating'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $tabMap = [
            'student_registration' => 'peserta_baru',
            'lead' => 'leads',
            'closing' => 'closing',
            'after_sales' => 'after_sales',
            'visitor' => 'visitors',
            'corporate_trial' => 'corporate_trial',
        ];

        return redirect()
            ->route('marketing.dashboard', ['tab' => $tabMap[$recordType] ?? 'peserta_baru'])
            ->with('success', 'Data marketing berhasil disimpan.');
    }
}
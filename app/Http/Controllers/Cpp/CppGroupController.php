<?php

namespace App\Http\Controllers\Cpp;

use App\Http\Controllers\Controller;
use App\Models\CppGroup;
use App\Models\CppGroupOption;
use App\Models\MarketingRecord;
use App\Models\User;
use App\Services\CppActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CppGroupController extends Controller
{
    private function groupOptions(string $category, ?string $current = null): array
    {
        $options = CppGroupOption::where('category', $category)
            ->orderBy('name')
            ->pluck('name')
            ->toArray();

        // Pertahankan pilihan lama saat edit grup
        if (
            $current !== null &&
            $current !== '' &&
            !in_array($current, $options, true)
        ) {
            $options[] = $current;
        }

        return $options;
    }

    public function index(Request $request)
    {
        $activeBranch = trim((string) $request->input('branch', ''));
        $selectedStudentRecord = null;

        if ($request->filled('student_record') && Schema::hasTable('marketing_records')) {
            $selectedStudentRecord = MarketingRecord::where('record_type', 'student_registration')
                ->find($request->integer('student_record'));

            if ($activeBranch === '' && $selectedStudentRecord) {
                $activeBranch = trim((string) ($selectedStudentRecord->registered_branch_1 ?? $selectedStudentRecord->branch ?? ''));
            }
        }

        $groupsQuery = CppGroup::with([
            'teacher:id,name,email,language,is_active,access_expires_at',
            'student:id,name,email,language,is_active,access_expires_at',
        ]);

        if ($activeBranch !== '') {
            $groupsQuery->where('branch', $activeBranch);
        }

        $groups = $groupsQuery->latest()->paginate(15)->withQueryString();

        $branchOptions = CppGroupOption::where('category', 'branch')
            ->orderBy('name')
            ->pluck('name');

        $studentEmails = $groups->getCollection()
            ->pluck('student.email')
            ->filter()
            ->map(fn ($e) => Str::lower(trim((string) $e)))
            ->unique()
            ->values();

        $studentRecordsByEmail = collect();
        if ($studentEmails->isNotEmpty() && Schema::hasTable('marketing_records')) {
            $studentRecordsByEmail = MarketingRecord::where('record_type', 'student_registration')
                ->whereIn(DB::raw('LOWER(TRIM(email))'), $studentEmails)
                ->orderByDesc('id')
                ->get()
                ->keyBy(fn ($r) => Str::lower(trim((string) $r->email)));
        }

        return view('princecpp.groups.index', compact(
            'groups',
            'activeBranch',
            'selectedStudentRecord',
            'branchOptions',
            'studentRecordsByEmail'
        ));
    }

    public function create(Request $request)
    {
        $prefillRecord = null;
        if ($request->filled('student_record') && Schema::hasTable('marketing_records')) {
            $prefillRecord = MarketingRecord::where('record_type', 'student_registration')
                ->find($request->integer('student_record'));
        }

        $prefillBranch = trim((string) (
            $request->input('branch')
            ?: ($prefillRecord?->registered_branch_1 ?? $prefillRecord?->branch ?? '')
        ));

        $prefillStartDate = trim((string) (
            $request->input('start_date')
            ?: (optional($prefillRecord?->start_date ?? $prefillRecord?->event_date)?->format('Y-m-d') ?? '')
        ));

        $lookupEmail = trim((string) ($request->input('email') ?: ($prefillRecord?->email ?? '')));
        $matchedStudentId = null;
        if ($lookupEmail !== '') {
            $matchedStudentId = User::where('role', 'murid')
                ->whereRaw('LOWER(email) = ?', [Str::lower($lookupEmail)])
                ->value('id');
        }

        $rawLang = Str::lower(trim((string) ($prefillRecord?->language_1 ?? $prefillRecord?->language_program ?? '')));
        $langMap = [
            'english' => 'en', 'inggris' => 'en', 'en' => 'en',
            'japanese' => 'ja', 'jepang' => 'ja', 'ja' => 'ja', 'jp' => 'ja',
            'korean' => 'ko', 'korea' => 'ko', 'ko' => 'ko', 'kr' => 'ko',
            'mandarin' => 'zh', 'chinese' => 'zh', 'zh' => 'zh', 'cn' => 'zh',
            'arabic' => 'ar', 'arab' => 'ar', 'ar' => 'ar',
            'german' => 'de', 'jerman' => 'de', 'de' => 'de',
            'french' => 'fr', 'prancis' => 'fr', 'fr' => 'fr',
            'indonesian' => 'id', 'indonesia' => 'id', 'id' => 'id',
            'bipa' => 'bipa',
            'russian' => 'ru', 'rusia' => 'ru', 'ru' => 'ru',
            'spanish' => 'es', 'spanyol' => 'es', 'es' => 'es',
            'italian' => 'it', 'italia' => 'it', 'it' => 'it',
            'dutch' => 'nl', 'belanda' => 'nl', 'nl' => 'nl',
        ];
        $prefillLanguage = $langMap[$rawLang] ?? ($rawLang !== '' ? $rawLang : null);

        $prefillClassType = trim((string) ($prefillRecord?->class_tier ?? $prefillRecord?->program_1 ?? ''));

        return $this->form(new CppGroup(), [
            'prefillRecord' => $prefillRecord,
            'prefillBranch' => $prefillBranch !== '' ? $prefillBranch : null,
            'prefillStartDate' => $prefillStartDate !== '' ? $prefillStartDate : null,
            'prefillLanguage' => $prefillLanguage,
            'prefillClassType' => $prefillClassType !== '' ? $prefillClassType : null,
            'matchedStudentId' => $matchedStudentId,
        ]);
    }

    public function edit(CppGroup $group)
    {
        return $this->form($group);
    }

    public function store(Request $request)
    {
        $data = $this->validateGroup($request);
        $data['created_by'] = $request->user()->id;

        CppActivityLogger::save(new CppGroup(), $data);

        return redirect()->route('princecpp.groups.index')
            ->with('success', 'Grup berhasil dibuat.');
    }

    public function update(Request $request, CppGroup $group)
    {
        CppActivityLogger::save(
            $group,
            $this->validateGroup($request, $group)
        );

        return redirect()->route('princecpp.groups.index')
            ->with('success', 'Grup berhasil diperbarui.');
    }

    public function generateFromStudent(Request $request, int $recordId)
    {
        if (!Schema::hasTable('marketing_records')) {
            return redirect()->route('princecpp.groups.index')
                ->with('error', 'Tabel data peserta baru tidak tersedia.');
        }

        $record = MarketingRecord::where('record_type', 'student_registration')
            ->findOrFail($recordId);

        $email = trim((string) ($record->email ?? ''));
        $student = $email !== ''
            ? User::where('role', 'murid')->whereRaw('LOWER(email) = ?', [Str::lower($email)])->first()
            : null;

        $branchRaw = trim((string) ($record->registered_branch_1 ?? $record->branch ?? ''));
        $branches = $this->groupOptions('branch');
        $branch = collect($branches)->first(fn ($b) => Str::lower($b) === Str::lower($branchRaw))
            ?? ($branches[0] ?? $branchRaw);

        $classTypes = $this->groupOptions('class_type');
        $classRaw = trim((string) ($record->class_tier ?? $record->program_1 ?? ''));
        $classType = collect($classTypes)->first(fn ($c) => Str::lower($c) === Str::lower($classRaw))
            ?? ($classTypes[0] ?? 'Reguler');

        $rawLang = Str::lower(trim((string) ($record->language_1 ?? $record->language_program ?? '')));
        $langMap = [
            'english' => 'en', 'inggris' => 'en', 'en' => 'en',
            'japanese' => 'ja', 'jepang' => 'ja', 'ja' => 'ja', 'jp' => 'ja',
            'korean' => 'ko', 'korea' => 'ko', 'ko' => 'ko', 'kr' => 'ko',
            'mandarin' => 'zh', 'chinese' => 'zh', 'zh' => 'zh', 'cn' => 'zh',
            'arabic' => 'ar', 'arab' => 'ar', 'ar' => 'ar',
            'german' => 'de', 'jerman' => 'de', 'de' => 'de',
            'french' => 'fr', 'prancis' => 'fr', 'fr' => 'fr',
            'indonesian' => 'id', 'indonesia' => 'id', 'id' => 'id',
            'bipa' => 'bipa',
            'russian' => 'ru', 'rusia' => 'ru', 'ru' => 'ru',
            'spanish' => 'es', 'spanyol' => 'es', 'es' => 'es',
            'italian' => 'it', 'italia' => 'it', 'it' => 'it',
            'dutch' => 'nl', 'belanda' => 'nl', 'nl' => 'nl',
        ];
        $languages = $this->groupLanguages();
        $language = $langMap[$rawLang] ?? (array_key_exists($rawLang, $languages) ? $rawLang : array_key_first($languages));

        $teacher = User::where('role', 'pengajar')
            ->when($language, fn ($q) => $q->where('language', $language))
            ->orderBy('id')
            ->first()
            ?? User::where('role', 'pengajar')->orderBy('id')->first();

        if (!$student || !$teacher || $branch === '') {
            return redirect()->route('princecpp.groups.create', [
                'branch' => $branchRaw,
                'student_record' => $record->id,
                'email' => $email,
                'start_date' => optional($record->start_date ?? ($record->event_date ?? $record->registration_date))->format('Y-m-d'),
            ])->with('warning', 'Akun LMS murid/pengajar atau cabang belum lengkap. Lengkapi lalu klik Simpan Grup.');
        }

        $startDate = optional($record->start_date ?? ($record->event_date ?? $record->registration_date))
            ->format('Y-m-d')
            ?: now()->format('Y-m-d');

        $languageCodes = [
            'en' => 'ENG', 'ja' => 'JP', 'ko' => 'KR', 'zh' => 'CN', 'ar' => 'AR',
            'de' => 'DE', 'fr' => 'FR', 'id' => 'ID', 'bipa' => 'BIPA', 'ru' => 'RU',
            'es' => 'SPN', 'it' => 'IT', 'nl' => 'NL', 'ref' => 'REF',
        ];

        $shortName = function ($name) {
            $words = preg_split('/\s+/u', trim((string) $name));
            while (count($words) > 1 && in_array(strtoupper(rtrim(end($words), '.')), ['JR', 'JUNIOR', 'SR', 'SENIOR', 'II', 'III', 'IV'])) {
                array_pop($words);
            }
            return end($words);
        };

        $parts = array_map(function ($part) {
            return Str::upper(str_replace('/', '-', preg_replace('/\s+/u', ' ', trim((string) $part))));
        }, [
            $branch,
            $languageCodes[$language] ?? $language,
            mb_substr(trim($classType), 0, 1),
            Carbon::parse($startDate)->format('ymd'),
            $shortName($teacher->name),
            $shortName($student->name),
        ]);

        $groupName = implode('/', $parts);

        if (CppGroup::where('name', $groupName)->exists()) {
            return redirect()->route('princecpp.groups.index', [
                'branch' => $branch,
                'student_record' => $record->id,
            ])->with('info', "Grup {$groupName} sudah ada.");
        }

        $data = [
            'name' => $groupName,
            'branch' => $branch,
            'language' => $language,
            'class_type' => $classType,
            'start_date' => $startDate,
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
            'created_by' => $request->user()->id,
        ];

        CppActivityLogger::save(new CppGroup(), $data);

        return redirect()->route('princecpp.groups.index', [
            'branch' => $branch,
            'student_record' => $record->id,
        ])->with('success', "Grup {$groupName} berhasil di-generate otomatis.");
    }
    public function destroy(CppGroup $group)
    {
        CppActivityLogger::delete($group);

        return redirect()->route('princecpp.groups.index')
            ->with('success', 'Grup berhasil dihapus.');
    }

    private function groupLanguages(): array
    {
        return array_diff_key(
            config('folder.languages', []),
            ['ref' => true]
        );
    }

    private function form(CppGroup $group, array $prefill = [])
    {
        $columns = [
            'id',
            'name',
            'email',
            'language',
            'is_active',
            'access_expires_at',
        ];

        $teachers = User::where('role', 'pengajar')
            ->orderBy('name')
            ->get($columns);

        $students = User::where('role', 'murid')
            ->orderBy('name')
            ->get($columns);

        $groupLanguages = $this->groupLanguages();

        $prefillRecord = $prefill['prefillRecord'] ?? null;
        $prefillBranch = $prefill['prefillBranch'] ?? null;
        $prefillStartDate = $prefill['prefillStartDate'] ?? null;
        $prefillLanguage = $prefill['prefillLanguage'] ?? null;
        $prefillClassType = $prefill['prefillClassType'] ?? null;
        $matchedStudentId = $prefill['matchedStudentId'] ?? null;

        $branches = $this->groupOptions('branch', $group->branch ?: $prefillBranch);
        $classTypes = $this->groupOptions('class_type', $group->class_type ?: $prefillClassType);

        if ($prefillLanguage && !array_key_exists($prefillLanguage, $groupLanguages)) {
            $prefillLanguage = null;
        }

        return view('princecpp.groups.form', compact(
            'group',
            'teachers',
            'students',
            'groupLanguages',
            'branches',
            'classTypes',
            'prefillRecord',
            'prefillBranch',
            'prefillStartDate',
            'prefillLanguage',
            'prefillClassType',
            'matchedStudentId'
        ));
    }

    private function validateGroup(
        Request $request,
        ?CppGroup $group = null
    ): array {
        $languages = $this->groupLanguages();

        $data = $request->validate([
            'branch' => [
                'required',
                'string',
                'max:80',
                Rule::in(
                    $this->groupOptions('branch', $group?->branch)
                ),
            ],
            'language' => [
                'required',
                'string',
                Rule::in(array_keys($languages)),
            ],
            'class_type' => [
                'required',
                'string',
                'max:80',
                Rule::in(
                    $this->groupOptions('class_type', $group?->class_type)
                ),
            ],
            'start_date' => [
                'required',
                'date_format:Y-m-d',
            ],
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'pengajar')
                    ->whereNull('deleted_at'),
            ],
            'student_id' => [
                'required',
                'integer',
                'different:teacher_id',
                Rule::exists('users', 'id')
                    ->where('role', 'murid')
                    ->whereNull('deleted_at'),
            ],
        ]);

        $teacher = User::where('role', 'pengajar')
            ->find($data['teacher_id']);

        $student = User::where('role', 'murid')
            ->find($data['student_id']);

        if (!$teacher || !$student) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Akun pengajar atau peserta tidak tersedia.',
            ]);
        }

        // ==========================
        // GENERATE NAMA GRUP OTOMATIS
        // ==========================

        $languageCodes = [
            'en' => 'ENG',
            'ja' => 'JP',
            'ko' => 'KR',
            'zh' => 'CN',
            'ar' => 'AR',
            'de' => 'DE',
            'fr' => 'FR',
            'id' => 'ID',
            'bipa' => 'BIPA',
            'ru' => 'RU',
            'es' => 'SPN',
            'it' => 'IT',
            'nl' => 'NL',
            'ref' => 'REF',
        ];

        $shortName = function ($name) {
            $words = preg_split('/\s+/u', trim($name));

            while (
                count($words) > 1 && in_array(
                    strtoupper(rtrim(end($words), '.')),
                    ['JR', 'JUNIOR', 'SR', 'SENIOR', 'II', 'III', 'IV']
                )
            ) {
                array_pop($words);
            }

            return end($words);
        };

        $parts = [
            $data['branch'],
            $languageCodes[$data['language']] ?? $data['language'],
            mb_substr(trim($data['class_type']), 0, 1),
            Carbon::parse($data['start_date'])->format('ymd'),
            $shortName(User::findOrFail($data['teacher_id'])->name),
            $shortName(User::findOrFail($data['student_id'])->name),
        ];

        $parts = array_map(function ($part) {
            $part = trim((string) $part);
            $part = preg_replace('/\s+/u', ' ', $part);
            $part = str_replace('/', '-', $part);

            return Str::upper($part);
        }, $parts);

        $data['name'] = implode('/', $parts);

        if (Str::length($data['name']) > 255) {
            throw ValidationException::withMessages([
                'name' => 'Nama grup melebihi 255 karakter. Persingkat cabang atau jenis kelas.',
            ]);
        }

        return $data;
    }
}

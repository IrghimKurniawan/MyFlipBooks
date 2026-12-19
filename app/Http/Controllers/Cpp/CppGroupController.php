<?php

namespace App\Http\Controllers\Cpp;

use App\Http\Controllers\Controller;
use App\Models\CppGroup;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\CppGroupOption;
use App\Services\CppActivityLogger;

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
    public function index()
    {
        $groups = CppGroup::with([
            'teacher:id,name,email,language,is_active,access_expires_at',
            'student:id,name,email,language,is_active,access_expires_at',
        ])
            ->latest()
            ->paginate(15);

        return view('princecpp.groups.index', compact('groups'));
    }

    public function create()
    {
        return $this->form(new CppGroup());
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

    private function form(CppGroup $group)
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
        $branches = $this->groupOptions('branch', $group->branch);

        $classTypes = $this->groupOptions('class_type', $group->class_type);

        return view('princecpp.groups.form', compact(
            'group',
            'teachers',
            'students',
            'groupLanguages',
            'branches',
            'classTypes'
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
            \Carbon\Carbon::parse($data['start_date'])->format('ymd'),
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
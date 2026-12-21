<?php

namespace App\Http\Controllers;

use App\Models\MarketingRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MuridProfileController extends Controller
{
    public function show(Request $request)
    {
        $student = $request->user();
        $languages = config('folder.languages', []);

        $languageName = $languages[$student->language]
            ?? $student->language
            ?? 'Belum ditentukan';

        $marketingRecord = MarketingRecord::where('record_type', 'student_registration')
            ->where(function ($q) use ($student) {
                $q->where('email', $student->email)
                    ->orWhere('full_name', $student->name);
            })
            ->latest('id')
            ->first();

        $needsOnboarding = $this->isProfileIncomplete($student, $marketingRecord);

        return view('murid.profile', compact(
            'student',
            'languageName',
            'marketingRecord',
            'needsOnboarding'
        ));
    }

    public function update(Request $request)
    {
        $student = $request->user();

        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'gender' => 'required|string|max:30',
            'mobile' => 'required|string|max:40',
            'email' => 'required|email|max:150',
            'address' => 'required|string|max:1000',
            'city' => 'required|string|max:100',
            'post_code' => 'nullable|string|max:25',
            'birth_date' => 'required|date',
            'place_of_birth' => 'required|string|max:100',
            'national_id' => 'required|string|max:60',
            'religion' => 'nullable|string|max:60',
            'institution_name' => 'nullable|string|max:150',
            'parent_name' => 'nullable|string|max:120',
            'parent_number' => 'nullable|string|max:40',
            'activate_parent_account' => 'nullable|boolean',
            'whatsapp_number' => 'nullable|string|max:40',
            'any_basics' => 'nullable|string|max:150',
            'purpose_of_study' => 'nullable|string|max:250',
            'why_choose_kukche' => 'nullable|string|max:1000',
        ]);

        $fullName = trim($validated['first_name'] . ' ' . $validated['last_name']);
        $age = Carbon::parse($validated['birth_date'])->age;
        $waNumber = !empty($validated['whatsapp_number'])
            ? $validated['whatsapp_number']
            : $validated['mobile'];
        $contactSummary = $validated['mobile'] . ($waNumber !== $validated['mobile'] ? ' / WA: ' . $waNumber : '');

        $student->update([
            'name' => $fullName,
            'email' => $validated['email'],
        ]);

        $existing = MarketingRecord::where('record_type', 'student_registration')
            ->where(function ($q) use ($student, $validated) {
                $q->where('email', $student->email)
                    ->orWhere('email', $validated['email']);
            })
            ->latest('id')
            ->first();

        $payload = [
            'record_type' => 'student_registration',
            'full_name' => $fullName,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'gender' => $validated['gender'],
            'phone' => $validated['mobile'],
            'whatsapp_number' => $waNumber,
            'email' => $validated['email'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'post_code' => $validated['post_code'] ?? null,
            'birth_date' => $validated['birth_date'],
            'age' => $age,
            'place_of_birth' => $validated['place_of_birth'],
            'national_id' => $validated['national_id'],
            'religion' => $validated['religion'] ?? null,
            'institution_name' => $validated['institution_name'] ?? null,
            'parent_name' => $validated['parent_name'] ?? null,
            'parent_number' => $validated['parent_number'] ?? null,
            'activate_parent_account' => $request->boolean('activate_parent_account'),
            'any_basics' => $validated['any_basics'] ?? null,
            'purpose_of_study' => $validated['purpose_of_study'] ?? null,
            'why_choose_kukche' => $validated['why_choose_kukche'] ?? null,
            'notes' => $contactSummary,
        ];

        if ($existing) {
            if (empty($existing->status) || $existing->status === 'draft') {
                $payload['status'] = 'menunggu_marketing';
            }
            $existing->update($payload);
        } else {
            $payload['created_by'] = $student->id;
            $payload['marketing_role'] = 'student_onboarding';
            $payload['status'] = 'menunggu_marketing';
            $payload['event_date'] = now()->toDateString();
            MarketingRecord::create($payload);
        }

        return redirect()
            ->route('murid.dashboard')
            ->with('success', 'Profil berhasil dilengkapi dan otomatis diteruskan ke tim Marketing.');
    }

    private function isProfileIncomplete($student, ?MarketingRecord $record): bool
    {
        if (!$record) {
            return true;
        }

        return empty($record->national_id)
            || empty($record->birth_date)
            || empty($record->phone)
            || empty($record->address);
    }
}
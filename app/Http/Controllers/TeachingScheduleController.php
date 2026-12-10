<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TeachingScheduleController extends Controller
{
    private function ensureStaffAccess(): void
    {
        $role = strtolower((string) (auth()->user()->role ?? ''));
        abort_unless(in_array($role, ['wrm', 'aa', 'admin'], true), 403, 'Akses khusus WRM dan AA.');
    }

    public function index()
    {
        $this->ensureStaffAccess();

        $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
        $langCol = collect(['language', 'bahasa', 'teaching_language', 'subject', 'department'])
            ->first(fn ($c) => in_array($c, $userCols, true));

        $selectCols = ['id', 'name', 'email'];
        if ($langCol) {
            $selectCols[] = $langCol;
        }

        $schedules = Schema::hasTable('teaching_schedules')
            ? DB::table('teaching_schedules')
                ->orderBy('schedule_date')
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
            : collect();

        $rawTeachers = User::where('role', 'pengajar')
            ->orderBy('name')
            ->get($selectCols);

        $teachers = $rawTeachers->map(function ($t) use ($langCol, $schedules) {
            $teacherSchedules = $schedules->filter(function ($s) use ($t) {
                return (int) $s->teacher_id === (int) $t->id
                    || Str::lower(trim((string) $s->teacher_name)) === Str::lower(trim((string) $t->name));
            })->values();

            $langFromUser = $langCol ? trim((string) ($t->{$langCol} ?? '')) : '';
            if ($langFromUser === '' && $teacherSchedules->isNotEmpty()) {
                $langFromUser = trim((string) ($teacherSchedules->first()->language ?? ''));
            }

            return [
                'id'              => $t->id,
                'name'            => $t->name,
                'email'           => $t->email,
                'language'        => $langFromUser !== '' ? strtoupper($langFromUser) : '',
                'schedules_count' => $teacherSchedules->count(),
                'schedules'       => $teacherSchedules->map(fn ($s) => [
                    'id'            => $s->id,
                    'language'      => $s->language,
                    'day_of_week'   => (int) $s->day_of_week,
                    'schedule_date' => $s->schedule_date,
                    'start_time'    => $s->start_time,
                    'end_time'      => $s->end_time,
                    'class_name'    => $s->class_name,
                    'valid_until'   => $s->valid_until,
                ])->values()->all(),
            ];
        })->values();

        return view('schedules.index', compact('teachers', 'schedules'));
    }

    public function import(Request $request)
    {
        $this->ensureStaffAccess();

        $validated = $request->validate([
            'replace_existing' => 'nullable|boolean',
            'selected_teacher_id' => 'required|integer|exists:users,id',
            'selected_language' => 'nullable|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.teacher_name' => 'nullable|string|max:255',
            'items.*.language' => 'nullable|string|max:100',
            'items.*.day_of_week' => 'required|integer|min:0|max:6',
            'items.*.schedule_date' => 'nullable|date',
            'items.*.start_time' => 'required|string|max:10',
            'items.*.end_time' => 'required|string|max:10',
            'items.*.class_name' => 'required|string|max:255',
            'items.*.topic' => 'nullable|string|max:255',
            'items.*.book_title' => 'nullable|string|max:255',
            'items.*.student_count' => 'nullable|integer|min:1|max:200',
            'items.*.valid_until' => 'nullable|date',
        ]);

        $teacher = User::where('role', 'pengajar')->findOrFail((int) $validated['selected_teacher_id']);
        $forcedLanguage = !empty($validated['selected_language'])
            ? strtoupper(trim($validated['selected_language']))
            : null;

        DB::transaction(function () use ($validated, $teacher, $forcedLanguage) {
            if (!empty($validated['replace_existing'])) {
                DB::table('teaching_schedules')
                    ->where('teacher_id', $teacher->id)
                    ->orWhere('teacher_name', $teacher->name)
                    ->delete();
            }

            $now = now();
            $rowsToInsert = [];

            foreach ($validated['items'] as $item) {
                $langVal = $forcedLanguage ?: strtoupper(trim((string) ($item['language'] ?? 'UMUM')));

                $rowsToInsert[] = [
                    'teacher_id'    => $teacher->id,
                    'teacher_name'  => $teacher->name,
                    'language'      => $langVal,
                    'day_of_week'   => (int) $item['day_of_week'],
                    'schedule_date' => $item['schedule_date'] ?? null,
                    'valid_until'   => $item['valid_until'] ?? null,
                    'start_time'    => $item['start_time'],
                    'end_time'      => $item['end_time'],
                    'class_name'    => trim($item['class_name']),
                    'topic'         => $item['topic'] ?? ('Bahasa ' . $langVal),
                    'book_title'    => $item['book_title'] ?? ('Modul ' . $langVal),
                    'student_count' => (int) ($item['student_count'] ?? 1),
                    'uploaded_by'   => auth()->id(),
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }

            foreach (array_chunk($rowsToInsert, 200) as $chunk) {
                DB::table('teaching_schedules')->insert($chunk);
            }
        });

        return response()->json([
            'success' => true,
            'message' => count($validated['items']) . ' sesi jadwal untuk ' . $teacher->name . ' berhasil disimpan!',
        ]);
    }

    public function destroy($id)
    {
        $this->ensureStaffAccess();

        DB::table('teaching_schedules')->where('id', $id)->delete();

        return back()->with('success', 'Sesi jadwal berhasil dihapus.');
    }

    public function clearTeacher($teacherId)
    {
        $this->ensureStaffAccess();

        $teacher = User::findOrFail($teacherId);
        DB::table('teaching_schedules')
            ->where('teacher_id', $teacher->id)
            ->orWhere('teacher_name', $teacher->name)
            ->delete();

        return back()->with('success', 'Seluruh jadwal milik ' . $teacher->name . ' berhasil dikosongkan.');
    }

    public function clearAll()
    {
        $this->ensureStaffAccess();

        DB::table('teaching_schedules')->truncate();

        return back()->with('success', 'Seluruh data jadwal berhasil dikosongkan.');
    }
}

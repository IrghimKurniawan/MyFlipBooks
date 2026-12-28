<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\MarketingRecord;
use Illuminate\Http\Request;

class ScDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = MarketingRecord::where('record_type', 'student_registration')
            ->latest('id');

        if ($request->filled('branch')) {
            $query->where('branch', $request->string('branch')->toString());
        }

        if ($request->filled('q')) {
            $search = trim($request->string('q')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $students = $query->limit(200)->get();

        $total = $students->count();
        $draftSc = $students->where('workflow_status', 'draft_sc')->count();
        $pendingMarketing = $students->where('workflow_status', 'pending_marketing')->count();
        $assignedCpp = $students->where('workflow_status', 'assigned_cpp')->count();
        $approvedCpp = $students->where('workflow_status', 'approved_cpp')->count();

        $branches = [
            'Pajajaran',
            'Sholeh Iskandar',
            'Pondok Indah',
            'Fatmawati',
            'Taman Palem',
            'Kelapa Gading',
            'Riau',
            'Paskal',
            'Taman Soka',
        ];

        return view('marketing.sc-dashboard', compact(
            'user',
            'students',
            'total',
            'draftSc',
            'pendingMarketing',
            'assignedCpp',
            'approvedCpp',
            'branches'
        ));
    }

    public function sendToManager(Request $request, int $id)
    {
        $student = MarketingRecord::where('record_type', 'student_registration')->findOrFail($id);

        $student->workflow_status = 'pending_marketing';
        $student->save();

        return back()->with('success', "Data {$student->name} berhasil dikirim ke Manager Marketing.");
    }
}

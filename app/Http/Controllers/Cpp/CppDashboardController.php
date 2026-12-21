<?php

namespace App\Http\Controllers\Cpp;

use App\Http\Controllers\Controller;
use App\Models\CppBookStock;
use App\Models\CppGroup;
use App\Models\User;

class CppDashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'totalBooks' => CppBookStock::count(),

            'totalStock' => CppBookStock::sum('ending_stock'),

            'lowStock' => CppBookStock::whereColumn(
                'ending_stock',
                '<=',
                'minimum_stock'
            )->count(),

            'totalGroups' => CppGroup::count(),

            'totalTeachers' => User::where('role', 'pengajar')->count(),

            'totalStudents' => User::where('role', 'murid')->count(),
        ];

        $lowStockBooks = CppBookStock::whereColumn(
            'ending_stock',
            '<=',
            'minimum_stock'
        )
            ->orderBy('ending_stock')
            ->limit(5)
            ->get();

                $assignedStudents = \Illuminate\Support\Facades\Schema::hasTable('marketing_records')
            ? \App\Models\MarketingRecord::query()
                ->where('record_type', 'student_registration')
                ->where('status', 'siap_assign')
                ->whereNotNull('language_1')
                ->whereNotNull('registered_branch_1')
                ->where(function ($q) {
                    $q->where('sent_to_role', 'like', '%cpp%')
                        ->orWhere('assigned_roles', 'like', '%cpp%');
                })
                ->latest('sent_at')
                ->latest('id')
                ->limit(100)
                ->get()
            : collect();

        return view('dashboards.princecpp', compact(
            'stats',
            'lowStockBooks',
            'assignedStudents'
        ));
    }
}
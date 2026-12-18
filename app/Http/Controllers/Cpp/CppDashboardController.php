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

        return view('dashboards.princecpp', compact(
            'stats',
            'lowStockBooks'
        ));
    }
}
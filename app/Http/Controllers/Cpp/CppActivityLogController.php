<?php

namespace App\Http\Controllers\Cpp;

use App\Http\Controllers\Controller;
use App\Models\CppActivityLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CppActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $modules = [
            'stock' => 'Stok Buku',
            'group' => 'Kelola Grup',
        ];

        $actions = [
            'create' => 'Tambah',
            'update' => 'Update',
            'delete' => 'Hapus',
            'import' => 'Import',
        ];

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'module' => ['nullable', Rule::in(array_keys($modules))],
            'action' => ['nullable', Rule::in(array_keys($actions))],
        ]);

        $search = trim($filters['search'] ?? '');
        $module = $filters['module'] ?? '';
        $action = $filters['action'] ?? '';

        $query = CppActivityLog::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('subject_label', 'like', '%' . $search . '%')
                    ->orWhere('actor_name', 'like', '%' . $search . '%');
            });
        }

        if ($module !== '') {
            $query->where('module', $module);
        }

        if ($action !== '') {
            $query->where('action', $action);
        }

        $logs = $query->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('princecpp.activities.index', compact(
            'logs',
            'search',
            'module',
            'action',
            'modules',
            'actions'
        ));
    }
}
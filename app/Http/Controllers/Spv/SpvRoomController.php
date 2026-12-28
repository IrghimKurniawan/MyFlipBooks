<?php

namespace App\Http\Controllers\Spv;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\CppGroupOption;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpvRoomController extends Controller
{
    public function index(Request $request)
    {
        $branches = CppGroupOption::where('category', 'branch')
            ->orderBy('name')
            ->get();

        $validated = $request->validate([
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('cpp_group_options', 'id')
                    ->where('category', 'branch'),
            ],
        ]);

        $selectedBranch = $validated['branch_id'] ?? null;

        $rooms = Room::with('branch')
            ->whereHas('branch', function ($query) {
                $query->where('category', 'branch');
            })
            ->when($selectedBranch, function ($query) use ($selectedBranch) {
                $query->where('branch_id', $selectedBranch);
            })
            ->orderBy('branch_id')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('spv.rooms.index', compact(
            'rooms',
            'branches',
            'selectedBranch'
        ));
    }
}
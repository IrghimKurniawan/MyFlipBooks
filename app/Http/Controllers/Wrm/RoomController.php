<?php

namespace App\Http\Controllers\Wrm;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\CppGroupOption;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    // ============================
    // DATA RUANGAN
    // ============================

    public function index()
    {
        $rooms = Room::with('branch')
            ->orderBy('branch_id')
            ->orderBy('name')
            ->paginate(15);

        $branches = CppGroupOption::where('category', 'branch')
            ->orderBy('name')
            ->get();

        return view('wrm.rooms.index', compact(
            'rooms',
            'branches'
        ));
    }

    // ============================
    // TAMBAH RUANGAN
    // ============================

    public function store(Request $request)
    {
        $validated = $this->validateRoom($request);

        Room::create($validated);

        return back()->with(
            'success',
            'Ruangan berhasil ditambahkan.'
        );
    }

    // ============================
    // UPDATE RUANGAN
    // ============================

    public function update(Request $request, Room $room)
    {
        $validated = $this->validateRoom($request, $room);

        $room->update($validated);

        return back()->with(
            'success',
            'Data ruangan berhasil diperbarui.'
        );
    }

    // ============================
    // HAPUS RUANGAN
    // ============================

    public function destroy(Room $room)
    {
        $room->delete();

        return back()->with(
            'success',
            'Ruangan berhasil dihapus.'
        );
    }

    // ============================
    // VALIDASI DATA
    // ============================

    private function validateRoom(
        Request $request,
        ?Room $room = null
    ): array {

        $branch = $request->validate([
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('cpp_group_options', 'id')
                    ->where('category', 'branch'),
            ],
        ]);

        $uniqueCode = Rule::unique('rooms', 'code')
            ->where('branch_id', $branch['branch_id']);

        if ($room) {
            $uniqueCode->ignore($room->id);
        }

        return $request->validate([
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('cpp_group_options', 'id')
                    ->where('category', 'branch'),
            ],

            'code' => [
                'required',
                'string',
                'max:50',
                $uniqueCode,
            ],

            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'capacity' => [
                'required',
                'integer',
                'min:1',
            ],

            'is_active' => [
                'required',
                'boolean',
            ],

        ], [
            'branch_id.required' => 'Cabang wajib dipilih.',
            'branch_id.exists' => 'Cabang tidak ditemukan.',
            'code.required' => 'Kode ruangan wajib diisi.',
            'code.unique' => 'Kode ruangan sudah digunakan pada cabang ini.',
            'name.required' => 'Nama ruangan wajib diisi.',
            'capacity.required' => 'Kapasitas wajib diisi.',
            'capacity.min' => 'Kapasitas minimal 1 orang.',
        ]);
    }
}
<?php

namespace App\Http\Controllers\Wrm;

use App\Http\Controllers\Controller;
use App\Models\CppGroupOption;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class CppGroupOptionController extends Controller
{
    //
    public function index()
    {
        $categories = CppGroupOption::CATEGORIES;
        $options = CppGroupOption::orderBy('name')
            ->get()->groupBy('category');

        return view('wrm.cpp-master.index', compact('categories', 'options'));
    }

    public function store(Request $request)
    {
        $category = $request->validate([
            'category' => [
                'required',
                Rule::in(array_keys(CppGroupOption::CATEGORIES)),
            ],
        ])['category'];

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('cpp_group_options', 'name')->where('category', $category),
            ],
        ]);
        CppGroupOption::create([
            'category' => $category,
            'name' => $data['name'],
        ]);

        return back()->with('success', 'Data berhasil ditambahkan.');
    }
    public function update(Request $request, CppGroupOption $option)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('cpp_group_options', 'name')->where('category', $option->category)
                    ->ignore($option->id),
            ],
        ]);
        $option->update($data);
        return back()->with('success', 'Data berhasil diperbarui.');

    }
    public function destroy(CppGroupOption $option)
    {
        $option->delete();
        return back()->with('success','data berhasil di hapus');
    }
}

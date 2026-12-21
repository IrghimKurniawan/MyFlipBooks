<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MuridProfileController extends Controller
{
    //
    public function show(Request $request)
    {
        //
        $student = $request->user();
        $languages = config('folder.languages', []);

        $languageName = $languages[$student->language]
            ?? $student->language
            ?? 'Belum ditentukan';

        return view('murid.profile', compact(
            'student',
            'languageName'
        ));
        // Assuming the user is authenticated and represents the student
    }
}

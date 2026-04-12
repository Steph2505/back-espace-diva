<?php

namespace App\Http\Controllers;

use App\Models\Unite;
use Illuminate\Http\Request;

class UniteController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(['nom' => 'required|string|max:80|unique:unites,nom']);
        $unite = Unite::create(['nom' => $request->nom]);

        if ($request->expectsJson()) {
            return response()->json(['id' => $unite->id, 'nom' => $unite->nom]);
        }

        return back()->with('success', 'Unité créée.');
    }
}

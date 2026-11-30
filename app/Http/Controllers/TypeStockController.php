<?php

namespace App\Http\Controllers;

use App\Models\TypeStock;
use Illuminate\Http\Request;

class TypeStockController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nom'         => 'required|string|max:80|unique:type_stocks,nom',
            'description' => 'nullable|string|max:255',
        ]);

        $type = TypeStock::create($data);

        if ($request->expectsJson()) {
            return response()->json(['id' => $type->id, 'nom' => $type->nom, 'description' => $type->description], 201);
        }

        return back()->with('success', 'Type de stock créé.');
    }
}

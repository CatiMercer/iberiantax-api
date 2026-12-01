<?php

namespace App\Http\Controllers;

use App\Models\Property;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    public function store(Request $request)
    {
        // Referencia en mayúsculas antes de validar: así "abc" y "ABC" son la misma
        if (is_string($request->input('cadastral_reference'))) {
            $request->merge([
                'cadastral_reference' => strtoupper($request->input('cadastral_reference')),
            ]);
        }
        // Si algo no cumple las reglas, Laravel responde 422 con los errores
        // y no se ejecuta el resto del método.
        $data = $request->validate([
            // 20 caracteres exactamente, no acepta ñ, tildes o simbolos y si existe la rechaza
            'cadastral_reference' => ['required', 'string', 'size:20', 'alpha_num:ascii', 'unique:properties'],
            // máximo 255 caracteres
            'address' => ['required', 'string', 'max:255'],
        ]);

        $property = Property::create($data);

        return response()->json($property, 201); // 201 = Created
    }
}

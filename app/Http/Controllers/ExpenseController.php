<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    // Laravel busca el inmueble por el {property} de la URL.
    // Si no existe, responde 404.
    public function store(Request $request, Property $property)
    {
        
        
        
        $data = $request->validate([
            // Controla que la categoría sea una de las 6 admitidas
            'category' => ['required', Rule::in(Expense::CATEGORIES)],
            // gt: 0 exige que el importe sea mayor que 0 y admite dos decimales
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            // impide fechas futuras
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        // Crea el gasto ya enlazado con este inmueble (rellena property_id solo)
        $expense = $property->expenses()->create([
            'category' => $data['category'],
            'amount_cents' => (int) round($data['amount'] * 100), // euros -> céntimos
            'date' => $data['date'],
            'description' => $data['description'] ?? null,
        ]);

        return response()->json($expense, 201);
    }
}

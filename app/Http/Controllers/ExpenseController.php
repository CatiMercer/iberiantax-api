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
            // Euros a centimos: 0.29 -> 28.9999 -> 29
            'amount_cents' => (int) round($data['amount'] * 100),
            'date' => $data['date'],
            'description' => $data['description'] ?? null,
        ]);

        // Si se ha creado responde 201
        return response()->json($expense, 201);
    }


    public function summary(Request $request, Property $property)
    {
        // El año es opcional y no puede ser futuro
        $request->validate([
            'year' => ['nullable', 'integer', 'min:1900', 'max:' . now()->year],
        ]);

        // Si no viene el año, se toma el actual
        $year = (int) $request->input('year', now()->year);

        // Una sola consulta: todos los gastos de este inmueble en ese año
        $expenses = $property->expenses()->whereYear('date', $year)->get();

        // Total por categoría (en céntimos). Todas aparecen, con 0 si no hay gastos.
        $totals = [];
        foreach (Expense::CATEGORIES as $category) {
            $totals[$category] = $expenses->where('category', $category)->sum('amount_cents');
        }

        return response()->json([
            'property_id' => $property->id,
            'year' => $year,
            'expenses' => $expenses,
            // array_map aplica la conversión de cnt. a € por categoría
            'totals_by_category' => array_map(fn ($cents) => number_format($cents / 100, 2, '.', ''), $totals),
            'total' => number_format(array_sum($totals) / 100, 2, '.', ''),
        ]);
    }
}

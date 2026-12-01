<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    // Categorías válidas de gastos
    const CATEGORIES = ['ibi', 'comunidad', 'seguro', 'reparaciones',
'suministros', 'intereses_hipoteca'];

    // Campos que se pueden rellenar
    protected $fillable = ['category', 'amount_cents', 'date', 'description'];

    // Formato fecha
    protected $casts = ['date' => 'date:Y-m-d'];

    // En el JSON se muestra "amount" en euros en lugar de "amount_cents"
    protected $appends = ['amount'];  // añade 'amount' al JSON
    protected $hidden = ['amount_cents'];  // oculta 'amount_cents' en el JSON

    public function getAmountAttribute()
    {
        // 45085 -> 450.85
        return number_format($this->amount_cents / 100, 2, '.', '');
    }
}

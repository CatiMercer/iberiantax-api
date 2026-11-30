<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    // Indica los campos que se pueden rellenar
    protected $fillable = ['cadastral_reference', 'address'];

    // Un inmueble puede tener muchos gastos
    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }
}

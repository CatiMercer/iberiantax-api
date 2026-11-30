<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    // Indicca los campos que se pueden rellenar
    protected $fillable = ['cadastral_reference', 'address'];
}

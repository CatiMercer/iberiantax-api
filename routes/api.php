<?php

use App\Http\Controllers\PropertyController;
use Illuminate\Support\Facades\Route;

// Aquí van las rutas de la API


Route::post('/properties', [PropertyController::class, 'store']);

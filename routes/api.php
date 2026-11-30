<?php

use App\Http\Controllers\PropertyController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExpenseController;

// Aquí van las rutas de la API


Route::post('/properties', [PropertyController::class, 'store']);

Route::post('/properties/{property}/expenses', [ExpenseController::class, 'store']);

Route::get('/properties/{property}/expense-summary', [ExpenseController::class, 'summary']);
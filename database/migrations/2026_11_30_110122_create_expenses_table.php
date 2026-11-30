<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            // A qué inmueble pertenece el gasto
            // constrained: enlaza el gasto con un inmueble existente
            // cascadeOnDelete: si se borra el inmueble, se borran sus gastos
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            // Categoría del gasto
            $table->string('category');
            // Importe en céntimos: 123,45 € se guarda como 12345
            $table->unsignedInteger('amount_cents');
            // Fecha del gasto
            $table->date('date');
            // Descripción opcional = nullable
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};

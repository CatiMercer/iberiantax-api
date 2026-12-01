<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Caso de uso 3: GET /api/properties/{property}/expense-summary?year=
class ExpenseSummaryTest extends TestCase
{
    use RefreshDatabase;

    private Property $property;

    // Se ejecuta antes de cada test: Crea un inmueble
    protected function setUp(): void
    {
        parent::setUp();
        $this->property = Property::create(['cadastral_reference' => '9872023VH5797S0001WX', 'address' => 'Calle Mayor 1']);
    }

    // Crear un gasto directamente en la base de datos (NO PASA POR API)
    private function createExpense(string $category, int $cents, string $date): void
    {
        $this->property->expenses()->create(['category' => $category, 'amount_cents' => $cents, 'date' => $date]);
    }

    // comprueba las sumas y que la categoria sin gastos sale 0.00
    public function test_suma_los_gastos_por_categoria_y_el_total(): void
    {
        $this->createExpense('ibi', 45075, '2025-06-30');
        $this->createExpense('comunidad', 12050, '2025-01-15');
        $this->createExpense('comunidad', 12050, '2025-04-15');

        $this->getJson("/api/properties/{$this->property->id}/expense-summary?year=2025")
            ->assertStatus(200)
            ->assertJsonPath('year', 2025)
            ->assertJsonCount(3, 'expenses')
            ->assertJsonPath('totals_by_category.ibi', '450.75')
            ->assertJsonPath('totals_by_category.comunidad', '241.00')
            ->assertJsonPath('totals_by_category.seguro', '0.00')
            ->assertJsonPath('total', '691.75');
    }

    // comprueba que solo muestra el año pedido
    public function test_solo_incluye_los_gastos_del_anio_pedido(): void
    {
        $this->createExpense('reparaciones', 100, '2024-12-31');   // año anterior: no cuenta
        $this->createExpense('reparaciones', 1000, '2025-01-01');  // primer día: cuenta
        $this->createExpense('reparaciones', 10000, '2025-12-31'); // último día: cuenta

        $this->getJson("/api/properties/{$this->property->id}/expense-summary?year=2025")
            ->assertJsonCount(2, 'expenses')    
            ->assertJsonPath('totals_by_category.reparaciones', '110.00')
            ->assertJsonPath('total', '110.00');
    }

    // comprueba que usa el año actual si no se indica
    public function test_usa_el_anio_actual_si_no_se_indica(): void
    {
        $this->createExpense('seguro', 30000, now()->format('Y-m-d'));

        $this->getJson("/api/properties/{$this->property->id}/expense-summary")
            ->assertStatus(200)
            ->assertJsonPath('year', now()->year)
            ->assertJsonPath('total', '300.00');
    }

    // comprueba que no suma los gastos de otro inmueble
    public function test_no_mezcla_gastos_de_otros_inmuebles(): void
    {
        $other = Property::create(['cadastral_reference' => '1234567AB1234C0001DE', 'address' => 'Otra calle']);
        $other->expenses()->create(['category' => 'ibi', 'amount_cents' => 99900, 'date' => '2025-05-01']);
        $this->createExpense('ibi', 20000, '2025-05-01');

        $this->getJson("/api/properties/{$this->property->id}/expense-summary?year=2025")
            ->assertJsonPath('total', '200.00');
    }

    // Comprueba que si el inmueble no existe devuelve 404
    public function test_responde_404_si_el_inmueble_no_existe(): void
    {
        $this->getJson('/api/properties/999/expense-summary')->assertStatus(404);
    }

    // Prueba con un año no válido, tiene que devolver 422
    public function test_rechaza_un_anio_invalido(): void
    {
        $url = "/api/properties/{$this->property->id}/expense-summary";

        $this->getJson($url . '?year=abc')->assertStatus(422)->assertJsonValidationErrors(['year']);
        $this->getJson($url . '?year=' . (now()->year + 1))->assertStatus(422)->assertJsonValidationErrors(['year']); // futuro
    }
}
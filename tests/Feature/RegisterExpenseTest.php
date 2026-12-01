<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Caso de uso 2: POST /api/properties/{property}/expenses
class RegisterExpenseTest extends TestCase
{
    use RefreshDatabase;

    private Property $property;

    // se ejecuta antes de cada test: crea un inmueble para usarlo
    protected function setUp(): void
    {
        parent::setUp();
        $this->property = Property::create(['cadastral_reference' => '9872023VH5797S0001WX', 'address' => 'Calle Mayor 1']);
    }

    // crea la url
    private function url(): string
    {
        return "/api/properties/{$this->property->id}/expenses";
    }

    // Prueba de registrar un gasto
    public function test_registra_un_gasto(): void
    {
        // simula la petición POST
        $this->postJson($this->url(), [
            'category' => 'ibi',
            'amount' => 450.75,
            'date' => '2025-06-30',
            'description' => 'Recibo IBI',
        ])
            ->assertStatus(201)
            ->assertJsonPath('category', 'ibi')
            ->assertJsonPath('amount', '450.75')
            ->assertJsonPath('date', '2025-06-30');

        // comprueba que existe la fila con 'amount_cents' en la base de datos
        $this->assertDatabaseHas('expenses', ['property_id' => $this->property->id, 'amount_cents' => 45075]);
    }

    // Comprueba que si el inmueble no existe devuelve 404
    public function test_responde_404_si_el_inmueble_no_existe(): void
    {
        $this->postJson('/api/properties/999/expenses', ['category' => 'ibi', 'amount' => 10, 'date' => '2025-06-30'])
            ->assertStatus(404);
    }

    // Comprueba que si faltan datos obligatorios devuelve 422
    public function test_rechaza_si_faltan_campos_obligatorios(): void
    {
        $this->postJson($this->url(), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category', 'amount', 'date']);
    }

    // Prueba con una categoría que no existe
    public function test_rechaza_una_categoria_que_no_existe(): void
    {
        $this->postJson($this->url(), ['category' => 'gasolina', 'amount' => 10, 'date' => '2025-06-30'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category']);
    }

    // Prueba tres casos de importe inválido
    public function test_rechaza_un_importe_invalido(): void
    {
        // Igual a 0
        $this->postJson($this->url(), ['category' => 'ibi', 'amount' => 0, 'date' => '2025-06-30'])
            ->assertStatus(422)->assertJsonValidationErrors(['amount']);

        // Negativo
        $this->postJson($this->url(), ['category' => 'ibi', 'amount' => -5, 'date' => '2025-06-30'])
            ->assertStatus(422)->assertJsonValidationErrors(['amount']);

        // Más de 2 decimales
        $this->postJson($this->url(), ['category' => 'ibi', 'amount' => '10.123', 'date' => '2025-06-30'])
            ->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    // Prueba con una fecha futura
    public function test_rechaza_una_fecha_futura(): void
    {
        // Fecha de mañana, sea el dia que sea
        $tomorrow = now()->addDay()->format('Y-m-d');

        $this->postJson($this->url(), ['category' => 'ibi', 'amount' => 10, 'date' => $tomorrow])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date']);

        // comprueba que no se ha añadido el gasto
        $this->assertDatabaseCount('expenses', 0);
    }

    // Prueba de fecha con formato inválido
    public function test_rechaza_una_fecha_con_formato_invalido(): void
    {
        $this->postJson($this->url(), ['category' => 'ibi', 'amount' => 10, 'date' => '30/06/2025'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
    }
}
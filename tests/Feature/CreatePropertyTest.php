<?php

namespace Tests\Feature;

use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Caso de uso 1: POST /api/properties
class CreatePropertyTest extends TestCase
{
    use RefreshDatabase; // base de datos vacía en cada test

    // comprueba el 201, el JSON devuelto y si la fila se guarda en la BD.
    public function test_crea_un_inmueble(): void
    {
        // simula una petición POST
        $response = $this->postJson('/api/properties', [
            'cadastral_reference' => '9872023VH5797S0001WX',
            'address' => 'Calle Mayor 1, Madrid',
        ]);

        // comprueba el código éxito y los campos del JSON
        $response->assertStatus(201)
            ->assertJsonPath('cadastral_reference', '9872023VH5797S0001WX')
            ->assertJsonPath('address', 'Calle Mayor 1, Madrid');

        // comprueba que exista la fila en la BD
        $this->assertDatabaseHas('properties', ['cadastral_reference' => '9872023VH5797S0001WX']);
    }

    // Comprueba que no enviar nada da error
    public function test_rechaza_si_faltan_campos_obligatorios(): void
    {
        $this->postJson('/api/properties', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cadastral_reference', 'address']);
    }

    // Prueba dos casos de referencia inválida
    public function test_rechaza_una_referencia_con_formato_invalido(): void
    {
        // 19 caracteres
        $this->postJson('/api/properties', ['cadastral_reference' => '9872023VH5797S0001W', 'address' => 'Calle Mayor 1'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cadastral_reference']);

        // 20 caracteres, pero con símbolos
        $this->postJson('/api/properties', ['cadastral_reference' => '9872023-VH5797S-0001', 'address' => 'Calle Mayor 1'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cadastral_reference']);
    }

    // Crea un inmueble en la BD y luego prueba de volver a crearla
    public function test_rechaza_una_referencia_duplicada(): void
    {
        Property::create(['cadastral_reference' => '9872023VH5797S0001WX', 'address' => 'Calle Mayor 1']);

        $this->postJson('/api/properties', ['cadastral_reference' => '9872023VH5797S0001WX', 'address' => 'Otra calle'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cadastral_reference']);

        // comprueba que no se ha creado, solo tiene que haber una fila
        $this->assertDatabaseCount('properties', 1);
    }

    // Comprueba que una referencia en minúsculas se acepta y se guarda en mayúsculas
    public function test_guarda_la_referencia_en_mayusculas(): void
    {
        $this->postJson('/api/properties', ['cadastral_reference' => '9872023vh5797s0001wx', 'address' => 'Calle Mayor 1'])
            ->assertStatus(201)
            ->assertJsonPath('cadastral_reference', '9872023VH5797S0001WX');
    }

    // Comprueba que la misma referencia en minúsculas cuenta como duplicada
    public function test_rechaza_una_referencia_duplicada_en_minusculas(): void
    {
        Property::create(['cadastral_reference' => '9872023VH5797S0001WX', 'address' => 'Calle Mayor 1']);

        $this->postJson('/api/properties', ['cadastral_reference' => '9872023vh5797s0001wx', 'address' => 'Otra calle'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cadastral_reference']);
    }

    // Prueba con una dirección de más de 255 caracteres
    public function test_rechaza_una_direccion_de_mas_de_255_caracteres(): void
    {
        $this->postJson('/api/properties', ['cadastral_reference' => '9872023VH5797S0001WX', 'address' => str_repeat('a', 256)])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['address']);
    }
}
<?php

namespace Database\Factories;

use App\Models\Arbol;
use App\Models\Fuente;
use App\Models\Registro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Registro>
 */
class RegistroFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\App\Models\Registro>
     */
    protected $model = Registro::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'altura' => fake()->randomFloat(2, 1, 30),
            'diametro_a_p' => fake()->randomFloat(2, 5, 100),
            'arbol_id' => Arbol::factory(),
            'fuente_id' => Fuente::factory(),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Arbol;
use App\Models\Especie;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Arbol>
 */
class ArbolFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\App\Models\Arbol>
     */
    protected $model = Arbol::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lat' => fake()->latitude(-40, -30),
            'lng' => fake()->longitude(-65, -55),
            'calle' => fake()->streetName(),
            'calle_altura' => fake()->numberBetween(1, 5000),
            'especie_id' => Especie::factory(),
        ];
    }

    /**
     * Indicate that the tree was removed.
     */
    public function removido(): static
    {
        return $this->state(fn () => ['removido' => '1']);
    }
}

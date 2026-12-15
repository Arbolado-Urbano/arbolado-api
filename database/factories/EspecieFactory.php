<?php

namespace Database\Factories;

use App\Models\Especie;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Especie>
 */
class EspecieFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\App\Models\Especie>
     */
    protected $model = Especie::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nombre = fake()->unique()->words(2, true);

        return [
            'nombre_cientifico' => ucfirst($nombre),
            'nombre_comun' => fake()->word(),
            'url' => str_replace(' ', '-', $nombre),
        ];
    }

    /**
     * Indicate that the species is edible.
     */
    public function comestible(): static
    {
        return $this->state(fn () => ['comestible' => 'Frutos']);
    }
}

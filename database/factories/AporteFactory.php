<?php

namespace Database\Factories;

use App\Models\Aporte;
use App\Models\Fuente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Aporte>
 */
class AporteFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\App\Models\Aporte>
     */
    protected $model = Aporte::class;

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
            'especie' => fake()->words(2, true),
            'fuente_id' => Fuente::factory(),
        ];
    }

    /**
     * Indicate that the contribution was approved but not yet finalized.
     */
    public function aprobado(): static
    {
        return $this->state(fn () => ['cargado' => -1]);
    }

    /**
     * Indicate that the contribution was rejected but not yet finalized.
     */
    public function rechazado(): static
    {
        return $this->state(fn () => ['cargado' => -2]);
    }

    /**
     * Indicate that the contribution was already published.
     */
    public function publicado(): static
    {
        return $this->state(fn () => ['cargado' => 1]);
    }
}

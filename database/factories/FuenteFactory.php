<?php

namespace Database\Factories;

use App\Models\Fuente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Fuente>
 */
class FuenteFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\App\Models\Fuente>
     */
    protected $model = Fuente::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => fake()->company(),
            'slug' => fake()->unique()->slug(2),
            'email' => fake()->unique()->safeEmail(),
            'lat' => fake()->latitude(-40, -30),
            'lng' => fake()->longitude(-65, -55),
        ];
    }
}

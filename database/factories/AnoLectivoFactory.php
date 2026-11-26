<?php

namespace Database\Factories;

use App\Modules\Academic\Models\AnoLectivo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnoLectivo>
 */
class AnoLectivoFactory extends Factory
{
    /**
     * @var class-string<AnoLectivo>
     */
    protected $model = AnoLectivo::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'ano' => fake()->unique()->numberBetween(2020, 2035),
            'data_inicio' => null,
            'data_fim' => null,
            'activo' => false,
        ];
    }

    public function activo(): static
    {
        return $this->state(fn (array $attributes) => ['activo' => true]);
    }
}

<?php

namespace Database\Factories;

use App\Modules\Branding\Models\IdentidadeVisual;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IdentidadeVisual>
 */
class IdentidadeVisualFactory extends Factory
{
    /**
     * @var class-string<IdentidadeVisual>
     */
    protected $model = IdentidadeVisual::class;

    /**
     * Identidade de uma escola (por omissão, a escola de teste).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'entidade_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'nome' => fake()->company(),
            'cor_primaria' => fake()->hexColor(),
        ];
    }

    /**
     * Identidade da plataforma.
     */
    public function plataforma(): static
    {
        return $this->state(fn (array $attributes) => ['entidade_id' => null]);
    }
}

<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Disciplina;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Disciplina>
 */
class DisciplinaFactory extends Factory
{
    /**
     * @var class-string<Disciplina>
     */
    protected $model = Disciplina::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'nome' => fake()->unique()->words(2, true),
            'codigo' => fake()->unique()->bothify('???##'),
        ];
    }
}

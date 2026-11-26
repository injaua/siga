<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Aula;
use App\Modules\Assessments\Models\Tarefa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tarefa>
 */
class TarefaFactory extends Factory
{
    /**
     * @var class-string<Tarefa>
     */
    protected $model = Tarefa::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'aula_id' => Aula::factory(),
            'titulo' => fake()->sentence(4),
            'descricao' => fake()->paragraph(),
            'data_limite' => now()->addWeek(),
        ];
    }

    public function expirada(): static
    {
        return $this->state(fn (array $attributes) => ['data_limite' => now()->subDay()]);
    }
}

<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\TurmaDisciplina;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aula>
 */
class AulaFactory extends Factory
{
    /**
     * @var class-string<Aula>
     */
    protected $model = Aula::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'turma_disciplina_id' => TurmaDisciplina::factory(),
            'titulo' => fake()->sentence(4),
            'descricao' => fake()->paragraph(),
            'data' => fake()->dateTimeBetween('-30 days', '+7 days')->format('Y-m-d'),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Modules\Assessments\Models\Submissao;
use App\Modules\Assessments\Models\Tarefa;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Submissao>
 */
class SubmissaoFactory extends Factory
{
    /**
     * @var class-string<Submissao>
     */
    protected $model = Submissao::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tarefa_id' => Tarefa::factory(),
            'aluno_id' => Aluno::factory(),
            'resposta' => fake()->paragraph(),
        ];
    }
}

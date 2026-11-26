<?php

namespace Database\Factories;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Grades\Models\Nota;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Nota>
 */
class NotaFactory extends Factory
{
    /**
     * @var class-string<Nota>
     */
    protected $model = Nota::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'aluno_id' => Aluno::factory(),
            'turma_disciplina_id' => TurmaDisciplina::factory(),
            'trimestre' => 1,
            'tipo' => TipoNota::Acs,
            'numero' => 1,
            'valor' => fake()->numberBetween(5, 20),
        ];
    }
}

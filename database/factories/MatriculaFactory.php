<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Matricula>
 */
class MatriculaFactory extends Factory
{
    /**
     * @var class-string<Matricula>
     */
    protected $model = Matricula::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'aluno_id' => Aluno::factory(),
            'turma_id' => Turma::factory(),
            'ano_lectivo_id' => fn (array $attributes) => Turma::query()->findOrFail($attributes['turma_id'])->ano_lectivo_id,
            'data_matricula' => now()->toDateString(),
            'estado' => EstadoMatricula::Activa,
        ];
    }
}

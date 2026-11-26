<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TurmaDisciplina>
 */
class TurmaDisciplinaFactory extends Factory
{
    /**
     * @var class-string<TurmaDisciplina>
     */
    protected $model = TurmaDisciplina::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'turma_id' => Turma::factory(),
            'disciplina_id' => Disciplina::factory(),
            'professor_id' => Professor::factory(),
        ];
    }
}

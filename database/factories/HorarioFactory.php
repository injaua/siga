<?php

namespace Database\Factories;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Timetables\Enums\DiaSemana;
use App\Modules\Timetables\Models\Horario;
use App\Modules\Timetables\Models\TempoLectivo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Horario>
 */
class HorarioFactory extends Factory
{
    /**
     * @var class-string<Horario>
     */
    protected $model = Horario::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'turma_disciplina_id' => TurmaDisciplina::factory(),
            'turma_id' => fn (array $atributos) => TurmaDisciplina::query()->findOrFail($atributos['turma_disciplina_id'])->turma_id,
            'dia_semana' => DiaSemana::Segunda,
            'tempo_lectivo_id' => TempoLectivo::factory(),
            'sala' => null,
        ];
    }
}

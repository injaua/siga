<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Aula;
use App\Modules\Attendance\Enums\EstadoPresenca;
use App\Modules\Attendance\Models\Presenca;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Presenca>
 */
class PresencaFactory extends Factory
{
    /**
     * @var class-string<Presenca>
     */
    protected $model = Presenca::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'aluno_id' => Aluno::factory(),
            'aula_id' => Aula::factory(),
            'status' => EstadoPresenca::Presente,
        ];
    }
}

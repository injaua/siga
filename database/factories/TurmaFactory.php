<?php

namespace Database\Factories;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Turma>
 */
class TurmaFactory extends Factory
{
    /**
     * @var class-string<Turma>
     */
    protected $model = Turma::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'ano_lectivo_id' => AnoLectivo::factory()->activo(),
            'nome' => fake()->unique()->bothify('##ª ?'),
            'classe' => fake()->numberBetween(8, 12),
            'turno' => fake()->randomElement(['Manhã', 'Tarde']),
        ];
    }
}

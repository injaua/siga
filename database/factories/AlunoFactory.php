<?php

namespace Database\Factories;

use App\Modules\Identity\Models\User;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aluno>
 */
class AlunoFactory extends Factory
{
    /**
     * @var class-string<Aluno>
     */
    protected $model = Aluno::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'user_id' => fn (array $attributes) => User::factory()->comPerfil('aluno')->create(['entidade_id' => $attributes['escola_id']]),
            'numero_matricula' => fake()->unique()->numerify('2026####'),
            'data_nascimento' => fake()->dateTimeBetween('-19 years', '-13 years')->format('Y-m-d'),
            'sexo' => fake()->randomElement(['M', 'F']),
            'encarregado_nome' => fake()->name(),
            'encarregado_contacto' => fake()->numerify('84#######'),
        ];
    }
}

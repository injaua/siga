<?php

namespace Database\Factories;

use App\Modules\Identity\Models\User;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Professor>
 */
class ProfessorFactory extends Factory
{
    /**
     * @var class-string<Professor>
     */
    protected $model = Professor::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'user_id' => fn (array $attributes) => User::factory()->comPerfil('professor')->create(['entidade_id' => $attributes['escola_id']]),
            'especialidade' => fake()->randomElement(['Matemática', 'Biologia', 'Português', 'Física', 'Química', 'História']),
            'contacto' => fake()->numerify('82#######'),
        ];
    }
}

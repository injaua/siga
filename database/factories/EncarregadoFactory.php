<?php

namespace Database\Factories;

use App\Modules\Identity\Models\User;
use App\Modules\Students\Models\Encarregado;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Encarregado>
 */
class EncarregadoFactory extends Factory
{
    /**
     * @var class-string<Encarregado>
     */
    protected $model = Encarregado::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->comPerfil('encarregado'),
            'contacto' => fake()->numerify('84#######'),
            'profissao' => fake()->randomElement(['Professor', 'Enfermeira', 'Comerciante', 'Agricultor', 'Motorista']),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Modules\Transport\Models\Viatura;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Viatura>
 */
class ViaturaFactory extends Factory
{
    /**
     * @var class-string<Viatura>
     */
    protected $model = Viatura::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'matricula' => fake()->unique()->bothify('A??-###-MP'),
            'marca' => 'Toyota',
            'modelo' => 'Coaster',
            'lotacao' => 30,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Modules\Inventory\Models\Bem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bem>
 */
class BemFactory extends Factory
{
    /**
     * @var class-string<Bem>
     */
    protected $model = Bem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'nome' => fake()->randomElement(['Carteira dupla', 'Computador portátil', 'Projector', 'Armário metálico']),
            'codigo' => fake()->unique()->bothify('INV-####'),
            'categoria' => 'Mobiliário',
            'estado' => 'bom',
            'valor_aquisicao' => fake()->numberBetween(1000, 50000),
        ];
    }
}

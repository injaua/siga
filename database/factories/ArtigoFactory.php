<?php

namespace Database\Factories;

use App\Modules\Movements\Stock\Models\Artigo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Artigo>
 */
class ArtigoFactory extends Factory
{
    /**
     * @var class-string<Artigo>
     */
    protected $model = Artigo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'nome' => fake()->randomElement(['Resma de papel A4', 'Giz branco (caixa)', 'Detergente (litro)', 'Marcador']),
            'unidade' => 'un',
            'stock_minimo' => 5,
        ];
    }
}

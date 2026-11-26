<?php

namespace Database\Factories;

use App\Modules\Movements\Cash\Models\MovimentoCaixa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MovimentoCaixa>
 */
class MovimentoCaixaFactory extends Factory
{
    /**
     * @var class-string<MovimentoCaixa>
     */
    protected $model = MovimentoCaixa::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'tipo' => 'entrada',
            'categoria' => 'doacoes',
            'descricao' => 'Doação',
            'valor' => 1000,
            'data' => now()->toDateString(),
        ];
    }
}

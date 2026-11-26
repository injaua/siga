<?php

namespace Database\Factories;

use App\Modules\Accounting\Models\ContaContabilistica;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContaContabilistica>
 */
class ContaContabilisticaFactory extends Factory
{
    /**
     * @var class-string<ContaContabilistica>
     */
    protected $model = ContaContabilistica::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'codigo' => fake()->unique()->numerify('69#'),
            'nome' => 'Outros gastos',
            'tipo' => 'gasto',
        ];
    }
}

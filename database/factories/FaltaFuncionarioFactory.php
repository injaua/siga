<?php

namespace Database\Factories;

use App\Modules\HumanResources\Models\FaltaFuncionario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FaltaFuncionario>
 */
class FaltaFuncionarioFactory extends Factory
{
    /**
     * @var class-string<FaltaFuncionario>
     */
    protected $model = FaltaFuncionario::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'funcionario_id' => fn () => FuncionarioFactory::new()->create()->id,
            'data' => now()->toDateString(),
            'tipo' => 'injustificada',
            'dias' => 1,
        ];
    }
}

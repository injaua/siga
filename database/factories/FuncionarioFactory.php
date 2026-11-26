<?php

namespace Database\Factories;

use App\Modules\HumanResources\Models\Funcionario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Funcionario>
 */
class FuncionarioFactory extends Factory
{
    /**
     * @var class-string<Funcionario>
     */
    protected $model = Funcionario::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'nome' => fake()->name(),
            'cargo' => 'Professor',
            'tipo_vinculo' => 'efectivo',
            'data_admissao' => '2020-02-01',
            'salario_base' => 22000,
            'estado' => 'activo',
        ];
    }
}

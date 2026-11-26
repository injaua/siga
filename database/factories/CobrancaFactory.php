<?php

namespace Database\Factories;

use App\Modules\Finance\Models\Cobranca;
use App\Modules\Students\Models\Aluno;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cobranca>
 */
class CobrancaFactory extends Factory
{
    /**
     * @var class-string<Cobranca>
     */
    protected $model = Cobranca::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'aluno_id' => fn () => Aluno::factory()->create()->id,
            'descricao' => 'Propina de Março',
            'referencia' => '2026-03',
            'valor' => 1500,
            'vencimento' => now()->addDays(10)->toDateString(),
        ];
    }
}

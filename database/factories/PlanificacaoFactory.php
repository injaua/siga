<?php

namespace Database\Factories;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Planning\Models\Planificacao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Planificacao>
 */
class PlanificacaoFactory extends Factory
{
    /**
     * @var class-string<Planificacao>
     */
    protected $model = Planificacao::class;

    /**
     * Plano analítico do 1.º trimestre.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'tipo' => TipoPlanificacao::Analitico,
            'ano_lectivo_id' => fn () => AnoLectivo::corrente()?->id ?? AnoLectivo::factory()->activo()->create()->id,
            'classe' => 10,
            'disciplina_id' => Disciplina::factory(),
            'trimestre' => 1,
            'titulo' => fake()->sentence(4),
            'cabecalho' => ['REPÚBLICA DE MOÇAMBIQUE'],
            'linhas' => [],
        ];
    }

    public function programa(): static
    {
        return $this->state(['tipo' => TipoPlanificacao::Programa, 'trimestre' => null]);
    }

    /**
     * Plano quinzenal das duas semanas a começar na data indicada.
     */
    public function quinzenal(string $inicio = '2026-03-02'): static
    {
        return $this->state([
            'tipo' => TipoPlanificacao::Quinzenal,
            'data_inicio' => $inicio,
            'data_fim' => date('Y-m-d', strtotime("{$inicio} +13 days")),
        ]);
    }
}

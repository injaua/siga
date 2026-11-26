<?php

namespace Database\Factories;

use App\Modules\Assessments\Models\Questao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Questao>
 */
class QuestaoFactory extends Factory
{
    /**
     * @var class-string<Questao>
     */
    protected $model = Questao::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'disciplina_id' => DisciplinaFactory::new(),
            'tipo' => 'escolha_unica',
            'enunciado' => 'Quanto é 2 + 2?',
            'opcoes' => [['texto' => '3', 'correcta' => false], ['texto' => '4', 'correcta' => true]],
            'cotacao' => 1,
        ];
    }
}

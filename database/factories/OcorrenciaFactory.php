<?php

namespace Database\Factories;

use App\Modules\Discipline\Models\Ocorrencia;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ocorrencia>
 */
class OcorrenciaFactory extends Factory
{
    /**
     * @var class-string<Ocorrencia>
     */
    protected $model = Ocorrencia::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'aluno_id' => AlunoFactory::new(),
            'data' => today()->toDateString(),
            'tipo' => 'infraccao',
            'gravidade' => 'leve',
            'descricao' => 'Uso do telemóvel durante a aula.',
        ];
    }
}

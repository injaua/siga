<?php

namespace Database\Factories;

use App\Modules\Academic\Enums\NivelEnsino as Nivel;
use App\Modules\Academic\Models\NivelEnsino;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NivelEnsino>
 */
class NivelEnsinoFactory extends Factory
{
    /**
     * @var class-string<NivelEnsino>
     */
    protected $model = NivelEnsino::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'nivel' => Nivel::Secundario,
        ];
    }

    public function primario(): static
    {
        return $this->state(['nivel' => Nivel::Primario]);
    }

    /**
     * Cria também os dois ciclos com as classes do Sistema Nacional de Educação.
     */
    public function comCiclosPadrao(): static
    {
        return $this->afterCreating(function (NivelEnsino $nivelEnsino) {
            foreach ($nivelEnsino->nivel->classesPadrao() as $ciclo => [$inicial, $final]) {
                $nivelEnsino->ciclos()->create(['ciclo' => $ciclo, 'classe_inicial' => $inicial, 'classe_final' => $final]);
            }
        });
    }
}

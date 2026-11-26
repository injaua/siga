<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Enums\FuncaoPedagogica as Funcao;
use App\Modules\Planning\Models\FuncaoPedagogica;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FuncaoPedagogica>
 */
class FuncaoPedagogicaFactory extends Factory
{
    /**
     * @var class-string<FuncaoPedagogica>
     */
    protected $model = FuncaoPedagogica::class;

    /**
     * Delegado de disciplina.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'user_id' => User::factory(),
            'funcao' => Funcao::DelegadoDisciplina,
            'disciplina_id' => Disciplina::factory(),
        ];
    }

    public function coordenadorCiclo(string $nivel, int $ciclo): static
    {
        return $this->state(['funcao' => Funcao::CoordenadorCiclo, 'nivel' => $nivel, 'ciclo' => $ciclo, 'disciplina_id' => null]);
    }
}

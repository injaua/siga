<?php

namespace Database\Factories;

use App\Modules\HumanResources\Models\Vaga;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vaga>
 */
class VagaFactory extends Factory
{
    /**
     * @var class-string<Vaga>
     */
    protected $model = Vaga::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'titulo' => 'Professor de Matemática',
            'cargo' => 'Professor',
            'quantidade' => 1,
            'estado' => 'aberta',
        ];
    }
}

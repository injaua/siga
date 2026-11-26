<?php

namespace Database\Factories;

use App\Modules\Schools\Models\Configuracao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Configuracao>
 */
class ConfiguracaoFactory extends Factory
{
    /**
     * @var class-string<Configuracao>
     */
    protected $model = Configuracao::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'chave' => 'escola_nome',
            'valor' => fake()->company(),
        ];
    }
}

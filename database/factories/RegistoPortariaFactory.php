<?php

namespace Database\Factories;

use App\Modules\Movements\Gatehouse\Models\RegistoPortaria;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistoPortaria>
 */
class RegistoPortariaFactory extends Factory
{
    /**
     * @var class-string<RegistoPortaria>
     */
    protected $model = RegistoPortaria::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'tipo_pessoa' => 'visitante',
            'nome' => fake()->name(),
            'motivo' => 'Reunião',
            'entrada_em' => now(),
        ];
    }
}

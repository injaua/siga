<?php

namespace Database\Factories;

use App\Modules\Transport\Models\Rota;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rota>
 */
class RotaFactory extends Factory
{
    /**
     * @var class-string<Rota>
     */
    protected $model = Rota::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'nome' => 'Rota '.fake()->city(),
            'valor_mensal' => 800,
        ];
    }
}

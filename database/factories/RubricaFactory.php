<?php

namespace Database\Factories;

use App\Modules\Finance\Models\Rubrica;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rubrica>
 */
class RubricaFactory extends Factory
{
    /**
     * @var class-string<Rubrica>
     */
    protected $model = Rubrica::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'nome' => 'Propina mensal',
            'tipo' => 'propina',
            'valor' => 1500,
            'periodicidade' => 'mensal',
        ];
    }
}

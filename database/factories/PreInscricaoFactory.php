<?php

namespace Database\Factories;

use App\Modules\Admissions\Models\PreInscricao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PreInscricao>
 */
class PreInscricaoFactory extends Factory
{
    /**
     * @var class-string<PreInscricao>
     */
    protected $model = PreInscricao::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'numero' => 'C'.date('Y').'/'.fake()->unique()->numerify('####'),
            'codigo' => strtoupper(fake()->unique()->bothify('????####????')),
            'nome' => fake()->name(),
            'data_nascimento' => '2012-05-10',
            'sexo' => fake()->randomElement(['M', 'F']),
            'classe' => 8,
            'encarregado_nome' => fake()->name(),
            'encarregado_contacto' => '+25884'.fake()->numerify('#######'),
        ];
    }
}

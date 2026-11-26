<?php

namespace Database\Factories;

use App\Modules\Cafeteria\Models\Ementa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ementa>
 */
class EmentaFactory extends Factory
{
    /**
     * @var class-string<Ementa>
     */
    protected $model = Ementa::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'data' => now()->toDateString(),
            'refeicao' => 'almoco',
            'prato' => 'Xima com caril de amendoim',
            'preco' => 50,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Modules\Library\Models\Livro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Livro>
 */
class LivroFactory extends Factory
{
    /**
     * @var class-string<Livro>
     */
    protected $model = Livro::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'titulo' => fake()->sentence(3),
            'autor' => fake()->name(),
            'exemplares' => 2,
        ];
    }
}

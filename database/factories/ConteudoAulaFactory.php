<?php

namespace Database\Factories;

use App\Modules\Academic\Enums\TipoConteudo;
use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\ConteudoAula;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ConteudoAula>
 */
class ConteudoAulaFactory extends Factory
{
    /**
     * @var class-string<ConteudoAula>
     */
    protected $model = ConteudoAula::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'aula_id' => Aula::factory(),
            'tipo' => TipoConteudo::Texto,
            'titulo' => fake()->sentence(3),
            'conteudo' => fake()->paragraphs(2, true),
        ];
    }
}

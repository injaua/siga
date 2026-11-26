<?php

namespace Database\Factories;

use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    /**
     * @var class-string<Material>
     */
    protected $model = Material::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'aula_id' => Aula::factory(),
            'titulo' => fake()->sentence(3),
            'ficheiro' => 'materiais/exemplo.pdf',
            'nome_original' => 'exemplo.pdf',
            'tamanho' => 1024,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Perfil>
 */
class PerfilFactory extends Factory
{
    /**
     * @var class-string<Perfil>
     */
    protected $model = Perfil::class;

    /**
     * Perfil personalizado de uma entidade.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nome = fake()->unique()->jobTitle();

        return [
            'entidade_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'slug' => Str::slug($nome, '_'),
            'nome' => $nome,
            'nivel' => NivelOrganizacional::Escola,
            'sistema' => false,
        ];
    }
}

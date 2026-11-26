<?php

namespace Database\Factories;

use App\Modules\Integrations\Models\Integracao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Integracao>
 */
class IntegracaoFactory extends Factory
{
    /**
     * @var class-string<Integracao>
     */
    protected $model = Integracao::class;

    /**
     * IA activa na escola de teste, com o provedor simulado (sem chamadas externas).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'entidade_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'tipo' => Integracao::IA,
            'activo' => true,
            'driver' => 'simulado',
            'credenciais' => [],
            'opcoes' => [],
        ];
    }
}

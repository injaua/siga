<?php

namespace Database\Factories;

use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Entidade>
 */
class EntidadeFactory extends Factory
{
    /**
     * @var class-string<Entidade>
     */
    protected $model = Entidade::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nivel' => NivelOrganizacional::Escola,
            'nome' => 'Escola Secundária de '.fake()->unique()->city(),
            'codigo' => fake()->unique()->numerify('ESG-#####'),
            'provincia' => 'Maputo',
            'distrito' => fake()->city(),
            'activo' => true,
        ];
    }

    /**
     * Escola usada por omissão nos dados de teste: a escola em contexto ou a primeira registada.
     */
    public static function escolaPadrao(): Entidade
    {
        return app(ContextoEscola::class)->escola()
            ?? Entidade::query()->escolas()->orderBy('id')->first()
            ?? Entidade::factory()->create();
    }

    /**
     * Rede de escolas.
     */
    public function rede(): static
    {
        return $this->state(fn (array $attributes) => [
            'nivel' => NivelOrganizacional::Rede,
            'nome' => 'Rede de Escolas '.fake()->unique()->city(),
            'codigo' => fake()->unique()->numerify('REDE-#####'),
            'provincia' => null,
            'distrito' => null,
        ]);
    }

    /**
     * Escola integrada na rede indicada.
     */
    public function naRede(Entidade $rede): static
    {
        return $this->state(fn (array $attributes) => ['rede_id' => $rede->id]);
    }

    public function suspensa(): static
    {
        return $this->state(fn (array $attributes) => ['activo' => false]);
    }
}

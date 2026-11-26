<?php

namespace Database\Factories;

use App\Modules\Calendar\Models\Evento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Evento>
 */
class EventoFactory extends Factory
{
    /**
     * @var class-string<Evento>
     */
    protected $model = Evento::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'titulo' => 'Reunião de pais',
            'tipo' => 'reuniao',
            'inicio' => now()->addDays(3),
            'publico' => 'todos',
        ];
    }
}

<?php

namespace Database\Factories;

use App\Modules\Timetables\Enums\Turno;
use App\Modules\Timetables\Models\TempoLectivo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TempoLectivo>
 */
class TempoLectivoFactory extends Factory
{
    /**
     * @var class-string<TempoLectivo>
     */
    protected $model = TempoLectivo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $numero = fake()->unique()->numberBetween(1, 9);
        $inicio = 7 * 60 + ($numero - 1) * 50;

        return [
            'escola_id' => fn () => EntidadeFactory::escolaPadrao()->id,
            'turno' => Turno::Manha->value,
            'numero' => $numero,
            'hora_inicio' => sprintf('%02d:%02d', intdiv($inicio, 60), $inicio % 60),
            'hora_fim' => sprintf('%02d:%02d', intdiv($inicio + 45, 60), ($inicio + 45) % 60),
        ];
    }

    /**
     * Tempo com número e horas definidos (formato HH:MM).
     */
    public function em(Turno $turno, int $numero, string $inicio, string $fim): static
    {
        return $this->state(fn () => [
            'turno' => $turno->value,
            'numero' => $numero,
            'hora_inicio' => $inicio,
            'hora_fim' => $fim,
        ]);
    }
}

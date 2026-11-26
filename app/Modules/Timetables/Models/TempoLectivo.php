<?php

namespace App\Modules\Timetables\Models;

use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Database\Factories\TempoLectivoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tempo lectivo de um turno (ex.: 1.º tempo da manhã, 07:00–07:45).
 */
#[UseFactory(TempoLectivoFactory::class)]
#[Table('tempos_lectivos')]
#[Fillable(['turno', 'numero', 'hora_inicio', 'hora_fim'])]
class TempoLectivo extends Model
{
    /** @use HasFactory<TempoLectivoFactory> */
    use HasFactory, PertenceAEscola;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
        ];
    }

    /**
     * @return HasMany<Horario, $this>
     */
    public function horarios(): HasMany
    {
        return $this->hasMany(Horario::class);
    }

    /**
     * Guarda sempre HH:MM:SS para que as comparações de sobreposição funcionem em qualquer base de dados.
     *
     * @return Attribute<string, string>
     */
    protected function horaInicio(): Attribute
    {
        return Attribute::set(fn (string $valor) => self::normalizarHora($valor));
    }

    /**
     * @return Attribute<string, string>
     */
    protected function horaFim(): Attribute
    {
        return Attribute::set(fn (string $valor) => self::normalizarHora($valor));
    }

    public static function normalizarHora(string $hora): string
    {
        return self::formatarHora($hora).':00';
    }

    /**
     * Hora no formato HH:MM, independentemente do formato devolvido pela base de dados.
     */
    public static function formatarHora(string $hora): string
    {
        return substr($hora, 0, 5);
    }
}

<?php

namespace App\Modules\Timetables\Enums;

enum Turno: string
{
    case Manha = 'Manhã';
    case Tarde = 'Tarde';
    case Noite = 'Noite';

    /**
     * O turno nocturno corresponde ao Curso Nocturno (CN); os restantes ao Curso Diurno (CD).
     */
    public function isNocturno(): bool
    {
        return $this === self::Noite;
    }
}

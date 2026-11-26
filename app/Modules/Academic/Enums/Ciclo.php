<?php

namespace App\Modules\Academic\Enums;

/**
 * Ciclos em que se divide cada nível de ensino.
 */
enum Ciclo: int
{
    case Primeiro = 1;
    case Segundo = 2;

    public function label(): string
    {
        return match ($this) {
            self::Primeiro => __('I Ciclo'),
            self::Segundo => __('II Ciclo'),
        };
    }
}

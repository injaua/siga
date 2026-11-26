<?php

namespace App\Modules\Attendance\Enums;

enum EstadoPresenca: string
{
    case Presente = 'presente';
    case Atraso = 'atraso';
    case Falta = 'falta';
    case FaltaJustificada = 'falta_justificada';

    public function label(): string
    {
        return match ($this) {
            self::Presente => __('Presente'),
            self::Atraso => __('Atraso'),
            self::Falta => __('Falta'),
            self::FaltaJustificada => __('Falta justificada'),
        };
    }

    public function isFalta(): bool
    {
        return in_array($this, [self::Falta, self::FaltaJustificada], true);
    }
}

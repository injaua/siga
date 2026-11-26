<?php

namespace App\Modules\Timetables\Enums;

/**
 * Dias lectivos (numeração ISO-8601: segunda = 1).
 */
enum DiaSemana: int
{
    case Segunda = 1;
    case Terca = 2;
    case Quarta = 3;
    case Quinta = 4;
    case Sexta = 5;
    case Sabado = 6;

    public function label(): string
    {
        return match ($this) {
            self::Segunda => __('Segunda-feira'),
            self::Terca => __('Terça-feira'),
            self::Quarta => __('Quarta-feira'),
            self::Quinta => __('Quinta-feira'),
            self::Sexta => __('Sexta-feira'),
            self::Sabado => __('Sábado'),
        };
    }

    /**
     * Forma usada em frases: "na Segunda-feira", "no Sábado".
     */
    public function comPreposicao(): string
    {
        return $this === self::Sabado
            ? __('no :dia', ['dia' => $this->label()])
            : __('na :dia', ['dia' => $this->label()]);
    }

    public function abreviatura(): string
    {
        return match ($this) {
            self::Segunda => __('Seg'),
            self::Terca => __('Ter'),
            self::Quarta => __('Qua'),
            self::Quinta => __('Qui'),
            self::Sexta => __('Sex'),
            self::Sabado => __('Sáb'),
        };
    }
}

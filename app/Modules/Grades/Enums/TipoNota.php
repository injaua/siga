<?php

namespace App\Modules\Grades\Enums;

/**
 * Tipos de avaliação previstos no Regulamento Geral de Avaliação (2021).
 */
enum TipoNota: string
{
    case Acs = 'ACS';
    case Acp = 'ACP';
    case At = 'AT';

    public function label(): string
    {
        return match ($this) {
            self::Acs => __('Avaliação Contínua e Sistemática'),
            self::Acp => __('Avaliação Contínua e Parcial'),
            self::At => __('Avaliação Trimestral'),
        };
    }
}

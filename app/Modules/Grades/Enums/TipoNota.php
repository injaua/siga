<?php

namespace App\Modules\Grades\Enums;

/**
 * Tipos de avaliação previstos no Regulamento Geral de Avaliação (2021). No DEC lançam-se só as
 * ACS e a AT; a ACP fica para as notas já lançadas antes (continuam a contar na MACS).
 */
enum TipoNota: string
{
    case Acs = 'ACS';
    case Acp = 'ACP';
    case At = 'AT';

    /**
     * Tipos que se lançam no DEC (e nos lançamentos a partir dos testes e da importação).
     *
     * @return list<self>
     */
    public static function lancaveis(): array
    {
        return [self::Acs, self::At];
    }

    public function label(): string
    {
        return match ($this) {
            self::Acs => __('Avaliação Contínua e Sistemática'),
            self::Acp => __('Avaliação Contínua e Parcial'),
            self::At => __('Avaliação Trimestral'),
        };
    }
}

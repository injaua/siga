<?php

namespace App\Modules\Communication\Support;

/**
 * Normalização de números de telefone para o formato internacional (Moçambique por omissão).
 */
final class Telefone
{
    public const INDICATIVO = '258';

    public static function normalizar(?string $numero): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $numero);

        return match (true) {
            $digitos === '' => null,
            strlen($digitos) === 9 && str_starts_with($digitos, '8') => '+'.self::INDICATIVO.$digitos,
            str_starts_with($digitos, '00') => '+'.substr($digitos, 2),
            default => '+'.$digitos,
        };
    }
}

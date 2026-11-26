<?php

namespace App\Shared\Support;

use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Regras de validação limitadas à escola em contexto: um registo de outra escola é tratado
 * como inexistente.
 */
final class NaEscola
{
    public static function existe(string $tabela, string $coluna = 'id'): Exists
    {
        return (new Exists($tabela, $coluna))->where('escola_id', app(ContextoEscola::class)->id());
    }

    /**
     * Utilizador da escola em contexto.
     */
    public static function utilizador(): Exists
    {
        return (new Exists('users', 'id'))->where('entidade_id', app(ContextoEscola::class)->id());
    }

    public static function unico(string $tabela, string $coluna, mixed $ignorar = null): Unique
    {
        return (new Unique($tabela, $coluna))->where('escola_id', app(ContextoEscola::class)->id())->ignore($ignorar);
    }
}

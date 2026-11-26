<?php

namespace App\Modules\Students\Support;

use App\Modules\Students\Models\Aluno;
use Illuminate\Http\Request;

/**
 * Resolve o aluno em foco num pedido: o próprio aluno autenticado, ou o educando
 * escolhido pelo encarregado de educação (cabeçalho X-Educando ou parâmetro "educando").
 */
final class AlunoRepresentado
{
    public const CABECALHO = 'X-Educando';

    public static function doPedido(Request $request): ?Aluno
    {
        if ($request->attributes->has('aluno_representado')) {
            return $request->attributes->get('aluno_representado');
        }

        $escolhido = $request->integer('educando') ?: (int) $request->header(self::CABECALHO);
        $aluno = $request->user()?->alunoRepresentado($escolhido ?: null);

        $request->attributes->set('aluno_representado', $aluno);

        return $aluno;
    }
}

<?php

namespace App\Modules\Schools\Support;

use App\Modules\Organizations\Models\Entidade;
use Closure;

/**
 * Escola em que decorre o pedido actual (multi-escola). Todos os dados operacionais
 * (alunos, turmas, notas, …) são filtrados por esta escola.
 *
 * Para utilizadores de uma escola é a própria escola; para a plataforma e as redes de escolas
 * é a escola do seu âmbito seleccionada no cabeçalho X-Escola.
 */
final class ContextoEscola
{
    public const CABECALHO = 'X-Escola';

    private ?Entidade $escola = null;

    public function definir(?Entidade $escola): void
    {
        $this->escola = $escola;
    }

    public function escola(): ?Entidade
    {
        return $this->escola;
    }

    public function id(): ?int
    {
        return $this->escola?->id;
    }

    public function definida(): bool
    {
        return $this->escola !== null;
    }

    /**
     * Executa o callback com a escola indicada em contexto, repondo o contexto anterior no fim.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function executarEm(Entidade $escola, Closure $callback): mixed
    {
        $anterior = $this->escola;
        $this->escola = $escola;

        try {
            return $callback();
        } finally {
            $this->escola = $anterior;
        }
    }
}

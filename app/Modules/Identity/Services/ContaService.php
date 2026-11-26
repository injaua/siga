<?php

namespace App\Modules\Identity\Services;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Support\Arr;

/**
 * Contas de acesso das pessoas da escola (alunos, professores, encarregados): criação na escola
 * em contexto com o perfil do sistema correspondente, e actualização dos dados de acesso.
 */
class ContaService
{
    /**
     * Campos da conta de acesso (os restantes pertencem à ficha da pessoa).
     *
     * @var list<string>
     */
    public const CAMPOS = ['name', 'email', 'password', 'ativo'];

    public function __construct(private readonly ContextoEscola $contexto) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public function criar(array $dados, string $perfil): User
    {
        $user = User::query()->create([...Arr::only($dados, self::CAMPOS), 'entidade_id' => $this->contexto->id()]);

        $user->perfis()->attach(Perfil::doSistema($perfil));

        return $user;
    }

    /**
     * Actualiza os dados de acesso; a palavra-passe só muda quando é indicada.
     *
     * @param  array<string, mixed>  $dados
     */
    public function actualizar(User $user, array $dados): User
    {
        $user->update(array_filter(
            Arr::only($dados, self::CAMPOS),
            fn ($valor, $chave) => $chave !== 'password' || filled($valor),
            ARRAY_FILTER_USE_BOTH,
        ));

        return $user;
    }
}

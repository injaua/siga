<?php

namespace App\Modules\HumanResources\Services;

use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\UtilizadorService;
use App\Modules\Identity\Support\CatalogoAcessos;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Registo de funcionários pela secretaria ou pelos RH: a ficha do funcionário e, quando se
 * escolhe um perfil, a conta de acesso com esse perfil.
 *
 * Quem gere funcionários sem gerir perfis só atribui perfis da escola que não dão acesso à
 * gestão de utilizadores e perfis nem à administração geral. Alunos, professores e encarregados
 * são criados nos respectivos menus, com a ficha própria; os perfis dos alunos e dos pais não se
 * atribuem a funcionários.
 */
class FuncionarioService
{
    /**
     * Campos do pedido que pertencem à conta de acesso e não à ficha.
     *
     * @var list<string>
     */
    public const CAMPOS_CONTA = ['perfil_id', 'password'];

    /**
     * Perfis do sistema que não são do pessoal da escola: alunos e encarregados (com ficha própria,
     * criados nos respectivos menus), a representação da turma e dos pais, e o professor (criado
     * no menu Professores, com a ficha de docente).
     *
     * @var list<string>
     */
    private const PERFIS_FORA_DO_PESSOAL = ['aluno', 'chefe_turma', 'chefe_grupo', 'encarregado', 'representante_pais', 'membro_comissao_pais', 'professor'];

    /**
     * Permissões de gestão de acessos, que só quem atribui perfis pode conceder.
     *
     * @var list<string>
     */
    private const GESTAO_DE_ACESSOS = ['utilizadores.gerir', 'utilizadores.redefinir_senha', 'perfis.gerir', 'perfis.atribuir'];

    public function __construct(
        private readonly UtilizadorService $utilizadores,
        private readonly ContextoEscola $contexto,
    ) {}

    /**
     * Perfis que o autor pode atribuir aos funcionários da escola em contexto.
     *
     * @return Collection<int, Perfil>
     */
    public function perfisAtribuiveis(User $autor): Collection
    {
        $reservadas = $autor->temPermissao('perfis.atribuir')
            ? CatalogoAcessos::RESERVADAS
            : [...CatalogoAcessos::RESERVADAS, ...self::GESTAO_DE_ACESSOS];

        return Perfil::query()
            ->atribuiveisEm($this->contexto->escola())
            ->where(fn (Builder $query) => $query->whereNotNull('entidade_id')->orWhereNotIn('slug', self::PERFIS_FORA_DO_PESSOAL))
            ->whereDoesntHave('permissoes', fn (Builder $query) => $query->whereIn('chave', $reservadas))
            ->orderBy('grupo')
            ->orderBy('nome')
            ->get(['id', 'nome', 'grupo', 'descricao']);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function criar(array $dados): Funcionario
    {
        return DB::transaction(function () use ($dados) {
            $funcionario = Funcionario::query()->create(Arr::except($dados, self::CAMPOS_CONTA));

            if (filled($dados['perfil_id'] ?? null)) {
                $this->criarConta($funcionario, (int) $dados['perfil_id'], $dados['password']);
            }

            return $funcionario;
        });
    }

    /**
     * Com um perfil indicado, cria a conta (se ainda não existir) ou passa a conta a ter esse perfil.
     *
     * @param  array<string, mixed>  $dados
     */
    public function actualizar(Funcionario $funcionario, array $dados): Funcionario
    {
        return DB::transaction(function () use ($funcionario, $dados) {
            $funcionario->update(Arr::except($dados, self::CAMPOS_CONTA));

            if (filled($dados['perfil_id'] ?? null)) {
                $user = $funcionario->user;

                if ($user === null) {
                    $this->criarConta($funcionario, (int) $dados['perfil_id'], $dados['password']);
                } else {
                    $this->utilizadores->actualizar($user, array_filter(['password' => $dados['password'] ?? null]), [(int) $dados['perfil_id']], null);
                }
            }

            return $funcionario;
        });
    }

    private function criarConta(Funcionario $funcionario, int $perfilId, string $senha): void
    {
        $user = $this->utilizadores->criar([
            'name' => $funcionario->nome,
            'email' => $funcionario->email,
            'telefone' => $funcionario->contacto,
            'password' => $senha,
            'ativo' => true,
            'entidade_id' => $this->contexto->id(),
        ], [$perfilId], null);

        $funcionario->update(['user_id' => $user->id]);
    }
}

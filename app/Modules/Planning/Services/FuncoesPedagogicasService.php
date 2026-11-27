<?php

namespace App\Modules\Planning\Services;

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Enums\FuncaoPedagogica as Funcao;
use App\Modules\Planning\Models\FuncaoPedagogica;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Funções de um professor (delegado de disciplina, coordenador de ciclo ou de classe, director de
 * turma, membro do conselho da escola). Cada função concede o perfil do sistema correspondente:
 * ao retirar a função, o perfil é retirado também (os outros perfis da pessoa não mudam).
 */
class FuncoesPedagogicasService
{
    public function __construct(
        private readonly AuditoriaService $auditoria,
        private readonly ContextoEscola $contexto,
        private readonly AmbitoPedagogico $ambito,
    ) {}

    /**
     * Substitui as funções da pessoa pelas indicadas. Com um autor de âmbito (o Director Adjunto
     * Pedagógico de um ciclo), só as funções do seu ciclo são substituídas: as dos outros ciclos
     * e as restantes mantêm-se. Os perfis das funções acompanham as funções que ficam.
     *
     * @param  list<array{funcao: string, nivel?: string|null, ciclo?: int|null, classe?: int|null, disciplina_id?: int|null, turma_id?: int|null}>  $funcoes
     */
    public function sincronizar(User $user, array $funcoes, ?User $autor = null): void
    {
        DB::transaction(function () use ($user, $funcoes, $autor) {
            $comAmbito = $autor !== null && $this->ambito->restrito($autor, 'atribuicoes.gerir');

            $user->funcoesPedagogicas()->get()
                ->filter(fn (FuncaoPedagogica $funcao) => ! $comAmbito || $this->ambito->abrangeFuncao($autor, [
                    'funcao' => $funcao->funcao->value, 'nivel' => $funcao->nivel?->value, 'ciclo' => $funcao->ciclo?->value,
                    'classe' => $funcao->classe, 'turma_id' => $funcao->turma_id,
                ]))
                ->each(fn (FuncaoPedagogica $funcao) => $funcao->delete());

            foreach ($funcoes as $dados) {
                $funcao = Funcao::from($dados['funcao']);
                $ambito = Arr::only($dados, $funcao->ambitoObrigatorio());

                if ($funcao === Funcao::DelegadoDisciplina) {
                    $ambito['nivel'] = $dados['nivel'] ?? null;
                    $ambito['ciclo'] = $dados['ciclo'] ?? null;
                }

                $user->funcoesPedagogicas()->create(['funcao' => $funcao, ...$ambito]);
            }

            $this->sincronizarPerfis($user);

            $this->auditoria->registar('funcoes_pedagogicas.actualizadas', __('Funções de :nome: :funcoes', [
                'nome' => $user->name,
                'funcoes' => collect($funcoes)->map(fn (array $dados) => Funcao::from($dados['funcao'])->label())->unique()->join(', ') ?: __('nenhuma'),
            ]), $user, ['funcoes' => $funcoes], $this->contexto->id());
        });
    }

    /**
     * Acrescenta uma função a um professor (as outras mantêm-se). Cada turma tem um director de
     * turma, cada classe e cada ciclo um coordenador, e cada disciplina um delegado por ciclo.
     *
     * @param  array{funcao: string, nivel?: string|null, ciclo?: int|null, classe?: int|null, disciplina_id?: int|null, turma_id?: int|null}  $dados
     *
     * @throws ValidationException
     */
    public function acrescentar(User $user, array $dados): FuncaoPedagogica
    {
        $funcao = Funcao::from($dados['funcao']);
        $ambito = Arr::only($dados, $funcao->ambitoObrigatorio());

        if ($funcao === Funcao::DelegadoDisciplina) {
            $ambito['nivel'] = $dados['nivel'] ?? null;
            $ambito['ciclo'] = $dados['ciclo'] ?? null;
        }

        $ocupada = FuncaoPedagogica::query()->with('user:id,name')->where('funcao', $funcao->value)->where($ambito)->first();

        if ($ocupada !== null) {
            throw ValidationException::withMessages(['funcao' => $ocupada->user_id === $user->id
                ? __('O professor já tem esta função.')
                : __(':funcao já atribuída a :nome. Retire-a primeiro.', ['funcao' => $funcao->label(), 'nome' => $ocupada->user?->name])]);
        }

        return DB::transaction(function () use ($user, $funcao, $ambito) {
            $criada = $user->funcoesPedagogicas()->create(['funcao' => $funcao, ...$ambito]);
            $this->sincronizarPerfis($user);
            $this->auditoria->registar('funcoes_pedagogicas.atribuida', __(':funcao atribuída a :nome', ['funcao' => $funcao->label(), 'nome' => $user->name]), $user, $ambito, $this->contexto->id());

            return $criada;
        });
    }

    public function retirar(FuncaoPedagogica $funcao): void
    {
        DB::transaction(function () use ($funcao) {
            $user = $funcao->user;
            $funcao->delete();
            $this->sincronizarPerfis($user);
            $this->auditoria->registar('funcoes_pedagogicas.retirada', __(':funcao retirada a :nome', ['funcao' => $funcao->funcao->label(), 'nome' => $user->name]), $user, [], $this->contexto->id());
        });
    }

    /**
     * Os perfis das funções acompanham as funções que a pessoa tem (os outros perfis não mudam).
     */
    private function sincronizarPerfis(User $user): void
    {
        $escolhidas = $user->funcoesPedagogicas()->get()->map(fn (FuncaoPedagogica $funcao) => $funcao->funcao->perfilPara($funcao->ciclo?->value))->unique();
        $perfisDasFuncoes = Perfil::query()->whereNull('entidade_id')->whereIn('slug', Funcao::perfis())->get(['id', 'slug']);

        $user->perfis()->detach($perfisDasFuncoes->whereNotIn('slug', $escolhidas)->pluck('id'));
        $user->perfis()->syncWithoutDetaching($perfisDasFuncoes->whereIn('slug', $escolhidas)->pluck('id'));
        $user->refrescarPermissoes();
    }
}

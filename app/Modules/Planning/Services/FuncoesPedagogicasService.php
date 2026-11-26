<?php

namespace App\Modules\Planning\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Enums\FuncaoPedagogica as Funcao;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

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
    ) {}

    /**
     * @param  list<array{funcao: string, nivel?: string|null, ciclo?: int|null, classe?: int|null, disciplina_id?: int|null, turma_id?: int|null}>  $funcoes
     */
    public function sincronizar(User $user, array $funcoes): void
    {
        DB::transaction(function () use ($user, $funcoes) {
            $user->funcoesPedagogicas()->delete();

            foreach ($funcoes as $dados) {
                $funcao = Funcao::from($dados['funcao']);
                $ambito = Arr::only($dados, $funcao->ambitoObrigatorio());

                if ($funcao === Funcao::DelegadoDisciplina) {
                    $ambito['nivel'] = $dados['nivel'] ?? null;
                }

                $user->funcoesPedagogicas()->create(['funcao' => $funcao, ...$ambito]);
            }

            $escolhidas = collect($funcoes)->map(fn (array $dados) => Funcao::from($dados['funcao'])->perfil())->unique();
            $perfisDasFuncoes = Perfil::query()->whereNull('entidade_id')
                ->whereIn('slug', array_map(fn (Funcao $funcao) => $funcao->perfil(), Funcao::cases()))
                ->get(['id', 'slug']);

            $user->perfis()->detach($perfisDasFuncoes->whereNotIn('slug', $escolhidas)->pluck('id'));
            $user->perfis()->syncWithoutDetaching($perfisDasFuncoes->whereIn('slug', $escolhidas)->pluck('id'));
            $user->refrescarPermissoes();

            $this->auditoria->registar('funcoes_pedagogicas.actualizadas', __('Funções de :nome: :funcoes', [
                'nome' => $user->name,
                'funcoes' => collect($funcoes)->map(fn (array $dados) => Funcao::from($dados['funcao'])->label())->unique()->join(', ') ?: __('nenhuma'),
            ]), $user, ['funcoes' => $funcoes], $this->contexto->id());
        });
    }
}

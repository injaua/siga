<?php

namespace App\Modules\Teachers\Services;

use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Services\ContaService;
use App\Modules\Planning\Services\FuncoesPedagogicasService;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Registo de professores: a ficha do professor e a respectiva conta de acesso.
 */
class ProfessorService
{
    public function __construct(
        private readonly ContaService $contas,
        private readonly FuncoesPedagogicasService $funcoes,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     */
    public function criar(array $dados): Professor
    {
        return DB::transaction(function () use ($dados) {
            $user = $this->contas->criar($dados, 'professor');
            $professor = $user->professor()->create(Arr::except($dados, [...ContaService::CAMPOS, 'funcoes', 'permissoes']));
            $this->sincronizarAcessos($user, $dados);

            return $professor;
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function actualizar(Professor $professor, array $dados): Professor
    {
        return DB::transaction(function () use ($professor, $dados) {
            $this->contas->actualizar($professor->user, $dados);
            $professor->update(Arr::except($dados, [...ContaService::CAMPOS, 'funcoes', 'permissoes']));
            $this->sincronizarAcessos($professor->user, $dados);

            return $professor;
        });
    }

    /**
     * Funções (com os perfis respectivos) e permissões adicionais, quando vêm no pedido.
     *
     * @param  array<string, mixed>  $dados
     */
    private function sincronizarAcessos(User $user, array $dados): void
    {
        if (array_key_exists('funcoes', $dados)) {
            $this->funcoes->sincronizar($user, $dados['funcoes']);
        }

        if (array_key_exists('permissoes', $dados)) {
            $user->permissoesDirectas()->sync(Permissao::query()->whereIn('chave', $dados['permissoes'])->pluck('id'));
            $user->refrescarPermissoes();
        }
    }
}

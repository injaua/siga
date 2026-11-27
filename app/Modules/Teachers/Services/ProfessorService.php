<?php

namespace App\Modules\Teachers\Services;

use App\Modules\Academic\Models\Disciplina;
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
    /**
     * Campos do pedido que não pertencem à ficha do professor.
     *
     * @var list<string>
     */
    private const CAMPOS_ACESSOS = ['funcoes', 'permissoes', 'disciplinas'];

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
            $professor = $user->professor()->create(Arr::except($dados, [...ContaService::CAMPOS, ...self::CAMPOS_ACESSOS]));
            $this->sincronizarDisciplinas($professor, $dados);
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
            $professor->update(Arr::except($dados, [...ContaService::CAMPOS, ...self::CAMPOS_ACESSOS]));
            $this->sincronizarDisciplinas($professor, $dados);
            $this->sincronizarAcessos($professor->user, $dados);

            return $professor;
        });
    }

    /**
     * Disciplinas leccionadas, quando vêm no pedido; a especialidade fica com os seus nomes
     * (mostrada nas listas, nos horários e nos relatórios).
     *
     * @param  array<string, mixed>  $dados
     */
    private function sincronizarDisciplinas(Professor $professor, array $dados): void
    {
        if (! array_key_exists('disciplinas', $dados)) {
            return;
        }

        $professor->disciplinas()->sync($dados['disciplinas']);
        $professor->update(['especialidade' => Disciplina::query()->whereIn('id', $dados['disciplinas'])->orderBy('nome')->pluck('nome')->implode(', ') ?: null]);
    }

    /**
     * Funções (com os perfis respectivos) e permissões adicionais, quando vêm no pedido.
     *
     * @param  array<string, mixed>  $dados
     */
    private function sincronizarAcessos(User $user, array $dados): void
    {
        if (array_key_exists('funcoes', $dados)) {
            $this->funcoes->sincronizar($user, $dados['funcoes'], auth()->user());
        }

        if (array_key_exists('permissoes', $dados)) {
            $user->permissoesDirectas()->sync(Permissao::query()->whereIn('chave', $dados['permissoes'])->pluck('id'));
            $user->refrescarPermissoes();
        }
    }
}

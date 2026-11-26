<?php

namespace App\Modules\Identity\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Catálogo de permissões gerido pela administração da plataforma: criação de permissões
 * personalizadas, edição e eliminação, com registo no histórico de auditoria.
 */
class PermissaoService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * A chave é gerada a partir do módulo e do nome; o perfil de Administrador recebe a nova
     * permissão de imediato.
     *
     * @param  array{nome: string, descricao?: string|null, modulo: string, niveis: list<string>}  $dados
     */
    public function criar(array $dados): Permissao
    {
        return DB::transaction(function () use ($dados) {
            $permissao = Permissao::query()->create([
                ...Arr::only($dados, ['nome', 'descricao', 'modulo', 'niveis']),
                'chave' => $this->chaveUnica($dados['modulo'], $dados['nome']),
                'sistema' => false,
            ]);

            Perfil::doSistema(Perfil::ADMINISTRADOR)?->permissoes()->syncWithoutDetaching([$permissao->id]);

            $this->auditoria->registar('permissao.criada', __('Permissão criada: :nome', ['nome' => $permissao->nome]), $permissao, [
                'chave' => $permissao->chave,
                'niveis' => $permissao->niveis,
            ]);

            return $permissao;
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function actualizar(Permissao $permissao, array $dados): Permissao
    {
        $permissao->update($dados);

        $this->auditoria->registar('permissao.actualizada', __('Permissão actualizada: :nome', ['nome' => $permissao->nome]), $permissao, $dados);

        return $permissao;
    }

    /**
     * Só as permissões criadas pela administração são eliminadas (as do sistema controlam
     * funcionalidades da aplicação).
     *
     * @throws ValidationException
     */
    public function eliminar(Permissao $permissao): void
    {
        if ($permissao->sistema) {
            throw ValidationException::withMessages(['permissao' => __('As permissões do sistema não podem ser eliminadas.')]);
        }

        $this->auditoria->registar('permissao.eliminada', __('Permissão eliminada: :nome', ['nome' => $permissao->nome]), $permissao, ['chave' => $permissao->chave]);

        $permissao->delete();
    }

    private function chaveUnica(string $modulo, string $nome): string
    {
        $base = Str::limit($modulo.'.'.(Str::slug($nome, '_') ?: 'permissao'), 90, '');
        $chave = $base;

        for ($i = 2; Permissao::query()->where('chave', $chave)->exists(); $i++) {
            $chave = "{$base}_{$i}";
        }

        return $chave;
    }
}

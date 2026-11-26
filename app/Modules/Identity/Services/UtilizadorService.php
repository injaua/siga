<?php

namespace App\Modules\Identity\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Gestão de contas de utilizador: criação, actualização (perfis e permissões directas) e
 * eliminação, com registo no histórico de auditoria.
 */
class UtilizadorService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<int>|null  $perfis
     * @param  list<string>|null  $permissoes
     */
    public function criar(array $dados, ?array $perfis, ?array $permissoes): User
    {
        return DB::transaction(function () use ($dados, $perfis, $permissoes) {
            $user = User::query()->create($dados);

            $this->sincronizarAcessos($user, $perfis, $permissoes);

            $this->auditoria->registar('utilizador.criado', __('Conta criada para :nome', ['nome' => $user->name]), $user, [
                'email' => $user->email,
                'perfis' => $user->perfis()->pluck('slug')->all(),
                'permissoes' => $permissoes ?? [],
            ], $user->entidade_id);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<int>|null  $perfis  nulo = manter
     * @param  list<string>|null  $permissoes  nulo = manter
     */
    public function actualizar(User $user, array $dados, ?array $perfis, ?array $permissoes): User
    {
        return DB::transaction(function () use ($user, $dados, $perfis, $permissoes) {
            $user->update($dados);

            $this->sincronizarAcessos($user, $perfis, $permissoes);

            $this->auditoria->registar('utilizador.actualizado', __('Conta de :nome actualizada', ['nome' => $user->name]), $user, [
                ...Arr::except($dados, ['password']),
                'senha_redefinida' => isset($dados['password']),
                'perfis' => $user->perfis()->pluck('slug')->all(),
            ], $user->entidade_id);

            return $user;
        });
    }

    /**
     * @throws ValidationException
     */
    public function eliminar(User $user, User $autor): void
    {
        if ($user->is($autor)) {
            throw ValidationException::withMessages(['user' => __('Não pode eliminar a sua própria conta.')]);
        }

        $this->auditoria->registar('utilizador.eliminado', __('Conta de :nome eliminada', ['nome' => $user->name]), $user, ['email' => $user->email], $user->entidade_id);

        Storage::disk('public')->deleteDirectory('fotos/'.$user->id);

        $user->delete();
    }

    /**
     * @param  list<int>|null  $perfis
     * @param  list<string>|null  $permissoes
     */
    private function sincronizarAcessos(User $user, ?array $perfis, ?array $permissoes): void
    {
        if ($perfis !== null) {
            $user->perfis()->sync($perfis);
        }

        if ($permissoes !== null) {
            $user->permissoesDirectas()->sync(Permissao::query()->whereIn('chave', $permissoes)->pluck('id'));
        }

        $user->refrescarPermissoes();
    }
}

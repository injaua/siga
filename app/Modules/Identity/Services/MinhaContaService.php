<?php

namespace App\Modules\Identity\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Identity\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Dados da própria conta: dados pessoais, senha e imagem de perfil.
 */
class MinhaContaService
{
    private const DISCO = 'public';

    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * @param  array{name: string, email: string, telefone?: string|null}  $dados
     */
    public function actualizarDados(User $user, array $dados): User
    {
        $user->update($dados);

        $this->auditoria->registar('conta.actualizada', __('Dados pessoais actualizados por :nome', ['nome' => $user->name]), $user, $dados, $user->entidade_id);

        return $user;
    }

    public function alterarSenha(User $user, string $senha): void
    {
        $user->update(['password' => $senha]);

        $this->auditoria->registar('conta.senha_alterada', __('Senha alterada por :nome', ['nome' => $user->name]), $user, entidadeId: $user->entidade_id);
    }

    public function definirFoto(User $user, UploadedFile $foto): User
    {
        $this->apagarFoto($user);

        $user->update(['foto_path' => $foto->store('fotos/'.$user->id, self::DISCO)]);

        return $user;
    }

    public function removerFoto(User $user): User
    {
        $this->apagarFoto($user);

        $user->update(['foto_path' => null]);

        return $user;
    }

    private function apagarFoto(User $user): void
    {
        if ($user->foto_path !== null) {
            Storage::disk(self::DISCO)->delete($user->foto_path);
        }
    }
}

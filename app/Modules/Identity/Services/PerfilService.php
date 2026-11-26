<?php

namespace App\Modules\Identity\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\CatalogoAcessos;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Tipos de utilizador (perfis): criação, edição, reposição dos valores iniciais dos perfis do
 * sistema e eliminação, com registo no histórico de auditoria.
 */
class PerfilService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * O perfil pertence à entidade de quem o cria (na plataforma, é global).
     *
     * @param  array{nome: string, grupo?: string|null, descricao?: string|null, restricoes?: string|null}  $dados
     * @param  list<string>  $permissoes
     */
    public function criar(User $autor, NivelOrganizacional $nivel, array $dados, array $permissoes): Perfil
    {
        return DB::transaction(function () use ($autor, $nivel, $dados, $permissoes) {
            $perfil = Perfil::query()->create([
                ...Arr::only($dados, ['nome', 'descricao', 'restricoes']),
                'entidade_id' => $autor->entidade_id,
                'slug' => $this->slugUnico($dados['nome'], $autor->entidade_id),
                'nivel' => $nivel,
                'grupo' => ($dados['grupo'] ?? null) ?: __('Perfis personalizados'),
                'sistema' => false,
            ]);

            $this->sincronizarPermissoes($perfil, $permissoes);

            $this->auditoria->registar('perfil.criado', __('Perfil criado: :nome', ['nome' => $perfil->nome]), $perfil, [
                'nivel' => $nivel->value,
                'permissoes' => $permissoes,
            ]);

            return $perfil;
        });
    }

    /**
     * @param  array{nome?: string, grupo?: string|null, descricao?: string|null, restricoes?: string|null}  $dados
     * @param  list<string>  $permissoes
     */
    public function actualizar(Perfil $perfil, array $dados, array $permissoes): Perfil
    {
        return DB::transaction(function () use ($perfil, $dados, $permissoes) {
            $perfil->update(Arr::only($dados, ['nome', 'grupo', 'descricao', 'restricoes']));
            $this->sincronizarPermissoes($perfil, $permissoes);

            $this->auditoria->registar('perfil.actualizado', __('Perfil actualizado: :nome', ['nome' => $perfil->nome]), $perfil, [
                'permissoes' => $permissoes,
            ]);

            return $perfil;
        });
    }

    /**
     * Repõe o nome, a descrição, as restrições e as permissões iniciais de um perfil do sistema.
     */
    public function repor(Perfil $perfil): Perfil
    {
        $definicao = CatalogoAcessos::perfis()[$perfil->slug];

        return DB::transaction(function () use ($perfil, $definicao) {
            $perfil->update([
                'nome' => $definicao['nome'],
                'descricao' => $definicao['descricao'] ?? null,
                'restricoes' => $definicao['restricoes'] ?? null,
            ]);
            $this->sincronizarPermissoes($perfil, CatalogoAcessos::permissoesPadrao($perfil->slug));

            $this->auditoria->registar('perfil.reposto', __('Perfil reposto: :nome', ['nome' => $perfil->nome]), $perfil);

            return $perfil;
        });
    }

    /**
     * @throws ValidationException
     */
    public function eliminar(Perfil $perfil): void
    {
        if ($perfil->users()->exists()) {
            throw ValidationException::withMessages(['perfil' => __('O perfil está atribuído a utilizadores. Retire-o primeiro.')]);
        }

        $this->auditoria->registar('perfil.eliminado', __('Perfil eliminado: :nome', ['nome' => $perfil->nome]), $perfil);

        $perfil->delete();
    }

    /**
     * @param  list<string>  $chaves
     */
    private function sincronizarPermissoes(Perfil $perfil, array $chaves): void
    {
        $perfil->permissoes()->sync(Permissao::query()->whereIn('chave', $chaves)->pluck('id'));
    }

    private function slugUnico(string $nome, ?int $entidadeId): string
    {
        $base = Str::slug($nome, '_') ?: 'perfil';
        $slug = $base;

        for ($i = 2; Perfil::query()->where('entidade_id', $entidadeId)->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}_{$i}";
        }

        return $slug;
    }
}

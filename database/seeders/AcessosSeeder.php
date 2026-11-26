<?php

namespace Database\Seeders;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Support\CatalogoAcessos;
use Illuminate\Database\Seeder;

/**
 * Sincroniza o catálogo de permissões e os perfis do sistema (App\Modules\Identity\Support\CatalogoAcessos).
 * É idempotente: pode ser executado após cada actualização do catálogo com
 * "php artisan db:seed --class=AcessosSeeder".
 *
 * Respeita o que a administração ajustou: os nomes das permissões e o nome, a descrição e as
 * permissões dos perfis do sistema só são definidos quando são criados (as permissões novas do
 * catálogo são acrescentadas aos perfis do sistema a que pertencem por omissão). As permissões e os
 * perfis criados pela administração, pelas redes e pelas escolas não são tocados. O perfil de
 * Administrador recebe sempre todas as permissões da plataforma.
 */
class AcessosSeeder extends Seeder
{
    public function run(): void
    {
        $catalogo = CatalogoAcessos::permissoes();
        $novas = [];

        foreach ($catalogo as $chave => $definicao) {
            $permissao = Permissao::query()->firstOrNew(['chave' => $chave]);

            if (! $permissao->exists) {
                $novas[] = $chave;
            }

            $permissao->fill([
                'nome' => $permissao->exists ? $permissao->nome : $definicao['nome'],
                'modulo' => $definicao['modulo'],
                'niveis' => $definicao['niveis'],
                'sistema' => true,
            ])->save();
        }

        Permissao::query()->where('sistema', true)->whereNotIn('chave', array_keys($catalogo))->delete();

        foreach (array_keys(CatalogoAcessos::perfis()) as $slug) {
            $this->sincronizarPerfil($slug, $novas);
        }
    }

    /**
     * Um perfil do sistema já existente recebe apenas as permissões novas do catálogo que lhe
     * pertencem por omissão (as alterações feitas pela administração mantêm-se).
     *
     * @param  list<string>  $novas
     */
    private function sincronizarPerfil(string $slug, array $novas): void
    {
        $definicao = CatalogoAcessos::perfis()[$slug];
        $perfil = Perfil::query()->firstOrNew(['entidade_id' => null, 'slug' => $slug]);
        $novo = ! $perfil->exists;

        $perfil->fill([
            'grupo' => $definicao['grupo'],
            'nivel' => $definicao['nivel'],
            'sistema' => true,
            ...($novo ? [
                'nome' => $definicao['nome'],
                'descricao' => $definicao['descricao'] ?? null,
                'restricoes' => $definicao['restricoes'] ?? null,
            ] : []),
            // Perfis já existentes recebem a descrição e as restrições apenas se ainda não as tiverem.
            ...(! $novo && blank($perfil->descricao) ? ['descricao' => $definicao['descricao'] ?? null] : []),
            ...(! $novo && blank($perfil->restricoes) ? ['restricoes' => $definicao['restricoes'] ?? null] : []),
        ])->save();

        $padrao = CatalogoAcessos::permissoesPadrao($slug);

        if ($novo || $perfil->isAdministrador()) {
            $perfil->permissoes()->sync(Permissao::query()->whereIn('chave', $padrao)->pluck('id'));
        } elseif ($acrescentar = array_intersect($padrao, $novas)) {
            $perfil->permissoes()->syncWithoutDetaching(Permissao::query()->whereIn('chave', $acrescentar)->pluck('id'));
        }
    }
}

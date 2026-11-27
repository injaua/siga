<?php

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Support\CatalogoAcessos;
use Database\Seeders\AcessosSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Perfis da gestão pedagógica com âmbito: cria os Delegados de Disciplina do I e do II Ciclo
     * e completa as permissões, a descrição e as restrições dos Directores Adjuntos Pedagógicos de
     * ciclo, dos Coordenadores de Ciclo e de Classe, dos Delegados e do Director de Turma. Os
     * Directores Adjuntos de ciclo deixam de configurar os anos lectivos e as disciplinas (são da
     * escola inteira). Numa base vazia (testes) não faz nada: o catálogo é semeado depois.
     */
    public function up(): void
    {
        if (! Permissao::query()->exists()) {
            return;
        }

        (new AcessosSeeder)->run();
        $perfis = CatalogoAcessos::perfis();

        foreach (AmbitoPedagogico::PERFIS_COM_AMBITO as $slug) {
            $perfil = Perfil::query()->whereNull('entidade_id')->where('slug', $slug)->first();

            if ($perfil === null) {
                continue;
            }

            $perfil->update(['descricao' => $perfis[$slug]['descricao'] ?? $perfil->descricao, 'restricoes' => $perfis[$slug]['restricoes'] ?? $perfil->restricoes]);
            $perfil->permissoes()->syncWithoutDetaching(Permissao::query()->whereIn('chave', CatalogoAcessos::permissoesPadrao($slug))->pluck('id'));

            if (array_key_exists($slug, AmbitoPedagogico::DAP_CICLO)) {
                $perfil->permissoes()->detach(Permissao::query()->whereIn('chave', ['anos_lectivos.gerir', 'disciplinas.gerir'])->pluck('id'));
            }
        }
    }

    public function down(): void
    {
        // Os perfis e as permissões mantêm-se: a administração pode ajustá-los.
    }
};

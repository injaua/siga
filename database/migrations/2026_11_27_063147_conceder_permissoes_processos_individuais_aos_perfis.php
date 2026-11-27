<?php

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Support\CatalogoAcessos;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Processos individuais: as novas permissões e a sua concessão aos perfis do sistema já
     * criados (administração, Direcção e Secretaria). Corre uma única vez, para não repor o que
     * a administração vier a retirar depois.
     *
     * @var array<string, list<string>>
     */
    private const CONCESSOES = [
        Perfil::ADMINISTRADOR => ['processos_individuais.ver', 'processos_individuais.gerir'],
        'escola_admin' => ['processos_individuais.ver', 'processos_individuais.gerir'],
        'director_escola' => ['processos_individuais.ver'],
        'chefe_secretaria' => ['processos_individuais.ver', 'processos_individuais.gerir'],
        'funcionario_secretaria' => ['processos_individuais.ver', 'processos_individuais.gerir'],
        'responsavel_arquivo' => ['processos_individuais.ver', 'processos_individuais.gerir'],
    ];

    public function up(): void
    {
        foreach (['processos_individuais.ver', 'processos_individuais.gerir'] as $chave) {
            $definicao = CatalogoAcessos::permissoes()[$chave];
            Permissao::query()->firstOrCreate(['chave' => $chave], [
                'nome' => $definicao['nome'],
                'modulo' => $definicao['modulo'],
                'niveis' => $definicao['niveis'],
                'sistema' => true,
            ]);
        }

        foreach (self::CONCESSOES as $slug => $chaves) {
            $perfil = Perfil::query()->whereNull('entidade_id')->where('slug', $slug)->first();

            $perfil?->permissoes()->syncWithoutDetaching(Permissao::query()->whereIn('chave', $chaves)->pluck('id'));
        }
    }

    public function down(): void
    {
        // As concessões não são retiradas: a administração pode ajustá-las nos perfis.
    }
};

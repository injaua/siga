<?php

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Support\CatalogoAcessos;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Planificação pedagógica: a nova permissão de consultar as planificações de toda a escola e
     * as permissões de planificação dos perfis do sistema já criados (Direcção, Coordenação
     * Pedagógica, Conselho Pedagógico, coordenadores de ciclo e de classe e directores de turma).
     * Corre uma única vez, para não repor o que a administração vier a retirar depois.
     *
     * @var array<string, list<string>>
     */
    private const CONCESSOES = [
        Perfil::ADMINISTRADOR => ['planificacoes.supervisionar'],
        'escola_admin' => ['planificacoes.supervisionar'],
        'director_escola' => ['planificacoes.ver', 'planificacoes.supervisionar'],
        'director_adjunto_pedagogico' => ['planificacoes.supervisionar', 'planificacoes.gerir'],
        'director_adjunto_pedagogico_1ciclo' => ['planificacoes.supervisionar', 'planificacoes.gerir'],
        'director_adjunto_pedagogico_2ciclo' => ['planificacoes.supervisionar', 'planificacoes.gerir'],
        'director_adjunto' => ['planificacoes.ver', 'planificacoes.supervisionar'],
        'coordenador_pedagogico' => ['planificacoes.supervisionar', 'planificacoes.gerir'],
        'membro_conselho_pedagogico' => ['planificacoes.supervisionar'],
        'coordenador_ciclo' => ['planificacoes.ver', 'planificacoes.gerir'],
        'coordenador_classe' => ['planificacoes.gerir'],
        'director_classe' => ['planificacoes.ver'],
    ];

    public function up(): void
    {
        $chave = 'planificacoes.supervisionar';
        $definicao = CatalogoAcessos::permissoes()[$chave];
        Permissao::query()->firstOrCreate(['chave' => $chave], [
            'nome' => $definicao['nome'],
            'modulo' => $definicao['modulo'],
            'niveis' => $definicao['niveis'],
            'sistema' => true,
        ]);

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

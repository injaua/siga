<?php

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Permissões já existentes que passam a fazer parte dos perfis do sistema já criados
     * (pré-inscrições, importação, disciplina e transição de ano). Corre uma única vez, para não
     * repor o que a administração vier a retirar depois.
     *
     * @var array<string, list<string>>
     */
    private const CONCESSOES = [
        'chefe_secretaria' => ['admissoes.gerir', 'dados.importar_exportar'],
        'director_escola' => ['disciplina.gerir', 'admissoes.gerir'],
        'director_adjunto_pedagogico' => ['disciplina.gerir', 'anos_lectivos.gerir'],
    ];

    public function up(): void
    {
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

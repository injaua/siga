<?php

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * A Secretaria passa a só consultar as turmas e as disciplinas (turmas.ver): deixa de as
     * criar, editar e eliminar. Retira-se a gestão aos perfis da Secretaria do sistema.
     *
     * @var list<string>
     */
    private const PERFIS = ['chefe_secretaria', 'funcionario_secretaria', 'responsavel_matriculas', 'responsavel_arquivo'];

    public function up(): void
    {
        $gestao = Permissao::query()->whereIn('chave', ['turmas.gerir', 'disciplinas.gerir'])->pluck('id');
        $consulta = Permissao::query()->where('chave', 'turmas.ver')->pluck('id');

        Perfil::query()->whereNull('entidade_id')->whereIn('slug', self::PERFIS)->get()->each(function (Perfil $perfil) use ($gestao, $consulta) {
            $perfil->permissoes()->detach($gestao);
            $perfil->permissoes()->syncWithoutDetaching($consulta);
        });
    }

    public function down(): void
    {
        $gestao = Permissao::query()->whereIn('chave', ['turmas.gerir', 'disciplinas.gerir'])->pluck('id');

        Perfil::query()->whereNull('entidade_id')->where('slug', 'chefe_secretaria')->first()?->permissoes()->syncWithoutDetaching($gestao);
    }
};

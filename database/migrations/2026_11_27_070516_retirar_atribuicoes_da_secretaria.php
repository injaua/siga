<?php

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * O Chefe da Secretaria deixa de associar disciplinas e professores às turmas (e, com isso,
     * de atribuir funções pedagógicas aos professores): passa a só consultar as atribuições.
     */
    public function up(): void
    {
        Perfil::query()->whereNull('entidade_id')->where('slug', 'chefe_secretaria')->first()
            ?->permissoes()->detach(Permissao::query()->where('chave', 'atribuicoes.gerir')->pluck('id'));
    }

    public function down(): void
    {
        Perfil::query()->whereNull('entidade_id')->where('slug', 'chefe_secretaria')->first()
            ?->permissoes()->syncWithoutDetaching(Permissao::query()->where('chave', 'atribuicoes.gerir')->pluck('id'));
    }
};

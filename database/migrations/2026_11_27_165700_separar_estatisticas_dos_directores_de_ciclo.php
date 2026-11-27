<?php

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Separação total por ciclo: os Directores Adjuntos Pedagógicos de ciclo deixam de ver as
     * estatísticas da escola inteira (mapas oficiais e painel de gestão); vêem as do seu ciclo
     * no painel e nos relatórios das turmas.
     */
    public function up(): void
    {
        $estatisticas = Permissao::query()->where('chave', 'estatisticas.ver')->pluck('id');

        Perfil::query()->whereNull('entidade_id')
            ->whereIn('slug', ['director_adjunto_pedagogico_1ciclo', 'director_adjunto_pedagogico_2ciclo'])
            ->get()
            ->each(fn (Perfil $perfil) => $perfil->permissoes()->detach($estatisticas));
    }

    public function down(): void
    {
        $estatisticas = Permissao::query()->where('chave', 'estatisticas.ver')->pluck('id');

        Perfil::query()->whereNull('entidade_id')
            ->whereIn('slug', ['director_adjunto_pedagogico_1ciclo', 'director_adjunto_pedagogico_2ciclo'])
            ->get()
            ->each(fn (Perfil $perfil) => $perfil->permissoes()->syncWithoutDetaching($estatisticas));
    }
};

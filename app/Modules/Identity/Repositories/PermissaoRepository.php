<?php

namespace App\Modules\Identity\Repositories;

use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Support\CatalogoAcessos;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

/**
 * Consultas do catálogo de permissões.
 */
class PermissaoRepository
{
    /**
     * Catálogo agrupado por módulo, pela ordem dos módulos (opcionalmente só as aplicáveis ao nível).
     *
     * @return BaseCollection<int, array{modulo: string, nome: string, permissoes: Collection<int, Permissao>}>
     */
    public function catalogoPorModulo(?NivelOrganizacional $nivel = null): BaseCollection
    {
        $permissoes = ($nivel ? Permissao::doNivel($nivel) : Permissao::query()->orderBy('id')->get())->groupBy('modulo');

        return collect(CatalogoAcessos::MODULOS)
            ->filter(fn (string $nome, string $modulo) => $permissoes->has($modulo))
            ->map(fn (string $nome, string $modulo) => [
                'modulo' => $modulo,
                'nome' => __($nome),
                'permissoes' => $permissoes[$modulo]->values(),
            ])
            ->values();
    }
}

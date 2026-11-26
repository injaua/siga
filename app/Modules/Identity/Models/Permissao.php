<?php

namespace App\Modules\Identity\Models;

use App\Modules\Organizations\Enums\NivelOrganizacional;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Permissão do catálogo. As do sistema (App\Modules\Identity\Support\CatalogoAcessos) controlam as
 * funcionalidades da aplicação; a administração pode renomeá-las e criar outras permissões.
 *
 * As contas da plataforma podem receber qualquer permissão; nos restantes níveis aplica-se
 * a lista "niveis".
 */
#[Table('permissoes')]
#[Fillable(['chave', 'nome', 'descricao', 'modulo', 'niveis', 'sistema'])]
class Permissao extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'niveis' => 'array',
            'sistema' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Perfil, $this>
     */
    public function perfis(): BelongsToMany
    {
        return $this->belongsToMany(Perfil::class, 'perfil_permissao');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'permissao_user');
    }

    public function aplicavelA(NivelOrganizacional $nivel): bool
    {
        return $nivel === NivelOrganizacional::Plataforma || in_array($nivel->value, $this->niveis, true);
    }

    /**
     * Permissões que podem ser atribuídas a perfis e utilizadores do nível indicado.
     *
     * @return Collection<int, Permissao>
     */
    public static function doNivel(NivelOrganizacional $nivel): Collection
    {
        return static::query()->orderBy('modulo')->orderBy('id')->get()
            ->filter(fn (Permissao $permissao) => $permissao->aplicavelA($nivel))
            ->values();
    }
}

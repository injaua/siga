<?php

namespace App\Modules\Identity\Models;

use App\Modules\Identity\Policies\PerfilPolicy;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Organizations\Models\Entidade;
use Database\Factories\PerfilFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Perfil (tipo de utilizador) com um conjunto de permissões.
 *
 * Os perfis do sistema (sistema = true) são o modelo inicial de cada nível: o nome, a descrição
 * e as permissões podem ser ajustados pela administração da plataforma. Os perfis globais
 * (entidade_id nulo) servem todas as entidades do nível; cada rede ou escola pode criar os seus.
 */
#[UseFactory(PerfilFactory::class)]
#[UsePolicy(PerfilPolicy::class)]
#[Table('perfis')]
#[Fillable(['entidade_id', 'slug', 'nome', 'grupo', 'nivel', 'descricao', 'restricoes', 'sistema'])]
class Perfil extends Model
{
    /** @use HasFactory<PerfilFactory> */
    use HasFactory;

    /**
     * Perfil do Administrador da plataforma: tem sempre todas as permissões da plataforma,
     * para que a administração nunca perca o acesso.
     */
    public const ADMINISTRADOR = 'admin';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nivel' => NivelOrganizacional::class,
            'sistema' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Entidade, $this>
     */
    public function entidade(): BelongsTo
    {
        return $this->belongsTo(Entidade::class);
    }

    /**
     * @return BelongsToMany<Permissao, $this>
     */
    public function permissoes(): BelongsToMany
    {
        return $this->belongsToMany(Permissao::class, 'perfil_permissao');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'perfil_user');
    }

    /**
     * Perfis do sistema, identificados pelo slug.
     */
    public static function doSistema(string $slug): ?self
    {
        return static::query()->whereNull('entidade_id')->where('slug', $slug)->first();
    }

    public function isAdministrador(): bool
    {
        return $this->sistema && $this->entidade_id === null && $this->slug === self::ADMINISTRADOR;
    }

    /**
     * Perfis que podem ser atribuídos a utilizadores da entidade indicada (nula = contas da
     * plataforma): os globais do nível e os criados pela entidade ou pela sua rede.
     *
     * @param  Builder<Perfil>  $query
     */
    #[Scope]
    protected function atribuiveisEm(Builder $query, ?Entidade $entidade): void
    {
        if ($entidade === null) {
            $query->where('nivel', NivelOrganizacional::Plataforma->value)->whereNull('entidade_id');

            return;
        }

        $query->where('nivel', $entidade->nivel->value)->where(fn (Builder $sub) => $sub
            ->whereNull('entidade_id')
            ->orWhereIn('entidade_id', $entidade->idsAscendentes()));
    }
}

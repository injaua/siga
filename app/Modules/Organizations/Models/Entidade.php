<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Organizations\Policies\EntidadePolicy;
use Database\Factories\EntidadeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Entidade organizacional: uma Escola ou uma Rede de escolas.
 *
 * Uma escola pode pertencer a uma rede (rede_id), que a administra. A localização
 * administrativa da escola (província, distrito e ZIP) é guardada nos seus próprios dados.
 */
#[Table('entidades')]
#[Fillable([
    'nivel', 'rede_id', 'nome', 'codigo', 'provincia', 'distrito', 'zip',
    'localizacao', 'contacto', 'email', 'tipo_escola', 'nivel_ensino', 'activo',
])]
#[UseFactory(EntidadeFactory::class)]
#[UsePolicy(EntidadePolicy::class)]
class Entidade extends Model
{
    /** @use HasFactory<EntidadeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nivel' => NivelOrganizacional::class,
            'activo' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Entidade, $this>
     */
    public function rede(): BelongsTo
    {
        return $this->belongsTo(Entidade::class, 'rede_id');
    }

    /**
     * Escolas administradas pela rede.
     *
     * @return HasMany<Entidade, $this>
     */
    public function escolasDaRede(): HasMany
    {
        return $this->hasMany(Entidade::class, 'rede_id');
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Perfis criados por esta entidade.
     *
     * @return HasMany<Perfil, $this>
     */
    public function perfis(): HasMany
    {
        return $this->hasMany(Perfil::class);
    }

    /**
     * @param  Builder<Entidade>  $query
     */
    #[Scope]
    protected function escolas(Builder $query): void
    {
        $query->where('nivel', NivelOrganizacional::Escola->value);
    }

    /**
     * @param  Builder<Entidade>  $query
     */
    #[Scope]
    protected function redes(Builder $query): void
    {
        $query->where('nivel', NivelOrganizacional::Rede->value);
    }

    public function isEscola(): bool
    {
        return $this->nivel === NivelOrganizacional::Escola;
    }

    public function isRede(): bool
    {
        return $this->nivel === NivelOrganizacional::Rede;
    }

    /**
     * A própria entidade e, numa rede, as escolas que administra.
     *
     * @return list<int>
     */
    public function idsNaJurisdicao(): array
    {
        if (! $this->isRede()) {
            return [$this->id];
        }

        return [$this->id, ...$this->escolasDaRede()->pluck('id')->all()];
    }

    /**
     * A própria entidade e a rede a que pertence (de onde herda perfis).
     *
     * @return list<int>
     */
    public function idsAscendentes(): array
    {
        return array_values(array_filter([$this->id, $this->rede_id]));
    }

    /**
     * Localização administrativa da escola (ex.: "Maputo › Namaacha › ZIP Sede").
     */
    public function localizacaoAdministrativa(): string
    {
        return implode(' › ', array_filter([$this->provincia, $this->distrito, $this->zip]));
    }
}

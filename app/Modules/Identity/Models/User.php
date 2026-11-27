<?php

namespace App\Modules\Identity\Models;

use App\Modules\Identity\Policies\UserPolicy;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Planning\Models\FuncaoPedagogica;
use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Models\Encarregado;
use App\Modules\Teachers\Models\Professor;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

/**
 * Utilizador do sistema. Pertence a uma escola ou a uma rede de escolas; sem entidade é uma
 * conta da plataforma (Administrador). As permissões resultam dos perfis atribuídos e das
 * permissões directas adicionais.
 */
#[UseFactory(UserFactory::class)]
#[UsePolicy(UserPolicy::class)]
#[Fillable(['entidade_id', 'name', 'email', 'foto_path', 'telefone', 'password', 'ativo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var Collection<int, Aluno>|null
     */
    private ?Collection $representadosEmCache = null;

    /**
     * @var array<string, true>|null
     */
    private ?array $permissoesEmCache = null;

    /**
     * @var list<int>|null
     */
    private ?array $jurisdicaoEmCache = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'ativo' => 'boolean',
        ];
    }

    /**
     * Endereço público da imagem de perfil (nulo = sem imagem).
     */
    public function fotoUrl(): ?string
    {
        return $this->foto_path ? Storage::disk('public')->url($this->foto_path) : null;
    }

    /**
     * @return BelongsTo<Entidade, $this>
     */
    public function entidade(): BelongsTo
    {
        return $this->belongsTo(Entidade::class);
    }

    /**
     * @return BelongsToMany<Perfil, $this>
     */
    public function perfis(): BelongsToMany
    {
        return $this->belongsToMany(Perfil::class, 'perfil_user');
    }

    /**
     * Permissões atribuídas directamente ao utilizador, além das dos perfis.
     *
     * @return BelongsToMany<Permissao, $this>
     */
    public function permissoesDirectas(): BelongsToMany
    {
        return $this->belongsToMany(Permissao::class, 'permissao_user');
    }

    /**
     * @return HasOne<Aluno, $this>
     */
    public function aluno(): HasOne
    {
        return $this->hasOne(Aluno::class);
    }

    /**
     * @return HasOne<Professor, $this>
     */
    public function professor(): HasOne
    {
        return $this->hasOne(Professor::class);
    }

    /**
     * Funções pedagógicas (delegado de disciplina, coordenador de ciclo, director de turma…).
     *
     * @return HasMany<FuncaoPedagogica, $this>
     */
    public function funcoesPedagogicas(): HasMany
    {
        return $this->hasMany(FuncaoPedagogica::class);
    }

    /**
     * @return HasOne<Encarregado, $this>
     */
    public function encarregado(): HasOne
    {
        return $this->hasOne(Encarregado::class);
    }

    /**
     * Nível do utilizador: o da sua entidade (rede ou escola) ou, sem entidade, a Plataforma.
     */
    public function nivel(): NivelOrganizacional
    {
        return $this->entidade_id === null ? NivelOrganizacional::Plataforma : $this->entidade->nivel;
    }

    /**
     * Conta da plataforma (Administrador): âmbito sobre todas as escolas e redes.
     */
    public function isPlataforma(): bool
    {
        return $this->entidade_id === null;
    }

    /**
     * Chaves de todas as permissões efectivas (perfis + permissões directas).
     *
     * @return list<string>
     */
    public function permissoes(): array
    {
        if ($this->permissoesEmCache === null) {
            $this->loadMissing(['perfis.permissoes', 'permissoesDirectas']);

            $chaves = $this->perfis->flatMap(fn (Perfil $perfil) => $perfil->permissoes->pluck('chave'))
                ->merge($this->permissoesDirectas->pluck('chave'));

            $this->permissoesEmCache = $chaves->unique()->mapWithKeys(fn (string $chave) => [$chave => true])->all();
        }

        return array_keys($this->permissoesEmCache);
    }

    /**
     * O utilizador tem pelo menos uma das permissões indicadas.
     */
    public function temPermissao(string ...$chaves): bool
    {
        $this->permissoes();

        foreach ($chaves as $chave) {
            if (isset($this->permissoesEmCache[$chave])) {
                return true;
            }
        }

        return false;
    }

    public function temPerfil(string $slug): bool
    {
        return $this->perfis->contains('slug', $slug);
    }

    /**
     * Esquece as permissões e a jurisdição em cache (após alterar perfis, permissões ou as
     * escolas de uma rede, e no início de cada pedido).
     */
    public function refrescarPermissoes(): void
    {
        $this->permissoesEmCache = null;
        $this->jurisdicaoEmCache = null;
        $this->representadosEmCache = null;
        $this->unsetRelation('perfis')->unsetRelation('permissoesDirectas');
    }

    /**
     * Entidades no âmbito do utilizador: a sua e, numa rede, as escolas da rede.
     * Nulo = todas (plataforma).
     *
     * @return list<int>|null
     */
    public function jurisdicao(): ?array
    {
        if ($this->isPlataforma()) {
            return null;
        }

        return $this->jurisdicaoEmCache ??= $this->entidade?->idsNaJurisdicao() ?? [];
    }

    /**
     * A entidade (nula = contas da plataforma) está no âmbito do utilizador.
     */
    public function abrange(?int $entidadeId): bool
    {
        if ($this->isPlataforma()) {
            return true;
        }

        return $entidadeId !== null && in_array($entidadeId, $this->jurisdicao(), true);
    }

    /**
     * Alunos cujos dados escolares o utilizador pode consultar como aluno:
     * o próprio (aluno) ou os educandos (encarregado de educação).
     *
     * @return Collection<int, Aluno>
     */
    public function alunosRepresentados(): Collection
    {
        if ($this->representadosEmCache !== null) {
            return $this->representadosEmCache;
        }

        if ($this->temPermissao('portal.aluno') && $this->aluno !== null) {
            return $this->representadosEmCache = new Collection([$this->aluno]);
        }

        if ($this->temPermissao('portal.encarregado') && $this->encarregado !== null) {
            // Com a matrícula actual: os educandos chegam juntos e é o que as páginas do aluno lêem.
            return $this->representadosEmCache = $this->encarregado->educandos()->with(['user', 'matriculaActual.turma'])->get();
        }

        return $this->representadosEmCache = new Collection;
    }

    public function representaAluno(int $alunoId): bool
    {
        return $this->alunosRepresentados()->contains('id', $alunoId);
    }

    /**
     * O aluno em foco: o próprio aluno, ou o educando indicado (por omissão o primeiro).
     */
    public function alunoRepresentado(?int $alunoId = null): ?Aluno
    {
        $alunos = $this->alunosRepresentados();

        return $alunoId ? $alunos->firstWhere('id', $alunoId) : $alunos->first();
    }

    /**
     * Acede à área do aluno (como aluno ou como encarregado de educação).
     */
    public function isAreaAluno(): bool
    {
        return $this->temPermissao('portal.aluno', 'portal.encarregado');
    }

    /**
     * Acompanha toda a actividade pedagógica da escola (gestão, direcção, supervisão).
     */
    public function supervisionaPedagogia(): bool
    {
        return $this->temPermissao('pedagogico.supervisionar');
    }
}

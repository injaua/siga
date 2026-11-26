<?php

namespace App\Modules\Documents\Models;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Documento: visível só para o autor (privado), para toda a escola, ou para os perfis e
 * utilizadores seleccionados, e para quem o recebeu (envios). O autor arruma-o numa pasta.
 */
#[Table('documentos')]
#[Fillable(['user_id', 'pasta_id', 'titulo', 'descricao', 'categoria', 'ficheiro_path', 'nome_original', 'mime', 'tamanho', 'visibilidade'])]
#[Hidden(['ficheiro_path'])]
class Documento extends Model
{
    use PertenceAEscola;

    public const VISIBILIDADES = ['privado', 'escola', 'seleccionados'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<PastaDocumento, $this>
     */
    public function pasta(): BelongsTo
    {
        return $this->belongsTo(PastaDocumento::class, 'pasta_id');
    }

    /**
     * Envios do documento a pessoas (caixa de recebidos de cada uma).
     *
     * @return HasMany<EnvioDocumento, $this>
     */
    public function envios(): HasMany
    {
        return $this->hasMany(EnvioDocumento::class);
    }

    /**
     * @return BelongsToMany<Perfil, $this>
     */
    public function perfisPartilha(): BelongsToMany
    {
        return $this->belongsToMany(Perfil::class, 'documento_partilhas');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function utilizadoresPartilha(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'documento_utilizadores');
    }
}

<?php

namespace App\Modules\Documents\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pasta dos documentos de um utilizador (pode ter subpastas).
 */
#[Table('pastas_documentos')]
#[Fillable(['user_id', 'pasta_pai_id', 'nome'])]
class PastaDocumento extends Model
{
    use PertenceAEscola;

    /**
     * @return BelongsTo<User, $this>
     */
    public function dono(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<PastaDocumento, $this>
     */
    public function pai(): BelongsTo
    {
        return $this->belongsTo(self::class, 'pasta_pai_id');
    }

    /**
     * @return HasMany<PastaDocumento, $this>
     */
    public function subpastas(): HasMany
    {
        return $this->hasMany(self::class, 'pasta_pai_id');
    }

    /**
     * @return HasMany<Documento, $this>
     */
    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class, 'pasta_id');
    }

    /**
     * Caminho desde a raiz (ex.: Planificações › 2026), para a navegação.
     *
     * @return list<array{id: int, nome: string}>
     */
    public function caminho(): array
    {
        $caminho = [];
        $pasta = $this;

        for ($nivel = 0; $pasta !== null && $nivel < 20; $nivel++) {
            array_unshift($caminho, ['id' => $pasta->id, 'nome' => $pasta->nome]);
            $pasta = $pasta->pasta_pai_id ? self::query()->find($pasta->pasta_pai_id) : null;
        }

        return $caminho;
    }

    /**
     * A pasta está dentro desta (ou é a própria): impede mover uma pasta para dentro de si mesma.
     */
    public function contem(?int $pastaId): bool
    {
        return $pastaId !== null && collect($pastaId === $this->id ? [['id' => $pastaId]] : self::query()->findOrFail($pastaId)->caminho())->contains('id', $this->id);
    }
}

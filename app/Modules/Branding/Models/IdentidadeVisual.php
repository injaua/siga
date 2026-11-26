<?php

namespace App\Modules\Branding\Models;

use App\Modules\Branding\Policies\IdentidadeVisualPolicy;
use App\Modules\Organizations\Models\Entidade;
use Database\Factories\IdentidadeVisualFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Identidade visual (nome, sigla, logótipo, favicon, cores, contactos) de um nível: a da
 * plataforma (entidade_id nulo), a de uma rede ou a de uma escola. Os campos vazios herdam
 * do nível acima.
 */
#[Table('identidades_visuais')]
#[Fillable(['entidade_id', 'nome', 'sigla', 'slogan', 'cor_primaria', 'cor_secundaria', 'logo_path', 'favicon_path', 'email', 'telefone', 'website', 'rodape'])]
#[UseFactory(IdentidadeVisualFactory::class)]
#[UsePolicy(IdentidadeVisualPolicy::class)]
class IdentidadeVisual extends Model
{
    /** @use HasFactory<IdentidadeVisualFactory> */
    use HasFactory;

    /**
     * Campos de texto que podem ser personalizados (e herdados).
     *
     * @var list<string>
     */
    public const CAMPOS = ['nome', 'sigla', 'slogan', 'cor_primaria', 'cor_secundaria', 'email', 'telefone', 'website', 'rodape'];

    /**
     * Ficheiros de imagem que podem ser personalizados (e herdados): campo => coluna.
     *
     * @var array<string, string>
     */
    public const IMAGENS = ['logo' => 'logo_path', 'favicon' => 'favicon_path'];

    /**
     * @return BelongsTo<Entidade, $this>
     */
    public function entidade(): BelongsTo
    {
        return $this->belongsTo(Entidade::class);
    }

    public function isDaPlataforma(): bool
    {
        return $this->entidade_id === null;
    }
}

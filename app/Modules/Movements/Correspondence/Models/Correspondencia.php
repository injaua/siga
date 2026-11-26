<?php

namespace App\Modules\Movements\Correspondence\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Concerns\PertenceAEscola;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registo de expediente: correspondência recebida (entrada) ou expedida (saída), com número
 * sequencial por ano e sentido, despacho e encaminhamento.
 */
#[Table('correspondencias')]
#[Fillable(['sentido', 'numero', 'data', 'entidade_externa', 'assunto', 'tipo_documento', 'referencia_externa', 'prioridade', 'prazo', 'estado', 'despacho', 'encaminhado_para_id', 'ficheiro_path', 'nome_original', 'user_id'])]
#[Hidden(['ficheiro_path'])]
class Correspondencia extends Model
{
    use PertenceAEscola;

    public const SENTIDOS = ['entrada', 'saida'];

    public const TIPOS_DOCUMENTO = ['oficio', 'carta', 'circular', 'requerimento', 'despacho', 'nota', 'convite', 'outro'];

    public const PRIORIDADES = ['normal', 'urgente', 'confidencial'];

    public const ESTADOS = ['registada', 'em_despacho', 'despachada', 'respondida', 'arquivada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
            'prazo' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function encaminhadoPara(): BelongsTo
    {
        return $this->belongsTo(User::class, 'encaminhado_para_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

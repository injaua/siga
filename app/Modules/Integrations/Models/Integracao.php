<?php

namespace App\Modules\Integrations\Models;

use App\Modules\Organizations\Models\Entidade;
use Database\Factories\IntegracaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Integração externa de uma escola ou rede: tipo (ia, sms, whatsapp, mpesa, emola), driver (provedor),
 * credenciais cifradas e opções (modelo, URL, funcionalidades activas…).
 */
#[Table('integracoes')]
#[Fillable(['entidade_id', 'tipo', 'activo', 'driver', 'credenciais', 'opcoes'])]
#[Hidden(['credenciais'])]
#[UseFactory(IntegracaoFactory::class)]
class Integracao extends Model
{
    /** @use HasFactory<IntegracaoFactory> */
    use HasFactory;

    public const IA = 'ia';

    public const SMS = 'sms';

    public const WHATSAPP = 'whatsapp';

    public const MPESA = 'mpesa';

    public const EMOLA = 'emola';

    /**
     * Tipos, drivers disponíveis e permissão necessária para configurar.
     *
     * @var array<string, array{drivers: list<string>, permissao: string}>
     */
    public const TIPOS = [
        self::IA => ['drivers' => ['anthropic', 'openai', 'gemini', 'simulado'], 'permissao' => 'ia.configurar'],
        self::SMS => ['drivers' => ['twilio', 'http', 'registo'], 'permissao' => 'comunicacao.configurar'],
        self::WHATSAPP => ['drivers' => ['meta', 'twilio', 'registo'], 'permissao' => 'comunicacao.configurar'],
        self::MPESA => ['drivers' => ['mpesa', 'simulado'], 'permissao' => 'financas.configurar'],
        self::EMOLA => ['drivers' => ['http', 'simulado'], 'permissao' => 'financas.configurar'],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'credenciais' => 'encrypted:array',
            'opcoes' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Entidade, $this>
     */
    public function entidade(): BelongsTo
    {
        return $this->belongsTo(Entidade::class);
    }

    public function credencial(string $chave): ?string
    {
        return $this->credenciais[$chave] ?? null;
    }

    public function opcao(string $chave, mixed $padrao = null): mixed
    {
        return $this->opcoes[$chave] ?? $padrao;
    }
}

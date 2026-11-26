<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Models\Bem;
use App\Modules\Inventory\Models\OcorrenciaBem;
use Illuminate\Support\Facades\DB;

/**
 * Vida dos bens do património: cada ocorrência actualiza o estado ou a localização do bem.
 */
class InventarioService
{
    /**
     * Estado em que o bem fica após cada tipo de ocorrência (nulo = não muda).
     *
     * @var array<string, string|null>
     */
    private const ESTADO_APOS = [
        'transferencia' => null,
        'avaria' => 'avariado',
        'manutencao' => null,
        'reparacao' => 'bom',
        'abate' => 'abatido',
    ];

    /**
     * @param  array{tipo: string, data: string, descricao: string, custo?: float|null, localizacao_nova?: string|null}  $dados
     */
    public function registarOcorrencia(Bem $bem, array $dados, ?int $userId = null): OcorrenciaBem
    {
        return DB::transaction(function () use ($bem, $dados, $userId) {
            $ocorrencia = $bem->ocorrencias()->create([...$dados, 'user_id' => $userId]);

            $bem->update(array_filter([
                'estado' => self::ESTADO_APOS[$dados['tipo']] ?? null,
                'localizacao' => $dados['tipo'] === 'transferencia' ? ($dados['localizacao_nova'] ?? null) : null,
            ]));

            return $ocorrencia;
        });
    }

    /**
     * Valor total e número de bens por estado e por categoria.
     *
     * @return array{total_bens: int, valor_total: float, por_estado: array<string, int>, por_categoria: array<string, int>}
     */
    public function resumo(): array
    {
        return [
            'total_bens' => Bem::query()->where('estado', '!=', 'abatido')->count(),
            'valor_total' => round((float) Bem::query()->where('estado', '!=', 'abatido')->sum('valor_aquisicao'), 2),
            'por_estado' => Bem::query()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado')->map(fn ($total) => (int) $total)->all(),
            'por_categoria' => Bem::query()->selectRaw("coalesce(categoria, '—') as categoria, count(*) as total")->groupBy('categoria')->pluck('total', 'categoria')->map(fn ($total) => (int) $total)->all(),
        ];
    }
}

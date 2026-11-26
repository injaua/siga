<?php

namespace App\Modules\Movements\Stock\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Movements\Stock\Models\Artigo;
use App\Modules\Movements\Stock\Models\MovimentoStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Entradas e saídas de materiais do armazém. O stock de cada artigo nunca fica negativo.
 */
class StockService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * @param  array{artigo_id: int, tipo: string, motivo: string, quantidade: float|int|string, custo_unitario?: float|int|string|null, data: string, documento?: string|null, terceiro?: string|null, observacoes?: string|null}  $dados
     *
     * @throws ValidationException
     */
    public function registar(array $dados, ?int $userId = null): MovimentoStock
    {
        return DB::transaction(function () use ($dados, $userId) {
            $artigo = Artigo::query()->lockForUpdate()->findOrFail($dados['artigo_id']);
            $quantidade = round((float) $dados['quantidade'], 2);

            if ($dados['tipo'] === 'saida' && $quantidade > (float) $artigo->quantidade) {
                throw ValidationException::withMessages(['quantidade' => __('Stock insuficiente: há :quantidade :unidade de :artigo.', [
                    'quantidade' => rtrim(rtrim(number_format((float) $artigo->quantidade, 2, ',', ''), '0'), ','),
                    'unidade' => $artigo->unidade,
                    'artigo' => $artigo->nome,
                ])]);
            }

            $movimento = $artigo->movimentos()->create([...$dados, 'quantidade' => $quantidade, 'user_id' => $userId]);
            // A quantidade não é editável no formulário do artigo: só os movimentos a alteram.
            $artigo->forceFill(['quantidade' => round((float) $artigo->quantidade + ($dados['tipo'] === 'entrada' ? $quantidade : -$quantidade), 2)])->save();

            $this->auditoria->registar("stock.{$dados['tipo']}", __(':tipo de :quantidade :unidade de :artigo', [
                'tipo' => $dados['tipo'] === 'entrada' ? __('Entrada') : __('Saída'),
                'quantidade' => $quantidade,
                'unidade' => $artigo->unidade,
                'artigo' => $artigo->nome,
            ]), $movimento, ['motivo' => $dados['motivo']]);

            return $movimento;
        });
    }
}

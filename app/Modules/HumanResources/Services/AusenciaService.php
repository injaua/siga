<?php

namespace App\Modules\HumanResources\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\HumanResources\Models\Ausencia;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\Identity\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Férias, dispensas e licenças: pedido (pelo próprio ou pelos RH), aprovação ou rejeição.
 * Não se sobrepõem a outra ausência pedida ou aprovada do mesmo funcionário.
 */
class AusenciaService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * @param  array{tipo: string, inicio: string, fim: string, motivo?: string|null}  $dados
     *
     * @throws ValidationException
     */
    public function pedir(Funcionario $funcionario, array $dados, User $autor, bool $aprovarJa = false): Ausencia
    {
        $sobreposta = $funcionario->ausencias()
            ->whereIn('estado', ['pedida', 'aprovada'])
            ->whereDate('inicio', '<=', $dados['fim'])
            ->whereDate('fim', '>=', $dados['inicio'])
            ->exists();

        if ($sobreposta) {
            throw ValidationException::withMessages(['inicio' => __('Já existe uma ausência pedida ou aprovada neste período.')]);
        }

        $ausencia = $funcionario->ausencias()->create([
            ...$dados,
            'dias' => $this->diasUteis($dados['inicio'], $dados['fim']),
            'estado' => $aprovarJa ? 'aprovada' : 'pedida',
            'user_id' => $autor->id,
            'decidido_por' => $aprovarJa ? $autor->id : null,
            'decidido_em' => $aprovarJa ? now() : null,
        ]);

        $this->auditoria->registar('ausencia.registada', __(':tipo de :nome (:dias dias)', [
            'tipo' => __($dados['tipo']), 'nome' => $funcionario->nome, 'dias' => $ausencia->dias,
        ]), $ausencia);

        return $ausencia;
    }

    /**
     * @throws ValidationException
     */
    public function decidir(Ausencia $ausencia, bool $aprovada, ?string $observacao, User $decisor): Ausencia
    {
        if ($ausencia->estado !== 'pedida') {
            throw ValidationException::withMessages(['estado' => __('Este pedido já foi decidido.')]);
        }

        $ausencia->update([
            'estado' => $aprovada ? 'aprovada' : 'rejeitada',
            'observacao_decisao' => $observacao,
            'decidido_por' => $decisor->id,
            'decidido_em' => now(),
        ]);

        $this->auditoria->registar('ausencia.decidida', __('Pedido de :nome :decisao', [
            'nome' => $ausencia->funcionario->nome, 'decisao' => $aprovada ? __('aprovado') : __('rejeitado'),
        ]), $ausencia);

        return $ausencia;
    }

    /**
     * Dias úteis (segunda a sexta) entre as duas datas, inclusive.
     */
    public function diasUteis(string $inicio, string $fim): int
    {
        return collect(CarbonPeriod::create(Carbon::parse($inicio), Carbon::parse($fim)))
            ->reject(fn (Carbon $dia) => $dia->isWeekend())
            ->count();
    }
}

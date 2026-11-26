<?php

namespace App\Modules\Integrations\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Integrations\Models\Integracao;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Support\Arr;

/**
 * Integrações de cada escola ou rede.
 *
 * Regra: a integração só funciona numa escola que a tenha activado. A escola pode ter o seu
 * próprio provedor e credenciais ou, se pertencer a uma rede, usar os da rede (quando a rede
 * os disponibiliza, isto é, os tem activos).
 */
class IntegracaoService
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /**
     * Configuração em vigor para a escola (nula = desactivada ou sem provedor).
     */
    public function efectiva(Entidade $escola, string $tipo): ?Integracao
    {
        $propria = $this->propria($escola, $tipo);

        if (! $propria->exists || ! $propria->activo) {
            return null;
        }

        if (filled($propria->driver)) {
            return $propria;
        }

        $daRede = $escola->rede_id ? Integracao::query()->where('entidade_id', $escola->rede_id)->where('tipo', $tipo)->first() : null;

        if ($daRede === null || ! $daRede->activo || blank($daRede->driver)) {
            return null;
        }

        // As opções próprias da escola (ex.: funcionalidades activas) prevalecem sobre as da rede.
        return (clone $daRede)->forceFill(['opcoes' => [...($daRede->opcoes ?? []), ...array_filter($propria->opcoes ?? [], fn ($valor) => $valor !== null)]]);
    }

    public function propria(Entidade $entidade, string $tipo): Integracao
    {
        return Integracao::query()->firstOrNew(['entidade_id' => $entidade->id, 'tipo' => $tipo], ['activo' => false, 'opcoes' => []]);
    }

    /**
     * Guarda a configuração; credenciais em branco mantêm as anteriores.
     *
     * @param  array{activo?: bool, driver?: string|null, credenciais?: array<string, string|null>, opcoes?: array<string, mixed>}  $dados
     */
    public function guardar(Entidade $entidade, string $tipo, array $dados): Integracao
    {
        $integracao = $this->propria($entidade, $tipo);
        $credenciais = [...($integracao->credenciais ?? []), ...array_filter($dados['credenciais'] ?? [], fn ($valor) => filled($valor))];

        $integracao->fill([
            ...Arr::only($dados, ['activo', 'driver']),
            'credenciais' => $credenciais,
            'opcoes' => $dados['opcoes'] ?? $integracao->opcoes ?? [],
        ])->save();

        $this->auditoria->registar('integracao.actualizada', __('Integração :tipo configurada em :nome', [
            'tipo' => $tipo,
            'nome' => $entidade->nome,
        ]), $integracao, ['activo' => $integracao->activo, 'driver' => $integracao->driver], $entidade->id);

        return $integracao;
    }
}

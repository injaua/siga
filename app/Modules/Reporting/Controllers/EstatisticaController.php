<?php

namespace App\Modules\Reporting\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Reporting\Services\ComparativoRedeService;
use App\Modules\Reporting\Services\EstatisticaOficialService;
use App\Shared\Controllers\Controller;
use App\Shared\Support\FolhaCalculo;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Mapas estatísticos da escola, comparativo das escolas da rede e exportação genérica de
 * tabelas para Excel ou CSV.
 */
class EstatisticaController extends Controller
{
    public function oficial(Request $request, string $tipo, EstatisticaOficialService $estatisticas): JsonResponse
    {
        // Os mapas oficiais são da escola inteira: quem tem um âmbito pedagógico usa os relatórios por turma.
        abort_if(app(AmbitoPedagogico::class)->restrito($request->user(), 'relatorios.administrativos', 'relatorios.pedagogicos', 'estatisticas.ver'), 403,
            __('Os mapas oficiais são da escola inteira. Use os relatórios das turmas do seu âmbito.'));

        abort_unless(in_array($tipo, ['efectivos', 'aproveitamento'], true), 404);

        $id = $request->validate(['ano_lectivo_id' => ['nullable', 'integer', NaEscola::existe('anos_lectivos')]])['ano_lectivo_id'] ?? null;
        $ano = $id ? AnoLectivo::query()->findOrFail($id) : AnoLectivo::corrente();
        abort_if($ano === null, 422, __('Não há ano lectivo activo.'));

        return response()->json(['data' => $tipo === 'efectivos' ? $estatisticas->efectivos($ano) : $estatisticas->aproveitamento($ano)]);
    }

    public function comparativo(Request $request, ComparativoRedeService $comparativo): JsonResponse
    {
        abort_if($request->user()->entidade?->isEscola(), 403, __('O comparativo é para a rede de escolas e para a plataforma.'));

        return response()->json(['data' => [...$comparativo->comparar($request->user()), 'indicadores' => ComparativoRedeService::INDICADORES]]);
    }

    /**
     * Exporta a tabela que o utilizador está a ver (os dados vêm da própria página, a que já tem
     * acesso), em Excel ou CSV.
     */
    public function exportar(Request $request, AuditoriaService $auditoria): Response
    {
        $dados = $request->validate([
            'formato' => ['required', Rule::in(['xlsx', 'csv'])],
            'titulo' => ['required', 'string', 'max:120'],
            'colunas' => ['required', 'array', 'min:1', 'max:60'],
            'colunas.*' => ['nullable', 'string', 'max:120'],
            'linhas' => ['present', 'array', 'max:20000'],
            'linhas.*' => ['array'],
        ]);

        $linhas = array_map(fn (array $linha) => array_map(fn ($valor) => is_scalar($valor) || $valor === null ? $valor : json_encode($valor), array_values($linha)), $dados['linhas']);
        $nome = Str::slug($dados['titulo']).'-'.today()->format('Y-m-d').'.'.$dados['formato'];

        $auditoria->registar('dados.exportados', __('Exportação: :titulo (:n linhas)', ['titulo' => $dados['titulo'], 'n' => count($linhas)]));

        return $dados['formato'] === 'xlsx'
            ? response(FolhaCalculo::xlsx($dados['titulo'], $dados['colunas'], $linhas), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$nome.'"',
            ])
            : response(FolhaCalculo::csv($dados['colunas'], $linhas), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$nome.'"',
            ]);
    }
}

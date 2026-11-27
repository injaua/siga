<?php

namespace App\Modules\Schools\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Branding\Services\IdentidadeVisualService;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Support\ContextoEscola;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Informação institucional mostrada na página pública (sem autenticação).
 *
 * Com várias escolas registadas, a escola é indicada pelo parâmetro "escola" (código ou id);
 * sem ele, e havendo mais do que uma escola, devolve a informação geral da plataforma.
 */
class PublicoController extends Controller
{
    public function __invoke(Request $request, ContextoEscola $contexto, IdentidadeVisualService $identidades): JsonResponse
    {
        $escola = $this->escola($request);

        if ($escola === null) {
            return response()->json(['data' => [
                'escola' => null,
                'identidade' => $identidades->efectiva(null),
                'total_escolas' => Entidade::query()->escolas()->where('activo', true)->count(),
                'distrito' => null,
                'provincia' => null,
                'zip' => null,
                'endereco' => null,
                'contacto' => null,
                'director' => null,
                'ano_lectivo' => null,
                'trimestre_actual' => null,
                'inscricao' => null,
                'escolas_inscricao' => $this->escolasComInscricoesAbertas(),
            ]]);
        }

        return $contexto->executarEm($escola, function () use ($escola, $identidades) {
            $config = Configuracao::todas();
            $ano = AnoLectivo::corrente();

            return response()->json(['data' => [
                'escola' => $escola->nome,
                'identidade' => $identidades->efectiva($escola),
                'distrito' => $escola->distrito ?? $config['escola_distrito'],
                'provincia' => $escola->provincia ?? $config['escola_provincia'],
                'zip' => $escola->zip ?? $config['escola_zip'],
                'endereco' => $config['escola_endereco'],
                'contacto' => $config['escola_contacto'],
                'director' => $config['escola_director'],
                'ano_lectivo' => $ano?->ano,
                'trimestre_actual' => (int) $config['trimestre_actual'],
                'inscricao' => [
                    'codigo' => $escola->codigo ?? (string) $escola->id,
                    'abertas' => $config['inscricoes_abertas'] === '1',
                ],
            ]]);
        });
    }

    /**
     * Escolas com a pré-inscrição online aberta, para a página geral da plataforma.
     *
     * @return list<array{nome: string, codigo: string}>
     */
    private function escolasComInscricoesAbertas(): array
    {
        $abertas = Configuracao::query()->withoutGlobalScope('escola')
            ->where('chave', 'inscricoes_abertas')->where('valor', '1')
            ->pluck('escola_id');

        return Entidade::query()->escolas()->where('activo', true)->whereIn('id', $abertas)
            ->orderBy('nome')->get(['id', 'nome', 'codigo'])
            ->map(fn (Entidade $escola) => ['nome' => $escola->nome, 'codigo' => $escola->codigo ?? (string) $escola->id])
            ->values()->all();
    }

    private function escola(Request $request): ?Entidade
    {
        $escolas = Entidade::query()->escolas()->where('activo', true);

        if ($request->filled('escola')) {
            $indicada = $request->string('escola')->toString();

            return (clone $escolas)->where(fn ($query) => $query->where('codigo', $indicada)->orWhere('id', (int) $indicada))->first();
        }

        return (clone $escolas)->count() === 1 ? $escolas->first() : null;
    }
}

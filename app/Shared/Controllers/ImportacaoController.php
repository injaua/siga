<?php

namespace App\Shared\Controllers;

use App\Shared\Services\ImportacaoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;

/**
 * Importação em massa: tipos disponíveis, modelo em Excel, validação prévia e importação.
 */
class ImportacaoController extends Controller
{
    public function __construct(private readonly ImportacaoService $importacao) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => collect($this->importacao->tiposPermitidos($request->user()))->map(fn (string $tipo) => [
            'tipo' => $tipo,
            'titulo' => __(ImportacaoService::TIPOS[$tipo]['titulo']),
            'colunas' => collect(ImportacaoService::TIPOS[$tipo]['colunas'])->map(fn (string $rotulo) => __($rotulo))->all(),
        ])->values()]);
    }

    public function modelo(Request $request, string $tipo): Response
    {
        $this->autorizar($request, $tipo);

        return response($this->importacao->modelo($tipo), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="modelo-'.$tipo.'.xlsx"',
        ]);
    }

    public function validar(Request $request, string $tipo): JsonResponse
    {
        $this->autorizar($request, $tipo);
        [$caminho, $extensao] = $this->ficheiro($request);

        $linhas = $this->lerOuFalhar(fn () => $this->importacao->analisar($tipo, $caminho, $extensao));

        return response()->json(['data' => [
            'linhas' => $linhas,
            'validas' => count(array_filter($linhas, fn (array $l) => $l['erros'] === [])),
            'invalidas' => count(array_filter($linhas, fn (array $l) => $l['erros'] !== [])),
        ]]);
    }

    public function importar(Request $request, string $tipo): JsonResponse
    {
        $this->autorizar($request, $tipo);
        [$caminho, $extensao] = $this->ficheiro($request);

        return response()->json(['data' => $this->lerOuFalhar(fn () => $this->importacao->importar($tipo, $caminho, $extensao))]);
    }

    private function autorizar(Request $request, string $tipo): void
    {
        abort_unless(array_key_exists($tipo, ImportacaoService::TIPOS), 404);
        abort_unless(in_array($tipo, $this->importacao->tiposPermitidos($request->user()), true), 403);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function ficheiro(Request $request): array
    {
        $request->validate(['ficheiro' => ['required', 'file', 'max:10240', 'mimes:xlsx,csv,txt']]);
        $ficheiro = $request->file('ficheiro');

        return [$ficheiro->getRealPath(), strtolower($ficheiro->getClientOriginalExtension())];
    }

    private function lerOuFalhar(callable $leitura): mixed
    {
        try {
            return $leitura();
        } catch (InvalidArgumentException $erro) {
            abort(422, $erro->getMessage());
        }
    }
}

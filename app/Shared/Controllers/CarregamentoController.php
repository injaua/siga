<?php

namespace App\Shared\Controllers;

use App\Shared\Services\CarregamentoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Envio de ficheiros grandes em partes (ver CarregamentoService).
 */
class CarregamentoController extends Controller
{
    public function __construct(private readonly CarregamentoService $carregamentos) {}

    public function iniciar(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'tamanho' => ['required', 'integer', 'min:1'],
            'tipo' => ['nullable', 'string', 'max:150'],
        ]);

        return response()->json(['data' => $this->carregamentos->iniciar($request->user(), $dados['nome'], (int) $dados['tamanho'], $dados['tipo'] ?? null)], 201);
    }

    public function parte(Request $request, string $carregamento): JsonResponse
    {
        $request->validate([
            'indice' => ['required', 'integer', 'min:0'],
            'parte' => ['required', 'file', 'max:1025'],
        ]);

        return response()->json(['data' => [
            'recebidos' => $this->carregamentos->receberParte($request->user(), $carregamento, $request->integer('indice'), $request->file('parte')),
        ]]);
    }
}

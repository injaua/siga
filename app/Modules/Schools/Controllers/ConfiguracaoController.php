<?php

namespace App\Modules\Schools\Controllers;

use App\Modules\Organizations\Services\EstruturaService;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Requests\UpdateConfiguracaoRequest;
use App\Modules\Schools\Support\ContextoEscola;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ConfiguracaoController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['data' => Configuracao::todas()]);
    }

    /**
     * Os dados institucionais (nome, código, contactos) são também actualizados na entidade da escola.
     */
    public function update(UpdateConfiguracaoRequest $request, ContextoEscola $contexto, EstruturaService $estrutura): JsonResponse
    {
        DB::transaction(function () use ($request, $contexto, $estrutura) {
            foreach ($request->validated() as $chave => $valor) {
                Configuracao::query()->updateOrCreate(['chave' => $chave], ['valor' => $valor]);
            }

            $estrutura->actualizarDaConfiguracao($contexto->escola(), $request->validated());
        });

        return response()->json(['data' => Configuracao::todas()]);
    }
}

<?php

namespace App\Modules\Academic\Controllers;

use App\Modules\Academic\Enums\Ciclo;
use App\Modules\Academic\Enums\NivelEnsino;
use App\Modules\Academic\Requests\SaveEstruturaEnsinoRequest;
use App\Modules\Academic\Services\EstruturaEnsinoService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Níveis de ensino da escola (primário, secundário), os seus ciclos e as classes de cada ciclo.
 */
class EstruturaEnsinoController extends Controller
{
    public function show(EstruturaEnsinoService $ensino): JsonResponse
    {
        return response()->json([
            'data' => $ensino->paraApresentar(),
            // Sugestões do Sistema Nacional de Educação para cada nível de ensino.
            'padroes' => array_map(fn (NivelEnsino $nivel) => [
                'nivel' => $nivel->value,
                'label' => $nivel->label(),
                'ciclos' => array_map(fn (int $ciclo, array $classes) => [
                    'ciclo' => $ciclo,
                    'label' => Ciclo::from($ciclo)->label(),
                    'classe_inicial' => $classes[0],
                    'classe_final' => $classes[1],
                ], array_keys($nivel->classesPadrao()), $nivel->classesPadrao()),
            ], NivelEnsino::cases()),
        ]);
    }

    public function update(SaveEstruturaEnsinoRequest $request, EstruturaEnsinoService $ensino): JsonResponse
    {
        $ensino->guardar(collect($request->validated('niveis'))->map(fn (array $nivel) => [
            'nivel' => $nivel['nivel'],
            'ciclos' => collect($nivel['ciclos'])->map(fn (array $ciclo) => [
                'ciclo' => (int) $ciclo['ciclo'],
                'classe_inicial' => (int) $ciclo['classe_inicial'],
                'classe_final' => (int) $ciclo['classe_final'],
            ])->sortBy('ciclo')->values()->all(),
        ])->all());

        return $this->show($ensino);
    }
}

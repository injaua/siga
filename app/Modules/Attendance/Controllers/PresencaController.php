<?php

namespace App\Modules\Attendance\Controllers;

use App\Modules\Academic\Models\Aula;
use App\Modules\Attendance\Requests\RegistarPresencasRequest;
use App\Modules\Attendance\Services\FrequenciaService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class PresencaController extends Controller
{
    public function __construct(private readonly FrequenciaService $frequencia) {}

    public function show(Aula $aula): JsonResponse
    {
        Gate::authorize('acompanhar', $aula->turmaDisciplina);

        return response()->json(['data' => $this->frequencia->folhaDePresencas($aula)]);
    }

    public function update(RegistarPresencasRequest $request, Aula $aula): JsonResponse
    {
        $this->frequencia->registarPresencas($aula, $request->validated('presencas'));

        return response()->json(['data' => $this->frequencia->folhaDePresencas($aula)]);
    }
}

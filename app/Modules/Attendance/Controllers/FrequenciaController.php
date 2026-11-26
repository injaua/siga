<?php

namespace App\Modules\Attendance\Controllers;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Attendance\Services\FrequenciaService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class FrequenciaController extends Controller
{
    public function __construct(private readonly FrequenciaService $frequencia) {}

    public function show(TurmaDisciplina $turmaDisciplina): JsonResponse
    {
        Gate::authorize('acompanhar', $turmaDisciplina);

        return response()->json(['data' => $this->frequencia->mapaFrequencia($turmaDisciplina)]);
    }
}

<?php

namespace App\Modules\Timetables\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Timetables\Services\CargaHorariaService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Levantamento da carga horária lectiva do ano lectivo indicado (por omissão, o corrente).
 */
class CargaHorariaController extends Controller
{
    public function __invoke(Request $request, CargaHorariaService $cargaHoraria): JsonResponse
    {
        $ano = $request->filled('ano_lectivo_id')
            ? AnoLectivo::query()->findOrFail($request->integer('ano_lectivo_id'))
            : AnoLectivo::corrente();

        abort_if($ano === null, 404, __('Não existe ano lectivo activo.'));

        return response()->json(['data' => $cargaHoraria->levantamento($ano)]);
    }
}

<?php

namespace App\Modules\Timetables\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Services\AmbitoPedagogico;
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

        // Com âmbito pedagógico, só as turmas e disciplinas do âmbito.
        return response()->json(['data' => $cargaHoraria->levantamento($ano, fn ($query) => app(AmbitoPedagogico::class)->filtrarTurmaDisciplinas($query, $request->user(), 'horarios.ver'))]);
    }
}

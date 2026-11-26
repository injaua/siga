<?php

namespace App\Modules\Audit\Controllers;

use App\Modules\Audit\Repositories\RegistoAuditoriaRepository;
use App\Modules\Audit\Resources\RegistoAuditoriaResource;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Histórico de auditoria das operações realizadas no âmbito do utilizador.
 */
class AuditoriaController extends Controller
{
    public function __invoke(Request $request, RegistoAuditoriaRepository $registos): AnonymousResourceCollection
    {
        return RegistoAuditoriaResource::collection($registos->pesquisarNoAmbito($request->user(), $request->only(['accao', 'q', 'per_page'])));
    }
}

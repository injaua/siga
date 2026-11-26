<?php

namespace App\Modules\Academic\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Requests\SaveAnoLectivoRequest;
use App\Modules\Academic\Resources\AnoLectivoResource;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AnoLectivoController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return AnoLectivoResource::collection(
            AnoLectivo::query()->withCount(['turmas', 'matriculas'])->orderByDesc('ano')->get()
        );
    }

    public function store(SaveAnoLectivoRequest $request): AnoLectivoResource
    {
        return new AnoLectivoResource($this->guardar(new AnoLectivo, $request->validated()));
    }

    public function update(SaveAnoLectivoRequest $request, AnoLectivo $anoLectivo): AnoLectivoResource
    {
        return new AnoLectivoResource($this->guardar($anoLectivo, $request->validated()));
    }

    public function destroy(AnoLectivo $anoLectivo): Response
    {
        if ($anoLectivo->turmas()->exists()) {
            throw ValidationException::withMessages(['ano' => __('Não é possível eliminar um ano lectivo com turmas.')]);
        }

        $anoLectivo->delete();

        return response()->noContent();
    }

    /**
     * Apenas um ano lectivo pode estar activo de cada vez.
     *
     * @param  array<string, mixed>  $dados
     */
    private function guardar(AnoLectivo $anoLectivo, array $dados): AnoLectivo
    {
        return DB::transaction(function () use ($anoLectivo, $dados) {
            if (! empty($dados['activo'])) {
                AnoLectivo::query()->whereKeyNot($anoLectivo->id ?? 0)->update(['activo' => false]);
            }

            $anoLectivo->fill($dados)->save();

            return $anoLectivo;
        });
    }
}

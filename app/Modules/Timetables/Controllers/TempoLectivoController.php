<?php

namespace App\Modules\Timetables\Controllers;

use App\Modules\Timetables\Enums\Turno;
use App\Modules\Timetables\Models\TempoLectivo;
use App\Modules\Timetables\Requests\SaveTempoLectivoRequest;
use App\Modules\Timetables\Services\HorarioService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Tempos lectivos de cada turno (as linhas da grelha horária).
 */
class TempoLectivoController extends Controller
{
    public function __construct(private readonly HorarioService $horarios) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['turno' => ['sometimes', Rule::enum(Turno::class)]]);

        $tempos = TempoLectivo::query()
            ->when($request->filled('turno'), fn ($query) => $query->where('turno', $request->input('turno')))
            ->withCount('horarios')
            ->orderBy('hora_inicio')
            ->get();

        return response()->json(['data' => $tempos->map(fn (TempoLectivo $tempo) => [
            ...$this->horarios->formatarTempo($tempo),
            'horarios_count' => $tempo->horarios_count,
        ])]);
    }

    public function store(SaveTempoLectivoRequest $request): JsonResponse
    {
        $tempo = TempoLectivo::query()->create($request->validated());

        return response()->json(['data' => $this->horarios->formatarTempo($tempo)], 201);
    }

    public function update(SaveTempoLectivoRequest $request, TempoLectivo $tempoLectivo): JsonResponse
    {
        if ($tempoLectivo->turno !== $request->input('turno') && $tempoLectivo->horarios()->exists()) {
            throw ValidationException::withMessages(['turno' => __('Não pode mudar o turno de um tempo que já tem aulas no horário.')]);
        }

        $tempoLectivo->update($request->validated());

        return response()->json(['data' => $this->horarios->formatarTempo($tempoLectivo)]);
    }

    public function destroy(TempoLectivo $tempoLectivo): Response
    {
        if ($tempoLectivo->horarios()->exists()) {
            throw ValidationException::withMessages(['tempo_lectivo' => __('Este tempo já tem aulas no horário. Retire-as primeiro.')]);
        }

        $tempoLectivo->delete();

        return response()->noContent();
    }
}

<?php

namespace App\Modules\Timetables\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Modules\Teachers\Models\Professor;
use App\Modules\Timetables\Enums\DiaSemana;
use App\Modules\Timetables\Models\Horario;
use App\Modules\Timetables\Models\TempoLectivo;
use App\Modules\Timetables\Requests\SaveHorarioRequest;
use App\Modules\Timetables\Services\HorarioService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Grelha horária semanal das turmas e dos professores.
 */
class HorarioController extends Controller
{
    public function __construct(private readonly HorarioService $horarios) {}

    public function turma(Turma $turma): JsonResponse
    {
        Gate::authorize('verHorario', $turma);

        return response()->json(['data' => $this->horarios->grelhaDaTurma($turma)]);
    }

    /**
     * Horário de um professor no ano lectivo corrente (consulta da gestão).
     */
    public function professor(Professor $professor): JsonResponse
    {
        $ano = AnoLectivo::corrente();

        abort_if($ano === null, 404, __('Não existe ano lectivo activo.'));

        return response()->json(['data' => $this->horarios->grelhaDoProfessor($professor->load('user'), $ano->id)]);
    }

    /**
     * Horário do utilizador autenticado: o do professor (todas as turmas) ou o da turma do aluno
     * (para o encarregado de educação, a do educando escolhido).
     */
    public function meu(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->professor !== null) {
            $ano = AnoLectivo::corrente();

            abort_if($ano === null, 404, __('Não existe ano lectivo activo.'));

            return response()->json(['data' => [
                'tipo' => 'professor',
                ...$this->horarios->grelhaDoProfessor($user->professor->load('user'), $ano->id),
            ]]);
        }

        $matricula = AlunoRepresentado::doPedido($request)?->matriculaActual()->with('turma')->first();

        abort_if($matricula === null, 404, __('Não há matrícula activa no ano lectivo corrente.'));

        return response()->json(['data' => [
            'tipo' => 'turma',
            ...$this->horarios->grelhaDaTurma($matricula->turma),
        ]]);
    }

    public function store(SaveHorarioRequest $request): JsonResponse
    {
        $horario = $this->horarios->alocar(
            TurmaDisciplina::query()->findOrFail($request->integer('turma_disciplina_id')),
            DiaSemana::from($request->integer('dia_semana')),
            TempoLectivo::query()->findOrFail($request->integer('tempo_lectivo_id')),
            $request->input('sala'),
        );

        return response()->json(['data' => $this->horarios->formatarAula($horario)], 201);
    }

    /**
     * Move a aula para outro dia/tempo ou altera a sala.
     */
    public function update(SaveHorarioRequest $request, Horario $horario): JsonResponse
    {
        $horario = $this->horarios->alocar(
            $horario->turmaDisciplina,
            $request->has('dia_semana') ? DiaSemana::from($request->integer('dia_semana')) : $horario->dia_semana,
            $request->has('tempo_lectivo_id') ? TempoLectivo::query()->findOrFail($request->integer('tempo_lectivo_id')) : $horario->tempoLectivo,
            $request->exists('sala') ? $request->input('sala') : $horario->sala,
            $horario,
        );

        return response()->json(['data' => $this->horarios->formatarAula($horario)]);
    }

    public function destroy(Horario $horario): Response
    {
        $horario->delete();

        return response()->noContent();
    }
}

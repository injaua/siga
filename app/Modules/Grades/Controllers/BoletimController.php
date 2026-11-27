<?php

namespace App\Modules\Grades\Controllers;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Attendance\Services\FrequenciaService;
use App\Modules\Grades\Services\AvaliacaoService;
use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notas e faltas de um aluno (boletim). O aluno vê o seu; a gestão vê o de qualquer aluno.
 */
class BoletimController extends Controller
{
    public function __construct(
        private readonly AvaliacaoService $avaliacao,
        private readonly FrequenciaService $frequencia,
    ) {}

    public function meu(Request $request): JsonResponse
    {
        $aluno = AlunoRepresentado::doPedido($request);

        abort_if($aluno === null, 404, __('Perfil de aluno não encontrado.'));

        return $this->show($request, $aluno);
    }

    public function show(Request $request, Aluno $aluno): JsonResponse
    {
        abort_unless(app(AmbitoPedagogico::class)->abrangeAluno($request->user(), $aluno, 'pautas.ver', 'alunos.ver'), 403, __('Este aluno não está no seu âmbito.'));

        $matricula = $request->filled('matricula_id')
            ? $aluno->matriculas()->findOrFail($request->integer('matricula_id'))
            : $aluno->matriculaActual;

        if ($matricula === null) {
            return response()->json(['data' => null]);
        }

        return response()->json(['data' => $this->montar($aluno, $matricula)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function montar(Aluno $aluno, Matricula $matricula): array
    {
        $matricula->loadMissing(['turma', 'anoLectivo']);
        $aluno->loadMissing('user');

        $boletim = $this->avaliacao->boletim($aluno, $matricula);

        $turmaDisciplinaIds = TurmaDisciplina::query()->where('turma_id', $matricula->turma_id)->pluck('id');
        $faltas = $this->frequencia->faltasDoAluno($aluno->id, $turmaDisciplinaIds);

        foreach ($boletim['disciplinas'] as &$disciplina) {
            $disciplina['frequencia'] = $faltas->get($disciplina['turma_disciplina_id']);
        }
        unset($disciplina);

        return [
            'aluno' => [
                'id' => $aluno->id,
                'name' => $aluno->user->name,
                'numero_matricula' => $aluno->numero_matricula,
            ],
            'turma' => $matricula->turma->nome,
            'classe' => $matricula->turma->classe,
            'ano_lectivo' => $matricula->anoLectivo->ano,
            'total_faltas' => $faltas->sum('faltas') + $faltas->sum('faltas_justificadas'),
            'faltas_injustificadas' => $faltas->sum('faltas'),
            ...$boletim,
        ];
    }
}

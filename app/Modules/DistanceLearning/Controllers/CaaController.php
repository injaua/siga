<?php

namespace App\Modules\DistanceLearning\Controllers;

use App\Modules\DistanceLearning\Models\AvaliacaoCaa;
use App\Modules\DistanceLearning\Models\EntregaModuloCaa;
use App\Modules\DistanceLearning\Models\ModuloCaa;
use App\Modules\DistanceLearning\Models\TutoriaCaa;
use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Centro de Apoio à Aprendizagem (ensino à distância): entrega dos módulos aos alunos, avaliações
 * dos módulos e entrega dos resultados; o aluno vê os seus módulos, as tutorias e os resultados.
 */
class CaaController extends Controller
{
    public function resumo(): JsonResponse
    {
        return response()->json(['data' => [
            'modulos' => ModuloCaa::query()->count(),
            'alunos_com_modulos' => EntregaModuloCaa::query()->distinct('aluno_id')->count('aluno_id'),
            'proximas_tutorias' => TutoriaCaa::query()->whereDate('data', '>=', today())->orderBy('data')->limit(5)->get(),
            'resultados_por_entregar' => AvaliacaoCaa::query()->whereNotNull('nota')->whereNull('resultado_entregue_em')->count(),
        ]]);
    }

    public function entregas(ModuloCaa $modulo): JsonResponse
    {
        return response()->json(['data' => $modulo->entregas()->with('aluno.user:id,name')->orderByDesc('entregue_em')->get()]);
    }

    /**
     * Regista a entrega do módulo aos alunos indicados (as já registadas mantêm-se).
     */
    public function entregar(Request $request, ModuloCaa $modulo): JsonResponse
    {
        $dados = $request->validate([
            'alunos' => ['required', 'array', 'min:1'],
            'alunos.*' => ['integer', NaEscola::existe('alunos')],
            'entregue_em' => ['nullable', 'date'],
        ]);

        $novas = collect($dados['alunos'])->unique()->reject(fn (int $id) => $modulo->entregas()->where('aluno_id', $id)->exists())
            ->each(fn (int $id) => $modulo->entregas()->create(['aluno_id' => $id, 'entregue_em' => $dados['entregue_em'] ?? today()]));

        return response()->json(['data' => ['entregues' => $novas->count()]]);
    }

    /**
     * Alunos a quem o módulo foi entregue, com a avaliação de cada um.
     */
    public function avaliacoes(ModuloCaa $modulo): JsonResponse
    {
        $avaliacoes = $modulo->avaliacoes()->get()->keyBy('aluno_id');

        return response()->json(['data' => $modulo->entregas()->with('aluno.user:id,name')->get()->map(fn (EntregaModuloCaa $e) => [
            'aluno_id' => $e->aluno_id,
            'aluno' => $e->aluno?->user?->name,
            'numero_matricula' => $e->aluno?->numero_matricula,
            'avaliacao' => $avaliacoes->get($e->aluno_id),
        ])->sortBy('aluno')->values()]);
    }

    public function lancarAvaliacoes(Request $request, ModuloCaa $modulo): JsonResponse
    {
        $dados = $request->validate([
            'data' => ['required', 'date'],
            'avaliacoes' => ['required', 'array'],
            'avaliacoes.*.aluno_id' => ['required', 'integer', NaEscola::existe('alunos')],
            'avaliacoes.*.nota' => ['nullable', 'numeric', 'between:0,20'],
            'avaliacoes.*.observacoes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($modulo, $dados) {
            foreach ($dados['avaliacoes'] as $linha) {
                $modulo->avaliacoes()->updateOrCreate(['aluno_id' => $linha['aluno_id']], ['data' => $dados['data'], 'nota' => $linha['nota'] ?? null, 'observacoes' => $linha['observacoes'] ?? null]);
            }
        });

        return response()->json(['data' => ['lancadas' => count($dados['avaliacoes'])]]);
    }

    /**
     * Marca os resultados como entregues: ficam visíveis para os alunos e encarregados.
     */
    public function entregarResultados(ModuloCaa $modulo): JsonResponse
    {
        return response()->json(['data' => ['entregues' => $modulo->avaliacoes()->whereNotNull('nota')->whereNull('resultado_entregue_em')->update(['resultado_entregue_em' => now()])]]);
    }

    /**
     * Módulos recebidos, tutorias da classe e resultados entregues (aluno ou encarregado).
     */
    public function doAluno(Request $request): JsonResponse
    {
        $aluno = AlunoRepresentado::doPedido($request);
        abort_if(! $aluno instanceof Aluno, 404);
        $classe = $aluno->matriculaActual?->turma?->classe;

        return response()->json(['data' => [
            'modulos' => EntregaModuloCaa::query()->where('aluno_id', $aluno->id)->with('modulo.disciplina:id,nome')->orderByDesc('entregue_em')->get()
                ->map(fn (EntregaModuloCaa $e) => ['titulo' => $e->modulo?->titulo, 'numero' => $e->modulo?->numero, 'disciplina' => $e->modulo?->disciplina?->nome, 'documento_id' => $e->modulo?->documento_id, 'entregue_em' => $e->entregue_em]),
            'tutorias' => TutoriaCaa::query()->whereDate('data', '>=', today())->where(fn ($q) => $q->whereNull('classe')->orWhere('classe', $classe))->with('disciplina:id,nome')->orderBy('data')->limit(20)->get(),
            'resultados' => AvaliacaoCaa::query()->where('aluno_id', $aluno->id)->whereNotNull('resultado_entregue_em')->with('modulo.disciplina:id,nome')->latest('data')->get()
                ->map(fn (AvaliacaoCaa $a) => ['modulo' => $a->modulo?->titulo, 'disciplina' => $a->modulo?->disciplina?->nome, 'data' => $a->data, 'nota' => $a->nota, 'observacoes' => $a->observacoes]),
        ]]);
    }
}

<?php

namespace App\Modules\Assessments\Controllers;

use App\Modules\Admissions\Models\Matricula;
use App\Modules\Assessments\Models\Submissao;
use App\Modules\Assessments\Models\Tarefa;
use App\Modules\Assessments\Requests\AvaliarSubmissaoRequest;
use App\Modules\Assessments\Requests\StoreSubmissaoRequest;
use App\Modules\Assessments\Resources\SubmissaoResource;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissaoController extends Controller
{
    /**
     * Todos os alunos da turma com a respectiva submissão (ou ausência dela).
     */
    public function index(Tarefa $tarefa): JsonResponse
    {
        $turmaDisciplina = $tarefa->aula->turmaDisciplina;

        Gate::authorize('acompanhar', $turmaDisciplina);

        $submissoes = $tarefa->submissoes()->with(['aluno.user', 'tarefa'])->get()->keyBy('aluno_id');

        $linhas = $turmaDisciplina->turma->matriculasActivas()
            ->with('aluno.user')
            ->get()
            ->sortBy(fn (Matricula $matricula) => Str::ascii($matricula->aluno->user->name))
            ->map(fn (Matricula $matricula) => [
                'aluno_id' => $matricula->aluno_id,
                'nome' => $matricula->aluno->user->name,
                'numero_matricula' => $matricula->aluno->numero_matricula,
                'submissao' => $submissoes->has($matricula->aluno_id)
                    ? (new SubmissaoResource($submissoes->get($matricula->aluno_id)))->resolve()
                    : null,
            ])
            ->values();

        return response()->json(['data' => $linhas]);
    }

    /**
     * O aluno submete (ou substitui) a sua resposta enquanto o prazo estiver aberto e não houver avaliação.
     */
    public function store(StoreSubmissaoRequest $request, Tarefa $tarefa): SubmissaoResource
    {
        Gate::authorize('participar', $tarefa->aula->turmaDisciplina);

        if ($tarefa->prazoExpirado()) {
            throw ValidationException::withMessages(['tarefa' => __('O prazo de submissão desta tarefa terminou.')]);
        }

        $aluno = $request->user()->aluno;

        $existente = $tarefa->submissoes()->where('aluno_id', $aluno->id)->first();

        if ($existente?->isAvaliada()) {
            throw ValidationException::withMessages(['tarefa' => __('A submissão já foi avaliada e não pode ser alterada.')]);
        }

        $dados = ['resposta' => $request->validated('resposta')];

        if ($request->hasFile('ficheiro')) {
            if ($existente?->ficheiro) {
                Storage::delete($existente->ficheiro);
            }

            $ficheiro = $request->file('ficheiro');
            $dados['ficheiro'] = $ficheiro->store('submissoes/'.$tarefa->id);
            $dados['nome_original'] = $ficheiro->getClientOriginalName();
        }

        $submissao = $tarefa->submissoes()->updateOrCreate(['aluno_id' => $aluno->id], $dados);
        $submissao->touch();

        return new SubmissaoResource($submissao->load('tarefa'));
    }

    /**
     * O professor corrige a submissão: atribui nota (0–20) e feedback.
     */
    public function update(AvaliarSubmissaoRequest $request, Submissao $submissao): SubmissaoResource
    {
        Gate::authorize('leccionar', $submissao->tarefa->aula->turmaDisciplina);

        // Mantém updated_at como data de submissão do aluno.
        $submissao->timestamps = false;
        $submissao->update([...$request->validated(), 'avaliado_em' => now()]);
        $submissao->timestamps = true;

        return new SubmissaoResource($submissao->load(['aluno.user', 'tarefa']));
    }

    public function download(Request $request, Submissao $submissao): StreamedResponse
    {
        $turmaDisciplina = $submissao->tarefa->aula->turmaDisciplina;
        $user = $request->user();

        abort_unless(
            $user->can('acompanhar', $turmaDisciplina) || $user->representaAluno($submissao->aluno_id),
            403,
        );

        abort_if($submissao->ficheiro === null, 404);

        return Storage::download($submissao->ficheiro, $submissao->nome_original);
    }
}

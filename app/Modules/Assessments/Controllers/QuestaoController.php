<?php

namespace App\Modules\Assessments\Controllers;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\AI\Services\AssistenteIaService;
use App\Modules\AI\Support\FalhaIa;
use App\Modules\Assessments\Models\Questao;
use App\Modules\Assessments\Services\QuestionarioService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Banco de questões: cada professor gere as suas e vê as partilhadas da disciplina; quem
 * supervisiona a pedagogia vê todas. A IA pode propor questões (que o professor revê e guarda).
 */
class QuestaoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $todas = $request->user()->temPermissao('pedagogico.supervisionar');

        return RegistoResource::collection($this->paginar(Questao::query()
            ->with(['disciplina:id,nome', 'user:id,name'])
            ->when(! $todas, fn ($query) => $query->where(fn ($sub) => $sub->where('user_id', $request->user()->id)->orWhere('partilhada', true)))
            ->when($request->filled('disciplina_id'), fn ($query) => $query->where('disciplina_id', $request->integer('disciplina_id')))
            ->when($request->filled('classe'), fn ($query) => $query->where('classe', $request->integer('classe')))
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo', $request->string('tipo')))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($sub) => $sub->where('enunciado', 'like', '%'.$request->string('q').'%')->orWhere('tema', 'like', '%'.$request->string('q').'%')))
            ->latest('id'), $request));
    }

    public function store(Request $request): RegistoResource
    {
        return new RegistoResource(Questao::query()->create([...$this->validar($request), 'user_id' => $request->user()->id])->refresh()->load('disciplina:id,nome'));
    }

    public function update(Request $request, Questao $questao): RegistoResource
    {
        $this->autorizar($request, $questao);
        $questao->update($this->validar($request));

        return new RegistoResource($questao->load('disciplina:id,nome'));
    }

    public function destroy(Request $request, Questao $questao): Response
    {
        $this->autorizar($request, $questao);
        $questao->delete();

        return response()->noContent();
    }

    /**
     * Propostas de questões geradas pela IA (não são guardadas).
     */
    public function gerar(Request $request, AssistenteIaService $ia, QuestionarioService $questionarios): JsonResponse
    {
        $dados = $request->validate([
            'disciplina_id' => ['required', 'integer', NaEscola::existe('disciplinas')],
            'classe' => ['required', 'integer', 'between:1,12'],
            'tema' => ['required', 'string', 'max:255'],
            'quantidade' => ['required', 'integer', 'between:1,10'],
            'tipo' => ['nullable', Rule::in(Questao::TIPOS)],
        ]);
        $disciplina = Disciplina::query()->findOrFail($dados['disciplina_id']);

        $instrucoes = 'És um professor experiente do Ensino Secundário Geral de Moçambique. Elabora questões de avaliação claras, em português, '
            .'adequadas à classe e ao programa. Responde APENAS com um array JSON, sem texto à volta. Cada elemento: '
            .'{"tipo": "escolha_unica"|"escolha_multipla"|"verdadeiro_falso"|"resposta_curta"|"resposta_aberta", "enunciado": "...", '
            .'"opcoes": [{"texto": "...", "correcta": true|false}] (só nas de escolha), "resposta": "..." (verdadeiro_falso: "true"/"false"; resposta_curta: respostas aceites separadas por |)}.';
        $pedido = "Disciplina: {$disciplina->nome}. Classe: {$dados['classe']}.ª. Tema: {$dados['tema']}. Número de questões: {$dados['quantidade']}."
            .(isset($dados['tipo']) ? " Todas do tipo {$dados['tipo']}." : ' Varia os tipos.');

        try {
            $conversa = $ia->executar($request->user(), 'planificacao', $instrucoes, $pedido);
        } catch (FalhaIa $falha) {
            throw ValidationException::withMessages(['tema' => $falha->getMessage()]);
        }

        $questoes = $questionarios->questoesDeTexto((string) $conversa->mensagens()->where('papel', 'assistant')->latest('id')->value('conteudo'));

        if ($questoes->isEmpty()) {
            throw ValidationException::withMessages(['tema' => __('A IA não devolveu questões num formato válido. Tente de novo ou reformule o tema.')]);
        }

        return response()->json(['data' => $questoes->map(fn (array $q) => [...$q, 'disciplina_id' => $disciplina->id, 'classe' => $dados['classe'], 'tema' => $dados['tema']])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request): array
    {
        $dados = $request->validate([
            'disciplina_id' => ['required', 'integer', NaEscola::existe('disciplinas')],
            'classe' => ['nullable', 'integer', 'between:1,12'],
            'tipo' => ['required', Rule::in(Questao::TIPOS)],
            'enunciado' => ['required', 'string', 'max:3000'],
            'opcoes' => ['nullable', 'required_if:tipo,escolha_unica,escolha_multipla', 'array', 'min:2', 'max:8'],
            'opcoes.*.texto' => ['required', 'string', 'max:500'],
            'opcoes.*.correcta' => ['boolean'],
            'resposta' => ['nullable', 'required_if:tipo,verdadeiro_falso,resposta_curta', 'string', 'max:1000'],
            'cotacao' => ['required', 'numeric', 'min:0.25', 'max:20'],
            'tema' => ['nullable', 'string', 'max:255'],
            'dificuldade' => ['nullable', Rule::in(Questao::DIFICULDADES)],
            'partilhada' => ['sometimes', 'boolean'],
        ]);

        if (in_array($dados['tipo'], ['escolha_unica', 'escolha_multipla'], true)) {
            $correctas = collect($dados['opcoes'])->where('correcta', true)->count();
            if ($correctas === 0 || ($dados['tipo'] === 'escolha_unica' && $correctas > 1)) {
                throw ValidationException::withMessages(['opcoes' => $dados['tipo'] === 'escolha_unica' ? __('Marque exactamente uma opção correcta.') : __('Marque pelo menos uma opção correcta.')]);
            }
        } else {
            $dados['opcoes'] = null;
        }

        return $dados;
    }

    private function autorizar(Request $request, Questao $questao): void
    {
        abort_unless($questao->user_id === $request->user()->id || $request->user()->temPermissao('pedagogico.supervisionar'), 403);
    }
}

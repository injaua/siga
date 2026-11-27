<?php

namespace App\Modules\Discipline\Controllers;

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Communication\Services\ComunicacaoService;
use App\Modules\Communication\Services\NotificacaoService;
use App\Modules\Discipline\Models\Ocorrencia;
use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Ocorrências de comportamento e processos disciplinares. Quem regista comportamento vê e edita
 * as suas ocorrências enquanto abertas; quem gere a disciplina vê todas e aplica as medidas.
 * O aluno e o encarregado consultam as ocorrências do aluno.
 */
class OcorrenciaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $gestor = $request->user()->temPermissao('disciplina.gerir');

        return RegistoResource::collection($this->paginar(Ocorrencia::query()
            ->with(['aluno.user:id,name', 'aluno.matriculaActual.turma:id,nome', 'user:id,name'])
            ->when(! $gestor, fn ($query) => $query->where('user_id', $request->user()->id))
            // Com âmbito pedagógico, só as ocorrências dos alunos do âmbito.
            ->when($gestor && app(AmbitoPedagogico::class)->restrito($request->user(), 'disciplina.gerir'), fn ($query) => $query->whereHas('aluno', fn ($aluno) => app(AmbitoPedagogico::class)->filtrarAlunos($aluno, $request->user(), 'disciplina.gerir')))
            ->when($request->filled('aluno_id'), fn ($query) => $query->where('aluno_id', $request->integer('aluno_id')))
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo', $request->string('tipo')))
            ->when($request->filled('q'), fn ($query) => $query->whereHas('aluno.user', fn ($user) => $user->where('name', 'like', '%'.$request->string('q').'%')))
            ->latest('data')->latest('id'), $request));
    }

    public function store(Request $request, NotificacaoService $notificacoes): RegistoResource
    {
        $dados = $request->validate($this->regras($request));
        $aluno = Aluno::query()->findOrFail($dados['aluno_id']);
        abort_unless(app(AmbitoPedagogico::class)->abrangeAluno($request->user(), $aluno, 'disciplina.gerir'), 403, __('Este aluno não está no seu âmbito.'));
        $ocorrencia = Ocorrencia::query()->create([...$dados, 'user_id' => $request->user()->id])->refresh();

        // Infracções e comportamento positivo são comunicados automaticamente ao encarregado.
        if ($ocorrencia->tipo !== 'observacao') {
            $notificacoes->aoAluno($ocorrencia->aluno, __('Ocorrência escolar'), __('Foi registada uma ocorrência (:tipo) relativa ao(à) aluno(a) :aluno em :data: :descricao', [
                'tipo' => __($ocorrencia->tipo === 'positiva' ? 'comportamento positivo' : 'infracção'),
                'aluno' => $ocorrencia->aluno->user?->name, 'data' => $ocorrencia->data->format('d/m/Y'), 'descricao' => $ocorrencia->descricao,
            ]));
            $ocorrencia->update(['encarregado_notificado_em' => now()]);
        }

        return new RegistoResource($ocorrencia->load(['aluno.user:id,name', 'user:id,name']));
    }

    public function update(Request $request, Ocorrencia $ocorrencia): RegistoResource
    {
        $this->autorizarEdicao($request, $ocorrencia);

        $ocorrencia->update($request->validate($this->regras($request)));

        return new RegistoResource($ocorrencia->load(['aluno.user:id,name', 'user:id,name']));
    }

    public function destroy(Request $request, Ocorrencia $ocorrencia): Response
    {
        $this->autorizarEdicao($request, $ocorrencia);
        $ocorrencia->delete();

        return response()->noContent();
    }

    /**
     * Informa os encarregados da ocorrência (na plataforma, por SMS ou WhatsApp).
     */
    public function notificar(Request $request, Ocorrencia $ocorrencia, ComunicacaoService $comunicacoes): RegistoResource
    {
        $this->autorizarEdicao($request, $ocorrencia, true);
        $canal = $request->validate(['canal' => ['required', Rule::in(['plataforma', 'sms', 'whatsapp'])]])['canal'];
        $aluno = $ocorrencia->aluno->load(['user:id,name', 'encarregados.user']);

        $criterios = $canal === 'plataforma'
            ? ['tipo' => 'utilizadores', 'utilizadores' => $aluno->encarregados->pluck('user_id')->filter()->values()->all()]
            : ['tipo' => 'contactos', 'contactos' => $aluno->encarregados->map(fn ($e) => $e->contacto ?? $e->user?->telefone)->push($aluno->encarregado_contacto)->filter()->implode(',')];

        $comunicacoes->criar([
            'canal' => $canal,
            'assunto' => __('Ocorrência escolar'),
            'mensagem' => __('Informamos que foi registada uma ocorrência relativa ao(à) aluno(a) :aluno em :data: :descricao', [
                'aluno' => $aluno->user?->name, 'data' => $ocorrencia->data->format('d/m/Y'), 'descricao' => $ocorrencia->descricao,
            ]).($ocorrencia->medida ? ' '.__('Medida: :medida.', ['medida' => __($ocorrencia->medida)]) : ''),
            'criterios' => $criterios,
        ], $request->user());

        $ocorrencia->update(['encarregado_notificado_em' => now()]);

        return new RegistoResource($ocorrencia);
    }

    /**
     * Ocorrências do próprio aluno ou do educando (portal).
     */
    public function doAluno(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(Ocorrencia::query()
            ->where('aluno_id', AlunoRepresentado::doPedido($request)?->id ?? 0)
            ->whereNot('estado', 'arquivada')
            ->latest('data')
            ->get(['id', 'data', 'tipo', 'gravidade', 'descricao', 'medida', 'medida_descricao', 'medida_inicio', 'medida_fim', 'estado']));
    }

    /**
     * @return array<string, mixed>
     */
    private function regras(Request $request): array
    {
        $regras = [
            'aluno_id' => ['required', 'integer', NaEscola::existe('alunos')],
            'data' => ['required', 'date', 'before_or_equal:today'],
            'tipo' => ['required', Rule::in(Ocorrencia::TIPOS)],
            'gravidade' => ['nullable', 'required_if:tipo,infraccao', Rule::in(Ocorrencia::GRAVIDADES)],
            'descricao' => ['required', 'string', 'max:3000'],
            'local' => ['nullable', 'string', 'max:255'],
        ];

        if ($request->user()->temPermissao('disciplina.gerir')) {
            $regras += [
                'medida' => ['nullable', Rule::in(Ocorrencia::MEDIDAS)],
                'medida_descricao' => ['nullable', 'string', 'max:2000'],
                'medida_inicio' => ['nullable', 'date'],
                'medida_fim' => ['nullable', 'date', 'after_or_equal:medida_inicio'],
                'estado' => ['sometimes', Rule::in(Ocorrencia::ESTADOS)],
            ];
        }

        return $regras;
    }

    private function autorizarEdicao(Request $request, Ocorrencia $ocorrencia, bool $mesmoFechada = false): void
    {
        if ($request->user()->temPermissao('disciplina.gerir')) {
            // Quem gere a disciplina com âmbito pedagógico só trata as ocorrências dos alunos do âmbito.
            abort_unless(app(AmbitoPedagogico::class)->abrangeAluno($request->user(), $ocorrencia->aluno, 'disciplina.gerir') || $ocorrencia->user_id === $request->user()->id, 403, __('Este aluno não está no seu âmbito.'));

            return;
        }

        abort_unless($ocorrencia->user_id === $request->user()->id, 403);

        if (! $mesmoFechada && $ocorrencia->estado !== 'aberta') {
            throw ValidationException::withMessages(['estado' => __('A ocorrência já está a ser tratada e só a direcção a pode alterar.')]);
        }
    }
}

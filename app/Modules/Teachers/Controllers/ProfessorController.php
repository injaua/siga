<?php

namespace App\Modules\Teachers\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Repositories\PermissaoRepository;
use App\Modules\Identity\Resources\PermissaoResource;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Planning\Enums\FuncaoPedagogica;
use App\Modules\Teachers\Models\Professor;
use App\Modules\Teachers\Repositories\ProfessorRepository;
use App\Modules\Teachers\Requests\SaveProfessorRequest;
use App\Modules\Teachers\Resources\ProfessorResource;
use App\Modules\Teachers\Services\ProfessorService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProfessorController extends Controller
{
    public function __construct(
        private readonly ProfessorRepository $repositorio,
        private readonly ProfessorService $professores,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return ProfessorResource::collection($this->repositorio->pesquisar($request->only(['q', 'todos', 'per_page', 'disciplina_id']), $request->user()));
    }

    public function store(SaveProfessorRequest $request): ProfessorResource
    {
        return new ProfessorResource($this->professores->criar($request->validated())->load(['user', 'disciplinas:id,nome']));
    }

    /**
     * Dados do formulário de funções e permissões do professor: as disciplinas e as turmas do ano
     * corrente (âmbitos), os perfis das funções com as suas permissões e, para quem atribui
     * permissões, o catálogo da escola.
     */
    public function opcoesFuncoes(Request $request, PermissaoRepository $permissoes, AmbitoPedagogico $ambito): JsonResponse
    {
        $slugs = ['professor', ...FuncaoPedagogica::perfis()];
        // O Director Adjunto Pedagógico de um ciclo só atribui funções do ciclo (as classes do seu âmbito).
        $classes = $ambito->restrito($request->user(), 'atribuicoes.gerir') ? $ambito->regras($request->user())['classes'] : null;
        $funcoes = $classes === null ? FuncaoPedagogica::cases() : array_values(array_filter(FuncaoPedagogica::cases(), fn (FuncaoPedagogica $funcao) => $funcao !== FuncaoPedagogica::MembroConselhoEscola));

        return response()->json(['data' => [
            'funcoes' => array_map(fn (FuncaoPedagogica $funcao) => ['value' => $funcao->value, 'label' => $funcao->label(), 'ambito' => $funcao->ambitoObrigatorio(), 'perfil' => $funcao->perfil()], $funcoes),
            'classes_do_ambito' => $classes,
            'disciplinas' => Disciplina::query()->orderBy('nome')->get(['id', 'nome']),
            'turmas' => Turma::query()->where('ano_lectivo_id', AnoLectivo::corrente()?->id ?? 0)->when($classes !== null, fn ($q) => $q->whereIn('classe', $classes ?: [0]))
                ->orderBy('classe')->orderBy('nome')->get(['id', 'nome', 'classe']),
            'permissoes_dos_perfis' => Perfil::query()->whereNull('entidade_id')->whereIn('slug', $slugs)->with('permissoes:id,chave')->get()
                ->mapWithKeys(fn (Perfil $perfil) => [$perfil->slug => $perfil->permissoes->pluck('chave')->values()]),
            'modulos' => $request->user()->temPermissao('perfis.atribuir')
                ? $permissoes->catalogoPorModulo(NivelOrganizacional::Escola)->map(fn (array $modulo) => [
                    ...$modulo,
                    'permissoes' => PermissaoResource::collection($modulo['permissoes'])->resolve($request),
                ])->values()
                : null,
        ]]);
    }

    public function show(Professor $professor): ProfessorResource
    {
        abort_unless(app(AmbitoPedagogico::class)->abrangeProfessor(request()->user(), $professor, 'professores.ver'), 403, __('Este professor não está no seu âmbito.'));

        return new ProfessorResource($professor->load([
            'disciplinas:id,nome',
            'user.funcoesPedagogicas' => fn ($query) => $query->with(['disciplina:id,nome', 'turma:id,nome,classe']),
            'user.permissoesDirectas:id,chave',
            'turmaDisciplinas' => fn ($query) => $query->with(['turma.anoLectivo', 'disciplina']),
        ]));
    }

    public function update(SaveProfessorRequest $request, Professor $professor): ProfessorResource
    {
        $this->professores->actualizar($professor, $request->validated());

        return new ProfessorResource($professor->refresh()->load(['user', 'disciplinas:id,nome']));
    }

    public function destroy(Professor $professor): Response
    {
        $professor->user->delete();

        return response()->noContent();
    }
}

<?php

namespace App\Modules\Teachers\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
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
        return ProfessorResource::collection($this->repositorio->pesquisar($request->only(['q', 'todos', 'per_page'])));
    }

    public function store(SaveProfessorRequest $request): ProfessorResource
    {
        return new ProfessorResource($this->professores->criar($request->validated())->load('user'));
    }

    /**
     * Dados do formulário de funções e permissões do professor: as disciplinas e as turmas do ano
     * corrente (âmbitos), os perfis das funções com as suas permissões e, para quem atribui
     * permissões, o catálogo da escola.
     */
    public function opcoesFuncoes(Request $request, PermissaoRepository $permissoes): JsonResponse
    {
        $slugs = ['professor', ...array_map(fn (FuncaoPedagogica $funcao) => $funcao->perfil(), FuncaoPedagogica::cases())];

        return response()->json(['data' => [
            'funcoes' => array_map(fn (FuncaoPedagogica $funcao) => ['value' => $funcao->value, 'label' => $funcao->label(), 'ambito' => $funcao->ambitoObrigatorio(), 'perfil' => $funcao->perfil()], FuncaoPedagogica::cases()),
            'disciplinas' => Disciplina::query()->orderBy('nome')->get(['id', 'nome']),
            'turmas' => Turma::query()->where('ano_lectivo_id', AnoLectivo::corrente()?->id ?? 0)->orderBy('classe')->orderBy('nome')->get(['id', 'nome', 'classe']),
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
        return new ProfessorResource($professor->load([
            'user.funcoesPedagogicas' => fn ($query) => $query->with(['disciplina:id,nome', 'turma:id,nome,classe']),
            'user.permissoesDirectas:id,chave',
            'turmaDisciplinas' => fn ($query) => $query->with(['turma.anoLectivo', 'disciplina']),
        ]));
    }

    public function update(SaveProfessorRequest $request, Professor $professor): ProfessorResource
    {
        $this->professores->actualizar($professor, $request->validated());

        return new ProfessorResource($professor->refresh()->load('user'));
    }

    public function destroy(Professor $professor): Response
    {
        $professor->user->delete();

        return response()->noContent();
    }
}

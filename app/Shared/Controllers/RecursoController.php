<?php

namespace App\Shared\Controllers;

use App\Modules\Audit\Services\AuditoriaService;
use App\Shared\Resources\RegistoResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Base para os recursos de gestão da escola com listagem paginada, pesquisa e filtros
 * simples. Os controllers concretos declaram o modelo, as colunas pesquisáveis e os filtros,
 * e recebem o seu FormRequest em store/update; as regras de negócio ficam nos Services.
 *
 * @template TModel of Model
 */
abstract class RecursoController extends Controller
{
    /**
     * Colunas pesquisadas pelo parâmetro "q".
     *
     * @var list<string>
     */
    protected array $pesquisaveis = [];

    /**
     * Colunas aceites como filtro exacto (?coluna=valor).
     *
     * @var list<string>
     */
    protected array $filtraveis = [];

    /**
     * Relações carregadas na listagem e na resposta.
     *
     * @var list<string>
     */
    protected array $relacoes = [];

    protected string $ordenarPor = 'id';

    protected string $direccao = 'desc';

    /**
     * @return class-string<TModel>
     */
    abstract protected function modelo(): string;

    /**
     * Consulta base (sobreponha para âmbitos ou filtros próprios).
     *
     * @return Builder<TModel>
     */
    protected function consulta(Request $request): Builder
    {
        return ($this->modelo())::query();
    }

    /**
     * Com "todos", devolve a lista completa (para selecção); caso contrário, paginada.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $this->consulta($request)
            ->with($this->relacoes)
            ->when($request->filled('q') && $this->pesquisaveis !== [], fn (Builder $query) => $query->where(function (Builder $sub) use ($request) {
                foreach ($this->pesquisaveis as $coluna) {
                    $sub->orWhere($coluna, 'like', '%'.$request->string('q').'%');
                }
            }));

        foreach ($this->filtraveis as $coluna) {
            $query->when($request->filled($coluna), fn (Builder $sub) => $sub->where($coluna, $request->input($coluna)));
        }

        $query->orderBy($this->ordenarPor, $this->direccao);

        return RegistoResource::collection($request->boolean('todos')
            ? $query->limit($request->boolean('exportacao') ? 10000 : 1000)->get()
            : $query->paginate($request->integer('per_page', 20)));
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return TModel
     */
    protected function criar(array $dados): Model
    {
        $registo = ($this->modelo())::query()->create($dados);

        $this->auditar($registo, 'criado', $dados);

        return $registo;
    }

    /**
     * @param  TModel  $registo
     * @param  array<string, mixed>  $dados
     * @return TModel
     */
    protected function alterar(Model $registo, array $dados): Model
    {
        $registo->update($dados);

        $this->auditar($registo, 'actualizado', $dados);

        return $registo;
    }

    /**
     * @param  TModel  $registo
     */
    protected function remover(Model $registo): Response
    {
        $this->auditar($registo, 'eliminado');

        $registo->delete();

        return response()->noContent();
    }

    /**
     * @param  TModel  $registo
     */
    protected function resposta(Model $registo): RegistoResource
    {
        return new RegistoResource($registo->load($this->relacoes));
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    protected function auditar(Model $registo, string $operacao, array $dados = []): void
    {
        $tipo = $registo->getMorphClass();

        app(AuditoriaService::class)->registar("{$tipo}.{$operacao}", __('Registo :tipo :operacao (#:id)', [
            'tipo' => str_replace('_', ' ', $tipo),
            'operacao' => __($operacao),
            'id' => $registo->getKey(),
        ]), $registo, $dados);
    }
}

<?php

namespace App\Modules\IndividualRecords\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\Identity\Models\User;
use App\Modules\IndividualRecords\Enums\TipoProcesso;
use App\Modules\IndividualRecords\Models\DocumentoProcessoIndividual;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Processos individuais: três pastas (alunos, professores e funcionários), cada uma com uma
 * subpasta por pessoa, onde se guardam os documentos individuais dessa pessoa.
 *
 * No armazenamento a estrutura é a mesma: processos-individuais/<escola>/<tipo>/<nome-id>/.
 */
class ProcessoIndividualService
{
    public const PASTA_RAIZ = 'processos-individuais';

    public function __construct(
        private readonly AuditoriaService $auditoria,
        private readonly ContextoEscola $contexto,
    ) {}

    /**
     * Subpastas do tipo: as pessoas da escola, por ordem alfabética, com o número de documentos.
     *
     * @return LengthAwarePaginator<int, array{id: int, nome: string, detalhe: string|null, pasta: string, documentos_count: int}>
     */
    public function pessoas(TipoProcesso $tipo, ?string $pesquisa, int $porPagina = 30): LengthAwarePaginator
    {
        $modelo = $tipo->modelo();
        $tabela = (new $modelo)->getTable();
        $contagem = DocumentoProcessoIndividual::query()->selectRaw('count(*)')
            ->where('pessoa_type', (new $modelo)->getMorphClass())
            ->whereColumn('pessoa_id', "{$tabela}.id");

        $query = $this->consulta($tipo)
            ->select("{$tabela}.*")
            ->selectSub($contagem, 'documentos_count');

        if (filled($pesquisa)) {
            $query->where(fn (Builder $sub) => match ($tipo) {
                TipoProcesso::Funcionarios => $sub->where('nome', 'like', "%{$pesquisa}%")->orWhere('cargo', 'like', "%{$pesquisa}%"),
                TipoProcesso::Alunos => $sub->whereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$pesquisa}%"))->orWhere('numero_matricula', 'like', "%{$pesquisa}%"),
                TipoProcesso::Professores => $sub->whereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$pesquisa}%")),
            });
        }

        $pagina = $query->paginate($porPagina);
        $pagina->getCollection()->transform(fn (Model $pessoa) => [
            'id' => $pessoa->getKey(),
            'nome' => $this->nome($pessoa),
            'detalhe' => $this->detalhe($pessoa),
            'pasta' => basename($this->pasta($pessoa)),
            'documentos_count' => (int) $pessoa->getAttribute('documentos_count'),
        ]);

        return $pagina;
    }

    /**
     * Pessoa da escola em contexto (a subpasta aberta).
     */
    public function pessoa(TipoProcesso $tipo, int $id): Model
    {
        return $this->consulta($tipo)->findOrFail($id);
    }

    /**
     * @return Builder<Model>
     */
    private function consulta(TipoProcesso $tipo): Builder
    {
        return match ($tipo) {
            TipoProcesso::Funcionarios => Funcionario::query()->orderBy('nome'),
            TipoProcesso::Alunos => Aluno::query()->with('user:id,name')
                ->orderBy(User::query()->select('name')->whereColumn('users.id', 'alunos.user_id')),
            TipoProcesso::Professores => Professor::query()->with('user:id,name')
                ->orderBy(User::query()->select('name')->whereColumn('users.id', 'professores.user_id')),
        };
    }

    public function nome(Model $pessoa): string
    {
        return $pessoa instanceof Funcionario ? $pessoa->nome : ($pessoa->user?->name ?? __('Sem nome'));
    }

    public function detalhe(Model $pessoa): ?string
    {
        return match (true) {
            $pessoa instanceof Aluno => $pessoa->numero_matricula ? __('N.º :numero', ['numero' => $pessoa->numero_matricula]) : null,
            $pessoa instanceof Professor => $pessoa->especialidade,
            $pessoa instanceof Funcionario => $pessoa->cargo,
            default => null,
        };
    }

    /**
     * Pasta da pessoa no armazenamento (o id evita confundir pessoas com o mesmo nome).
     */
    public function pasta(Model $pessoa): string
    {
        $escola = $pessoa->getAttribute('escola_id') ?? $this->contexto->id();
        $nome = Str::slug($this->nome($pessoa)) ?: 'pessoa';

        return implode('/', [self::PASTA_RAIZ, $escola, TipoProcesso::deModelo($pessoa)->value, "{$nome}-{$pessoa->getKey()}"]);
    }

    /**
     * Carrega um ou mais ficheiros para a pasta da pessoa. Sem título, usa o nome do ficheiro.
     *
     * @param  list<UploadedFile>  $ficheiros
     * @return list<DocumentoProcessoIndividual>
     */
    public function carregar(Model $pessoa, array $ficheiros, ?string $titulo, ?string $categoria, User $autor): array
    {
        $pasta = $this->pasta($pessoa);

        return DB::transaction(function () use ($pessoa, $ficheiros, $titulo, $categoria, $autor, $pasta) {
            $documentos = [];

            foreach ($ficheiros as $ficheiro) {
                $documentos[] = DocumentoProcessoIndividual::query()->create([
                    'pessoa_type' => $pessoa->getMorphClass(),
                    'pessoa_id' => $pessoa->getKey(),
                    'user_id' => $autor->id,
                    'titulo' => filled($titulo) && count($ficheiros) === 1 ? $titulo : pathinfo($ficheiro->getClientOriginalName(), PATHINFO_FILENAME),
                    'categoria' => $categoria,
                    'ficheiro_path' => $ficheiro->store($pasta),
                    'nome_original' => $ficheiro->getClientOriginalName(),
                    'mime' => $ficheiro->getClientMimeType(),
                    'tamanho' => $ficheiro->getSize(),
                ]);
            }

            $this->auditoria->registar('processo_individual.carregado', __(':n documento(s) no processo individual de :nome', [
                'n' => count($documentos), 'nome' => $this->nome($pessoa),
            ]), $pessoa, ['documentos' => array_map(fn (DocumentoProcessoIndividual $documento) => $documento->titulo, $documentos)]);

            return $documentos;
        });
    }

    public function eliminar(DocumentoProcessoIndividual $documento): void
    {
        Storage::delete($documento->ficheiro_path);

        $this->auditoria->registar('processo_individual.eliminado', __('Documento eliminado do processo individual: :titulo', ['titulo' => $documento->titulo]), $documento);

        $documento->delete();
    }
}

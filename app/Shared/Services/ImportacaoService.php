<?php

namespace App\Shared\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Grades\Models\Nota;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\HumanResources\Requests\SaveFuncionarioRequest;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Bem;
use App\Modules\Inventory\Requests\SaveBemRequest;
use App\Modules\Library\Models\Livro;
use App\Modules\Library\Requests\SaveLivroRequest;
use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Requests\SaveAlunoRequest;
use App\Modules\Students\Services\AlunoService;
use App\Shared\Support\FolhaCalculo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Importação em massa a partir de Excel ou CSV (alunos, funcionários, livros e bens), para migrar
 * os dados de uma escola. Cada linha é validada com as mesmas regras dos formulários; as linhas
 * válidas são importadas e as restantes devolvidas com os erros.
 */
class ImportacaoService
{
    /**
     * Tipos: permissão necessária e colunas (chave => rótulo; * = obrigatória).
     *
     * @var array<string, array{titulo: string, permissoes: list<string>, colunas: array<string, string>}>
     */
    public const TIPOS = [
        'alunos' => ['titulo' => 'Alunos', 'permissoes' => ['alunos.gerir'], 'colunas' => [
            'name' => 'Nome*', 'email' => 'Email*', 'numero_matricula' => 'Número de matrícula', 'data_nascimento' => 'Data de nascimento',
            'sexo' => 'Sexo (M/F)', 'bi' => 'BI', 'naturalidade' => 'Naturalidade', 'morada' => 'Morada',
            'encarregado_nome' => 'Encarregado', 'encarregado_contacto' => 'Contacto do encarregado', 'turma' => 'Turma',
        ]],
        'funcionarios' => ['titulo' => 'Funcionários', 'permissoes' => ['funcionarios.gerir', 'rh.recrutamento'], 'colunas' => [
            'nome' => 'Nome*', 'bi' => 'BI', 'nuit' => 'NUIT', 'sexo' => 'Sexo (M/F)', 'data_nascimento' => 'Data de nascimento',
            'contacto' => 'Contacto', 'email' => 'Email', 'cargo' => 'Cargo*', 'departamento' => 'Departamento',
            'tipo_vinculo' => 'Vínculo*', 'data_admissao' => 'Data de admissão*', 'salario_base' => 'Salário base*', 'subsidios' => 'Subsídios',
            'banco' => 'Banco', 'nib' => 'NIB',
        ]],
        'livros' => ['titulo' => 'Livros da biblioteca', 'permissoes' => ['biblioteca.gerir'], 'colunas' => [
            'titulo' => 'Título*', 'autor' => 'Autor', 'isbn' => 'ISBN', 'editora' => 'Editora', 'ano' => 'Ano',
            'categoria' => 'Categoria', 'exemplares' => 'Exemplares*', 'localizacao' => 'Localização',
        ]],
        'notas' => ['titulo' => 'Notas (incluindo de anos anteriores)', 'permissoes' => ['pautas.validar'], 'colunas' => [
            'numero_matricula' => 'Número de matrícula*', 'ano' => 'Ano lectivo*', 'disciplina' => 'Disciplina*', 'trimestre' => 'Trimestre*',
            'tipo' => 'Tipo (ACS/AT)*', 'numero' => 'Número', 'valor' => 'Nota*',
        ]],
        'bens' => ['titulo' => 'Bens do inventário', 'permissoes' => ['inventario.gerir'], 'colunas' => [
            'codigo' => 'Código', 'nome' => 'Nome*', 'categoria' => 'Categoria', 'localizacao' => 'Localização', 'estado' => 'Estado*',
            'data_aquisicao' => 'Data de aquisição', 'valor_aquisicao' => 'Valor de aquisição', 'fornecedor' => 'Fornecedor',
            'numero_serie' => 'Número de série', 'responsavel' => 'Responsável',
        ]],
    ];

    public function __construct(
        private readonly AlunoService $alunos,
        private readonly AuditoriaService $auditoria,
    ) {}

    /**
     * @return list<string>
     */
    public function tiposPermitidos(User $user): array
    {
        return array_keys(array_filter(self::TIPOS, fn (array $tipo) => $user->temPermissao('dados.importar_exportar', ...$tipo['permissoes'])));
    }

    public function modelo(string $tipo): string
    {
        return FolhaCalculo::xlsx(self::TIPOS[$tipo]['titulo'], array_values(self::TIPOS[$tipo]['colunas']), []);
    }

    /**
     * Lê e valida o ficheiro, sem importar.
     *
     * @return list<array{linha: int, dados: array<string, mixed>, erros: list<string>}>
     */
    public function analisar(string $tipo, string $caminho, string $extensao): array
    {
        $linhas = FolhaCalculo::ler($caminho, $extensao);
        $cabecalho = array_map(fn ($titulo) => $this->chaveDaColuna($tipo, (string) $titulo), array_shift($linhas) ?? []);
        $resultado = [];
        $vistos = [];

        foreach (array_slice($linhas, 0, 5000) as $indice => $linha) {
            $dados = [];
            foreach ($cabecalho as $posicao => $chave) {
                if ($chave !== null) {
                    $dados[$chave] = $this->converter($chave, $linha[$posicao] ?? null);
                }
            }

            $erros = Validator::make($dados, $this->regras($tipo))->errors()->all();

            if ($tipo === 'notas' && $erros === [] && is_string($alvo = $this->destinoDaNota($dados))) {
                $erros[] = $alvo;
            }

            if ($tipo === 'alunos' && filled($dados['turma'] ?? null) && $this->turma((string) $dados['turma']) === null) {
                $erros[] = __('A turma :turma não existe no ano lectivo activo.', ['turma' => $dados['turma']]);
            }

            $unica = match ($tipo) {
                'alunos' => Str::lower((string) ($dados['email'] ?? '')),
                'bens' => (string) ($dados['codigo'] ?? ''),
                'notas' => implode('|', [$dados['numero_matricula'] ?? '', $dados['ano'] ?? '', Str::lower((string) ($dados['disciplina'] ?? '')), $dados['trimestre'] ?? '', $dados['tipo'] ?? '', $dados['numero'] ?? 1]),
                default => '',
            };
            if ($unica !== '' && isset($vistos[$unica])) {
                $erros[] = __('Repetido na linha :linha do ficheiro.', ['linha' => $vistos[$unica]]);
            }
            $vistos[$unica] ??= $indice + 2;

            $resultado[] = ['linha' => $indice + 2, 'dados' => $dados, 'erros' => $erros];
        }

        return $resultado;
    }

    /**
     * Importa as linhas válidas.
     *
     * @return array{importadas: int, rejeitadas: list<array{linha: int, dados: array<string, mixed>, erros: list<string>}>}
     */
    public function importar(string $tipo, string $caminho, string $extensao): array
    {
        $analise = $this->analisar($tipo, $caminho, $extensao);
        $importadas = 0;
        $rejeitadas = [];

        foreach ($analise as $linha) {
            if ($linha['erros'] !== []) {
                $rejeitadas[] = $linha;

                continue;
            }

            try {
                DB::transaction(fn () => $this->criar($tipo, $linha['dados']));
                $importadas++;
            } catch (Throwable $erro) {
                $rejeitadas[] = [...$linha, 'erros' => [Str::limit($erro->getMessage(), 200)]];
            }
        }

        $this->auditoria->registar('dados.importados', __('Importação de :tipo: :n registos', ['tipo' => self::TIPOS[$tipo]['titulo'], 'n' => $importadas]), null, ['rejeitadas' => count($rejeitadas)]);

        return ['importadas' => $importadas, 'rejeitadas' => $rejeitadas];
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function criar(string $tipo, array $dados): void
    {
        $dados = array_filter($dados, fn ($valor) => $valor !== null && $valor !== '');

        match ($tipo) {
            'alunos' => $this->alunos->criar([...collect($dados)->except('turma')->all(), 'turma_id' => isset($dados['turma']) ? $this->turma((string) $dados['turma'])?->id : null]),
            'funcionarios' => Funcionario::query()->create([...$dados, 'estado' => 'activo']),
            'livros' => Livro::query()->create($dados),
            'bens' => Bem::query()->create($dados),
            'notas' => Nota::query()->updateOrCreate([
                ...$this->destinoDaNota($dados),
                'trimestre' => (int) $dados['trimestre'],
                'tipo' => $dados['tipo'],
                'numero' => (int) ($dados['numero'] ?? 1),
            ], ['valor' => $dados['valor']]),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function regras(string $tipo): array
    {
        $regras = match ($tipo) {
            'alunos' => (new SaveAlunoRequest)->rules(),
            'funcionarios' => (new SaveFuncionarioRequest)->rules(),
            'livros' => (new SaveLivroRequest)->rules(),
            'bens' => (new SaveBemRequest)->rules(),
            'notas' => [
                'numero_matricula' => ['required', 'string', 'max:30'], 'ano' => ['required', 'integer', 'between:2000,2100'],
                'disciplina' => ['required', 'string', 'max:255'], 'trimestre' => ['required', 'integer', 'between:1,3'],
                'tipo' => ['required', Rule::enum(TipoNota::class)->only(TipoNota::lancaveis())], 'numero' => ['nullable', 'integer', 'between:1,5'], 'valor' => ['required', 'numeric', 'between:0,20'],
            ],
        };

        $regras = array_intersect_key($regras, self::TIPOS[$tipo]['colunas']);

        if ($tipo === 'alunos') {
            $regras['turma'] = ['nullable', 'string', 'max:100'];
        }

        return $regras;
    }

    private function chaveDaColuna(string $tipo, string $titulo): ?string
    {
        // Sem o texto entre parênteses: "Tipo (ACS/AT)*" e o antigo "Tipo (ACS/ACP/AT)*" são a mesma coluna.
        $normalizar = fn (string $texto) => Str::slug(preg_replace('/\s*\([^)]*\)/', '', str_replace('*', '', $texto)), '_');
        $alvo = $normalizar($titulo);

        foreach (self::TIPOS[$tipo]['colunas'] as $chave => $rotulo) {
            if ($alvo === $chave || $alvo === $normalizar($rotulo) || $alvo === $normalizar(__($rotulo))) {
                return $chave;
            }
        }

        return null;
    }

    private function converter(string $chave, ?string $valor): mixed
    {
        $valor = $valor === null ? null : trim($valor);

        if ($valor === null || $valor === '') {
            return null;
        }

        return match (true) {
            str_starts_with($chave, 'data_') => FolhaCalculo::data($valor),
            $chave === 'sexo' => Str::upper(Str::substr($valor, 0, 1)) === 'F' ? 'F' : (Str::upper(Str::substr($valor, 0, 1)) === 'M' || Str::upper(Str::substr($valor, 0, 1)) === 'H' ? 'M' : $valor),
            in_array($chave, ['salario_base', 'subsidios', 'valor_aquisicao'], true) => is_numeric(str_replace([' ', ','], ['', '.'], $valor)) ? (float) str_replace([' ', ','], ['', '.'], $valor) : $valor,
            in_array($chave, ['exemplares', 'ano'], true) => is_numeric($valor) ? (int) $valor : $valor,
            in_array($chave, ['tipo_vinculo', 'estado'], true) => Str::slug($valor, '_'),
            $chave === 'tipo' => Str::upper($valor),
            in_array($chave, ['trimestre', 'numero'], true) && is_numeric($valor) => (int) $valor,
            $chave === 'valor' => is_numeric(str_replace(',', '.', $valor)) ? (float) str_replace(',', '.', $valor) : $valor,
            default => $valor,
        };
    }

    /**
     * Aluno e turma-disciplina de uma nota (pela matrícula do aluno no ano indicado), ou o erro.
     *
     * @param  array<string, mixed>  $dados
     * @return array{aluno_id: int, turma_disciplina_id: int}|string
     */
    private function destinoDaNota(array $dados): array|string
    {
        $aluno = Aluno::query()->where('numero_matricula', $dados['numero_matricula'])->first();
        if ($aluno === null) {
            return __('Não existe o aluno com o número :numero.', ['numero' => $dados['numero_matricula']]);
        }

        $matricula = Matricula::query()->where('aluno_id', $aluno->id)->whereHas('anoLectivo', fn ($q) => $q->where('ano', $dados['ano']))->first();
        if ($matricula === null) {
            return __('O aluno não tem matrícula no ano :ano.', ['ano' => $dados['ano']]);
        }

        $turmaDisciplina = TurmaDisciplina::query()->where('turma_id', $matricula->turma_id)
            ->whereHas('disciplina', fn ($q) => $q->where('nome', $dados['disciplina'])->orWhere('codigo', $dados['disciplina']))->first();

        if ($turmaDisciplina === null) {
            return __('A disciplina :disciplina não existe na turma do aluno em :ano.', ['disciplina' => $dados['disciplina'], 'ano' => $dados['ano']]);
        }

        // Quem valida pautas com âmbito pedagógico (Director Adjunto de um ciclo) só importa notas das classes do âmbito.
        $user = auth()->user();
        if ($user !== null && ! app(AmbitoPedagogico::class)->abrangeClasse($user, $matricula->turma->classe, 'pautas.validar', 'dados.importar_exportar')) {
            return __('A turma do aluno (:n.ª classe) não está no seu âmbito.', ['n' => $matricula->turma->classe]);
        }

        return ['aluno_id' => $aluno->id, 'turma_disciplina_id' => $turmaDisciplina->id];
    }

    private function turma(string $nome): ?Turma
    {
        return Turma::query()->where('ano_lectivo_id', AnoLectivo::corrente()?->id ?? 0)->where('nome', $nome)->first();
    }
}

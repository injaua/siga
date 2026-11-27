<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Enums\FuncaoPedagogica as Funcao;
use App\Modules\Planning\Models\FuncaoPedagogica;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Âmbito da gestão pedagógica: o que vê (e gere) cada perfil com âmbito.
 *
 * - Director Adjunto Pedagógico do I/II Ciclo: as classes do seu ciclo;
 * - Coordenador de Ciclo: as classes do ciclo da sua função;
 * - Coordenador de Classe: a sua classe;
 * - Director de Turma: a sua turma;
 * - Delegado de Disciplina (do I/II Ciclo): a sua disciplina, nas classes do ciclo (ou do nível);
 * - e, sendo professor, as turmas em que lecciona.
 *
 * A restrição só se aplica a quem tem a permissão apenas por estes perfis: quem a tem também por
 * outro perfil (Director, Director Adjunto Pedagógico geral, administração…) ou directamente vê
 * toda a escola.
 */
class AmbitoPedagogico
{
    public const DAP_CICLO = ['director_adjunto_pedagogico_1ciclo' => 1, 'director_adjunto_pedagogico_2ciclo' => 2];

    /**
     * Perfis do sistema cujo acesso fica limitado ao âmbito.
     *
     * @var list<string>
     */
    public const PERFIS_COM_AMBITO = [
        'director_adjunto_pedagogico_1ciclo', 'director_adjunto_pedagogico_2ciclo', 'coordenador_ciclo', 'coordenador_classe',
        'delegado_disciplina', 'delegado_disciplina_1ciclo', 'delegado_disciplina_2ciclo', 'director_classe',
    ];

    /**
     * @var array<int, array{classes: list<int>, turmas: list<int>, disciplinas: list<array{classes: list<int>|null, disciplina_id: int}>, ambitos: list<array<string, mixed>>}>
     */
    private array $regras = [];

    public function __construct(private readonly EstruturaEnsinoService $ensino) {}

    /**
     * O utilizador tem alguma das permissões apenas através dos perfis com âmbito.
     */
    public function restrito(User $user, string ...$permissoes): bool
    {
        if (! $user->temPermissao(...$permissoes)) {
            return false;
        }

        $user->loadMissing(['perfis.permissoes', 'permissoesDirectas']);

        $globais = $user->perfis
            ->reject(fn (Perfil $perfil) => $perfil->entidade_id === null && in_array($perfil->slug, self::PERFIS_COM_AMBITO, true))
            ->flatMap(fn (Perfil $perfil) => $perfil->permissoes->pluck('chave'))
            ->merge($user->permissoesDirectas->pluck('chave'));

        return $globais->intersect($permissoes)->isEmpty();
    }

    /**
     * Classes, turmas e disciplinas abrangidas (ano lectivo corrente), e a descrição de cada âmbito.
     *
     * @return array{classes: list<int>, turmas: list<int>, disciplinas: list<array{classes: list<int>|null, disciplina_id: int}>, ambitos: list<array<string, mixed>>}
     */
    public function regras(User $user): array
    {
        if (isset($this->regras[$user->id])) {
            return $this->regras[$user->id];
        }

        $classes = [];
        $turmas = [];
        $disciplinas = [];
        $ambitos = [];

        foreach (self::DAP_CICLO as $slug => $ciclo) {
            if ($user->temPerfil($slug)) {
                $doCiclo = $this->ensino->classesDoCiclo($ciclo);
                $classes = [...$classes, ...$doCiclo];
                $ambitos[] = ['tipo' => 'ciclo', 'funcao' => __('Director Adjunto Pedagógico'), 'titulo' => $this->rotuloCiclo($ciclo, $doCiclo), 'classes' => $doCiclo, 'dap' => true];
            }
        }

        $funcoes = FuncaoPedagogica::query()->where('user_id', $user->id)->with(['turma:id,nome,classe,ano_lectivo_id', 'disciplina:id,nome'])->get();

        foreach ($funcoes as $funcao) {
            match ($funcao->funcao) {
                Funcao::CoordenadorCiclo => (function () use ($funcao, &$classes, &$ambitos) {
                    $doCiclo = $this->ensino->classesDe($funcao->nivel?->value ?? '', $funcao->ciclo?->value);
                    $classes = [...$classes, ...$doCiclo];
                    $ambitos[] = ['tipo' => 'ciclo', 'funcao' => __('Coordenador de Ciclo'), 'titulo' => $this->rotuloCiclo($funcao->ciclo?->value ?? 0, $doCiclo), 'classes' => $doCiclo];
                })(),
                Funcao::CoordenadorClasse => (function () use ($funcao, &$classes, &$ambitos) {
                    $classes[] = (int) $funcao->classe;
                    $ambitos[] = ['tipo' => 'classe', 'funcao' => __('Coordenador de Classe'), 'titulo' => __(':n.ª classe', ['n' => $funcao->classe]), 'classes' => [(int) $funcao->classe]];
                })(),
                Funcao::DirectorTurma => (function () use ($funcao, &$turmas, &$ambitos) {
                    if ($funcao->turma) {
                        $turmas[] = $funcao->turma->id;
                        $ambitos[] = ['tipo' => 'turma', 'funcao' => __('Director de Turma'), 'titulo' => __('Turma :turma', ['turma' => $funcao->turma->nome]), 'turmas' => [$funcao->turma->id]];
                    }
                })(),
                Funcao::DelegadoDisciplina => (function () use ($funcao, &$disciplinas, &$ambitos) {
                    $doAmbito = $funcao->nivel ? $this->ensino->classesDe($funcao->nivel->value, $funcao->ciclo?->value) : ($funcao->ciclo ? $this->ensino->classesDoCiclo($funcao->ciclo->value) : null);
                    $disciplinas[] = ['classes' => $doAmbito, 'disciplina_id' => (int) $funcao->disciplina_id];
                    $ambitos[] = ['tipo' => 'disciplina', 'funcao' => __('Delegado de Disciplina'), 'titulo' => trim(($funcao->disciplina?->nome ?? '').($funcao->ciclo ? ' — '.$this->rotuloCiclo($funcao->ciclo->value, $doAmbito ?? []) : '')),
                        'classes' => $doAmbito, 'disciplina_id' => (int) $funcao->disciplina_id];
                })(),
                Funcao::MembroConselhoEscola => null,
            };
        }

        return $this->regras[$user->id] = [
            'classes' => array_values(array_unique($classes)),
            'turmas' => array_values(array_unique($turmas)),
            'disciplinas' => $disciplinas,
            'ambitos' => $ambitos,
        ];
    }

    /**
     * Restringe as turmas às do âmbito (sem restrição, não altera a consulta).
     *
     * @param  Builder<Turma>  $turmas
     */
    public function filtrarTurmas(Builder $turmas, User $user, string ...$permissoes): void
    {
        if ($this->restrito($user, ...$permissoes)) {
            $this->aplicarTurmas($turmas, $user);
        }
    }

    /**
     * @param  Builder<Turma>  $turmas
     */
    private function aplicarTurmas(Builder $turmas, User $user): void
    {
        $regras = $this->regras($user);
        $tabela = $turmas->getModel()->getTable();

        $turmas->where(function (Builder $visivel) use ($regras, $user, $tabela) {
            $visivel->whereRaw('1 = 0')
                ->when($regras['classes'] !== [], fn (Builder $q) => $q->orWhereIn("{$tabela}.classe", $regras['classes']))
                ->when($regras['turmas'] !== [], fn (Builder $q) => $q->orWhereIn("{$tabela}.id", $regras['turmas']));

            foreach ($regras['disciplinas'] as $delegado) {
                $visivel->orWhere(fn (Builder $q) => $q
                    ->when($delegado['classes'] !== null, fn (Builder $c) => $c->whereIn("{$tabela}.classe", $delegado['classes'] ?: [0]))
                    ->whereHas('turmaDisciplinas', fn (Builder $td) => $td->where('disciplina_id', $delegado['disciplina_id'])));
            }

            if ($user->professor !== null) {
                $visivel->orWhereHas('turmaDisciplinas', fn (Builder $td) => $td->where('professor_id', $user->professor->id));
            }
        });
    }

    /**
     * Restringe as disciplinas das turmas (turma_disciplinas) às do âmbito: as das turmas e
     * classes abrangidas e, para o delegado, só a sua disciplina.
     *
     * @param  Builder<TurmaDisciplina>  $turmaDisciplinas
     */
    public function filtrarTurmaDisciplinas(Builder $turmaDisciplinas, User $user, string ...$permissoes): void
    {
        if ($this->restrito($user, ...$permissoes)) {
            $this->aplicarTurmaDisciplinas($turmaDisciplinas, $user);
        }
    }

    /**
     * @param  Builder<TurmaDisciplina>  $turmaDisciplinas
     */
    private function aplicarTurmaDisciplinas(Builder $turmaDisciplinas, User $user): void
    {
        $regras = $this->regras($user);

        $turmaDisciplinas->where(function (Builder $visivel) use ($regras, $user) {
            $visivel->whereRaw('1 = 0')
                ->when($regras['classes'] !== [], fn (Builder $q) => $q->orWhereHas('turma', fn (Builder $t) => $t->whereIn('classe', $regras['classes'])))
                ->when($regras['turmas'] !== [], fn (Builder $q) => $q->orWhereIn('turma_id', $regras['turmas']));

            foreach ($regras['disciplinas'] as $delegado) {
                $visivel->orWhere(fn (Builder $q) => $q->where('disciplina_id', $delegado['disciplina_id'])
                    ->when($delegado['classes'] !== null, fn (Builder $c) => $c->whereHas('turma', fn (Builder $t) => $t->whereIn('classe', $delegado['classes'] ?: [0]))));
            }

            if ($user->professor !== null) {
                $visivel->orWhere('professor_id', $user->professor->id);
            }
        });
    }

    /**
     * Alunos com matrícula activa numa turma do âmbito.
     *
     * @param  Builder<Aluno>  $alunos
     */
    public function filtrarAlunos(Builder $alunos, User $user, string ...$permissoes): void
    {
        if (! $this->restrito($user, ...$permissoes)) {
            return;
        }

        $alunos->whereHas('matriculas', fn (Builder $matricula) => $matricula->where('estado', 'activa')
            ->whereHas('turma', fn (Builder $turma) => $this->doAnoCorrente($turma)->tap(fn (Builder $t) => $this->filtrarTurmas($t, $user, ...$permissoes))));
    }

    /**
     * Professores que leccionam uma disciplina do âmbito (no ano lectivo corrente).
     *
     * @param  Builder<Professor>  $professores
     */
    public function filtrarProfessores(Builder $professores, User $user, string ...$permissoes): void
    {
        if (! $this->restrito($user, ...$permissoes)) {
            return;
        }

        $professores->whereHas('turmaDisciplinas', fn (Builder $td) => $td
            ->whereHas('turma', fn (Builder $turma) => $this->doAnoCorrente($turma))
            ->tap(fn (Builder $q) => $this->filtrarTurmaDisciplinas($q, $user, ...$permissoes)));
    }

    /**
     * Registos com classe e disciplina (ex.: exames) do âmbito.
     *
     * @param  Builder<Model>  $query
     */
    public function filtrarPorClasseEDisciplina(Builder $query, User $user, string ...$permissoes): void
    {
        if (! $this->restrito($user, ...$permissoes)) {
            return;
        }

        $regras = $this->regras($user);
        $classesDasTurmas = Turma::query()->whereIn('id', $regras['turmas'] ?: [0])->pluck('classe')->all();
        $classes = array_values(array_unique([...$regras['classes'], ...$classesDasTurmas]));

        $query->where(function (Builder $visivel) use ($regras, $classes) {
            $visivel->whereRaw('1 = 0')->when($classes !== [], fn (Builder $q) => $q->orWhereIn('classe', $classes));

            // O delegado vê os da sua disciplina e os da classe sem disciplina (ex.: o programa de ensino).
            foreach ($regras['disciplinas'] as $delegado) {
                $visivel->orWhere(fn (Builder $q) => $q->where(fn (Builder $d) => $d->where('disciplina_id', $delegado['disciplina_id'])->orWhereNull('disciplina_id'))
                    ->when($delegado['classes'] !== null, fn (Builder $c) => $c->whereIn('classe', $delegado['classes'] ?: [0])));
            }
        });
    }

    /**
     * Tem algum acesso pedagógico (turmas, alunos, professores, notas, horários) só pelos perfis
     * com âmbito: os dados das pessoas ficam limitados ao âmbito.
     */
    public function restritoNaPedagogia(User $user): bool
    {
        return $this->restrito($user, 'turmas.ver', 'alunos.ver', 'professores.ver', 'pautas.ver', 'horarios.ver');
    }

    /**
     * Pessoas que se podem ver (listas de destinatários, equipa): os funcionários e, dos alunos,
     * professores e encarregados, só os do âmbito.
     *
     * @param  Builder<User>  $utilizadores
     */
    public function filtrarUtilizadores(Builder $utilizadores, User $user): void
    {
        if (! $this->restritoNaPedagogia($user)) {
            return;
        }

        $utilizadores->where(fn (Builder $visivel) => $visivel
            ->where(fn (Builder $pessoal) => $pessoal->whereDoesntHave('aluno')->whereDoesntHave('professor')->whereDoesntHave('encarregado'))
            ->orWhereHas('aluno', fn (Builder $aluno) => $this->filtrarAlunosNoAmbito($aluno, $user))
            ->orWhereHas('professor', fn (Builder $professor) => $this->filtrarProfessoresNoAmbito($professor, $user))
            ->orWhereHas('encarregado', fn (Builder $encarregado) => $encarregado->whereHas('educandos', fn (Builder $aluno) => $this->filtrarAlunosNoAmbito($aluno, $user)))
            ->orWhere('users.id', $user->id));
    }

    public function abrangeAluno(User $user, Aluno $aluno, string ...$permissoes): bool
    {
        return ! $this->restrito($user, ...$permissoes)
            || Aluno::query()->whereKey($aluno->id)->tap(fn (Builder $q) => $this->filtrarAlunos($q, $user, ...$permissoes))->exists();
    }

    public function abrangeProfessor(User $user, Professor $professor, string ...$permissoes): bool
    {
        return ! $this->restrito($user, ...$permissoes)
            || $professor->user_id === $user->id
            || Professor::query()->whereKey($professor->id)->tap(fn (Builder $q) => $this->filtrarProfessores($q, $user, ...$permissoes))->exists();
    }

    /**
     * @param  Builder<Aluno>  $alunos
     */
    private function filtrarAlunosNoAmbito(Builder $alunos, User $user): void
    {
        $alunos->whereHas('matriculas', fn (Builder $matricula) => $matricula->where('estado', 'activa')
            ->whereHas('turma', fn (Builder $turma) => $this->doAnoCorrente($turma)->tap(fn (Builder $t) => $this->aplicarTurmas($t, $user))));
    }

    /**
     * @param  Builder<Professor>  $professores
     */
    private function filtrarProfessoresNoAmbito(Builder $professores, User $user): void
    {
        $professores->whereHas('turmaDisciplinas', fn (Builder $td) => $td
            ->whereHas('turma', fn (Builder $turma) => $this->doAnoCorrente($turma))
            ->tap(fn (Builder $q) => $this->aplicarTurmaDisciplinas($q, $user)));
    }

    public function abrangeTurma(User $user, Turma $turma, string ...$permissoes): bool
    {
        if (! $this->restrito($user, ...$permissoes)) {
            return true;
        }

        return Turma::query()->whereKey($turma->id)->tap(fn (Builder $q) => $this->filtrarTurmas($q, $user, ...$permissoes))->exists();
    }

    public function abrangeTurmaDisciplina(User $user, TurmaDisciplina $turmaDisciplina, string ...$permissoes): bool
    {
        if (! $this->restrito($user, ...$permissoes)) {
            return true;
        }

        return TurmaDisciplina::query()->whereKey($turmaDisciplina->id)->tap(fn (Builder $q) => $this->filtrarTurmaDisciplinas($q, $user, ...$permissoes))->exists();
    }

    /**
     * A classe está no âmbito de gestão (criar ou alterar turmas dessa classe).
     */
    public function abrangeClasse(User $user, int $classe, string ...$permissoes): bool
    {
        return ! $this->restrito($user, ...$permissoes) || in_array($classe, $this->regras($user)['classes'], true);
    }

    /**
     * Classes que uma função pedagógica abrange (nula = toda a escola, ou sem classes).
     *
     * @param  array<string, mixed>  $dados  funcao, nivel, ciclo, classe, turma_id
     * @return list<int>|null
     */
    public function classesDaFuncao(array $dados): ?array
    {
        $nivel = $dados['nivel'] ?? null;
        $ciclo = isset($dados['ciclo']) ? (int) $dados['ciclo'] : null;

        return match (Funcao::tryFrom((string) ($dados['funcao'] ?? ''))) {
            Funcao::CoordenadorCiclo => $nivel && $ciclo ? $this->ensino->classesDe($nivel, $ciclo) : null,
            Funcao::CoordenadorClasse => isset($dados['classe']) ? [(int) $dados['classe']] : null,
            Funcao::DirectorTurma => ($classe = Turma::query()->whereKey($dados['turma_id'] ?? 0)->value('classe')) ? [(int) $classe] : null,
            Funcao::DelegadoDisciplina => $nivel ? $this->ensino->classesDe($nivel, $ciclo) : ($ciclo ? $this->ensino->classesDoCiclo($ciclo) : null),
            default => null,
        };
    }

    /**
     * Quem atribui funções com um âmbito (o Director Adjunto Pedagógico de um ciclo) só atribui
     * funções cujas classes estejam todas no seu ciclo: coordenador do ciclo, coordenador de
     * classe, director de turma e delegado de disciplina do ciclo. Sem âmbito, atribui todas.
     *
     * @param  array<string, mixed>  $dados
     */
    public function abrangeFuncao(User $autor, array $dados): bool
    {
        if (! $this->restrito($autor, 'atribuicoes.gerir')) {
            return true;
        }

        $classes = $this->classesDaFuncao($dados);

        return $classes !== null && $classes !== [] && array_diff($classes, $this->regras($autor)['classes']) === [];
    }

    /**
     * @param  Builder<Turma>  $turmas
     * @return Builder<Turma>
     */
    private function doAnoCorrente(Builder $turmas): Builder
    {
        $anoId = AnoLectivo::corrente()?->id;

        return $turmas->when($anoId, fn (Builder $q) => $q->where('ano_lectivo_id', $anoId));
    }

    /**
     * Ex.: "I Ciclo (8.ª–10.ª classe)".
     *
     * @param  list<int>  $classes
     */
    private function rotuloCiclo(int $ciclo, array $classes): string
    {
        $nome = $ciclo === 2 ? __('II Ciclo') : __('I Ciclo');

        return $classes === [] ? $nome : __(':ciclo (:de.ª–:ate.ª classe)', ['ciclo' => $nome, 'de' => min($classes), 'ate' => max($classes)]);
    }

    /**
     * Nome de uma disciplina (para os painéis).
     */
    public function nomeDisciplina(int $id): ?string
    {
        return Disciplina::query()->whereKey($id)->value('nome');
    }
}

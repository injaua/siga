<?php

namespace App\Modules\Planning\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Academic\Services\EstruturaEnsinoService;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Enums\FuncaoPedagogica as Funcao;
use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Planning\Models\FuncaoPedagogica;
use App\Modules\Planning\Models\Planificacao;
use Illuminate\Database\Eloquent\Builder;

/**
 * Âmbito de cada utilizador na planificação pedagógica:
 *
 * - quem supervisiona (planificacoes.supervisionar: Direcção, Coordenação Pedagógica, Conselho
 *   Pedagógico) vê tudo e, com planificacoes.gerir, elabora tudo;
 * - o coordenador de ciclo, o coordenador de classe e o delegado de disciplina vêem e elaboram
 *   os documentos do seu ciclo, classe ou disciplina, e o director de turma vê os da classe da
 *   sua turma (funções atribuídas na ficha do professor);
 * - o professor elabora os seus planos de aula (só dele).
 *
 * Os programas de ensino e os planos analíticos e quinzenais são ficheiros no arquivo da
 * planificação: carrega-os e organiza-os quem gere a planificação e supervisiona ou tem uma
 * função pedagógica que elabora; os restantes (incluindo os professores) só os consultam.
 */
class AmbitoPlanificacao
{
    /**
     * Regras de âmbito já calculadas, por utilizador (o serviço vive durante um pedido).
     *
     * @var array<int, array{funcoes: list<array{classes: list<int>|null, disciplina_id: int|null, elabora: bool}>, lecciona: list<array{classe: int, disciplina_id: int}>}>
     */
    private array $regras = [];

    public function __construct(
        private readonly EstruturaEnsinoService $ensino,
        private readonly AmbitoPedagogico $pedagogico,
    ) {}

    /**
     * Supervisiona toda a escola (os Directores Adjuntos Pedagógicos de ciclo só o seu ciclo).
     */
    public function supervisiona(User $user): bool
    {
        return $user->temPermissao('planificacoes.supervisionar') && ! $this->pedagogico->restrito($user, 'planificacoes.supervisionar');
    }

    /**
     * Âmbito das funções pedagógicas (ciclo, classe ou disciplina) e pares classe/disciplina que
     * o utilizador lecciona no ano lectivo corrente.
     *
     * @return array{funcoes: list<array{classes: list<int>|null, disciplina_id: int|null, elabora: bool}>, lecciona: list<array{classe: int, disciplina_id: int}>}
     */
    public function regras(User $user): array
    {
        return $this->regras[$user->id] ??= [
            // toBase(): as regras são listas (sem funções, a colecção Eloquent vazia não aceitaria juntá-las).
            'funcoes' => FuncaoPedagogica::query()->where('user_id', $user->id)->with('turma:id,classe')->get()->toBase()
                ->map(fn (FuncaoPedagogica $funcao) => match ($funcao->funcao) {
                    Funcao::CoordenadorCiclo => ['classes' => $this->ensino->classesDe($funcao->nivel?->value ?? '', $funcao->ciclo?->value), 'disciplina_id' => null, 'elabora' => true],
                    Funcao::CoordenadorClasse => ['classes' => [$funcao->classe], 'disciplina_id' => null, 'elabora' => true],
                    Funcao::DelegadoDisciplina => ['classes' => $funcao->nivel ? $this->ensino->classesDe($funcao->nivel->value, $funcao->ciclo?->value) : ($funcao->ciclo ? $this->ensino->classesDoCiclo($funcao->ciclo->value) : null), 'disciplina_id' => $funcao->disciplina_id, 'elabora' => true],
                    // O director de turma acompanha (só consulta) a planificação da classe da sua turma.
                    Funcao::DirectorTurma => $funcao->turma ? ['classes' => [$funcao->turma->classe], 'disciplina_id' => null, 'elabora' => false] : null,
                    Funcao::MembroConselhoEscola => null,
                })
                ->filter()
                // O Director Adjunto Pedagógico de um ciclo vê e elabora as planificações do ciclo.
                ->concat(collect(AmbitoPedagogico::DAP_CICLO)->filter(fn (int $ciclo, string $slug) => $user->temPerfil($slug))
                    ->map(fn (int $ciclo) => ['classes' => $this->ensino->classesDoCiclo($ciclo), 'disciplina_id' => null, 'elabora' => true]))
                ->values()
                ->all(),
            'lecciona' => $this->leccionadas($user),
        ];
    }

    /**
     * @return list<array{classe: int, disciplina_id: int}>
     */
    private function leccionadas(User $user): array
    {
        if ($user->professor === null) {
            return [];
        }

        $anoId = AnoLectivo::corrente()?->id;

        return TurmaDisciplina::query()
            ->where('professor_id', $user->professor->id)
            ->whereHas('turma', fn (Builder $turma) => $turma->when($anoId, fn (Builder $query) => $query->where('ano_lectivo_id', $anoId)))
            ->with('turma:id,classe')
            ->get()
            ->map(fn (TurmaDisciplina $turmaDisciplina) => ['classe' => $turmaDisciplina->turma->classe, 'disciplina_id' => $turmaDisciplina->disciplina_id])
            ->unique(fn (array $par) => "{$par['classe']}-{$par['disciplina_id']}")
            ->values()
            ->all();
    }

    /**
     * Restringe a consulta aos documentos que o utilizador pode ver. Os planos de aula de um
     * professor não são vistos pelos colegas (só pela supervisão e pelas funções pedagógicas).
     *
     * @param  Builder<Planificacao>  $query
     */
    public function filtrar(Builder $query, User $user, TipoPlanificacao $tipo): void
    {
        if ($this->supervisiona($user)) {
            return;
        }

        $regras = $this->regras($user);

        $query->where(function (Builder $visivel) use ($regras, $tipo, $user) {
            $visivel->whereRaw('1 = 0');

            foreach ($regras['funcoes'] as $regra) {
                $visivel->orWhere(fn (Builder $q) => $q
                    ->when($regra['classes'] !== null, fn (Builder $c) => $c->whereIn('classe', $regra['classes'] ?: [0]))
                    ->when($regra['disciplina_id'] !== null, fn (Builder $d) => $d->where('disciplina_id', $regra['disciplina_id'])));
            }

            if ($tipo === TipoPlanificacao::Aula) {
                $visivel->orWhere('professor_id', $user->professor?->id ?? 0);

                return;
            }

            foreach ($regras['lecciona'] as $par) {
                $visivel->orWhere(fn (Builder $q) => $q->where('classe', $par['classe'])->where('disciplina_id', $par['disciplina_id']));
            }
        });
    }

    public function podeVer(User $user, Planificacao $planificacao): bool
    {
        if ($this->supervisiona($user) || $this->pelaFuncao($user, $planificacao->classe, $planificacao->disciplina_id)) {
            return true;
        }

        return $planificacao->tipo === TipoPlanificacao::Aula
            ? $planificacao->professor_id !== null && $planificacao->professor_id === $user->professor?->id
            : $this->lecciona($user, $planificacao->classe, $planificacao->disciplina_id);
    }

    /**
     * Pode elaborar no editor um documento deste tipo para a classe e a disciplina: só o plano de
     * aula, pelo professor que lecciona a disciplina na classe.
     */
    public function podeElaborar(User $user, TipoPlanificacao $tipo, int $classe, int $disciplinaId): bool
    {
        if ($tipo === TipoPlanificacao::Aula) {
            return $user->temPermissao('aulas.leccionar') && $this->lecciona($user, $classe, $disciplinaId);
        }

        // Os restantes tipos são ficheiros do arquivo da planificação (não se elaboram no editor).
        return false;
    }

    public function podeAlterar(User $user, Planificacao $planificacao): bool
    {
        if ($planificacao->tipo === TipoPlanificacao::Aula) {
            return $user->temPermissao('aulas.leccionar') && $planificacao->professor_id !== null && $planificacao->professor_id === $user->professor?->id;
        }

        return $this->podeElaborar($user, $planificacao->tipo, $planificacao->classe, $planificacao->disciplina_id);
    }

    /**
     * Carrega, organiza e elimina os ficheiros do arquivo da planificação (programas de ensino,
     * planos analíticos e planos quinzenais).
     */
    public function gereArquivo(User $user): bool
    {
        return $user->temPermissao('planificacoes.gerir')
            && ($this->supervisiona($user) || collect($this->regras($user)['funcoes'])->contains('elabora', true));
    }

    /**
     * Gere os documentos do arquivo desta classe e disciplina: a supervisão todos; as funções
     * pedagógicas (delegado, coordenadores) os do seu âmbito. Sem disciplina (o programa de
     * ensino, que é da classe), basta que a função abranja a classe.
     */
    public function gereArquivoDe(User $user, int $classe, ?int $disciplinaId): bool
    {
        return $this->gereArquivo($user)
            && ($this->supervisiona($user) || $this->pelaFuncao($user, $classe, $disciplinaId, paraElaborar: true));
    }

    /**
     * Resumo para o frontend: o que o utilizador vê e o que pode elaborar.
     *
     * @return array{supervisiona: bool, funcoes: list<array{classes: list<int>|null, disciplina_id: int|null, elabora: bool}>, lecciona: list<array{classe: int, disciplina_id: int}>, elabora: array<string, bool>}
     */
    public function resumo(User $user): array
    {
        $regras = $this->regras($user);
        $arquivo = $this->gereArquivo($user);

        return [
            'supervisiona' => $this->supervisiona($user),
            ...$regras,
            'elabora' => [
                TipoPlanificacao::Programa->value => $arquivo,
                TipoPlanificacao::Analitico->value => $arquivo,
                TipoPlanificacao::Quinzenal->value => $arquivo,
                TipoPlanificacao::Aula->value => $user->temPermissao('aulas.leccionar') && $regras['lecciona'] !== [],
            ],
        ];
    }

    private function pelaFuncao(User $user, int $classe, ?int $disciplinaId, bool $paraElaborar = false): bool
    {
        foreach ($this->regras($user)['funcoes'] as $regra) {
            if ($paraElaborar && ! $regra['elabora']) {
                continue;
            }

            if (($regra['classes'] === null || in_array($classe, $regra['classes'], true))
                && ($disciplinaId === null || $regra['disciplina_id'] === null || $regra['disciplina_id'] === $disciplinaId)) {
                return true;
            }
        }

        return false;
    }

    private function lecciona(User $user, int $classe, int $disciplinaId): bool
    {
        foreach ($this->regras($user)['lecciona'] as $par) {
            if ($par['classe'] === $classe && $par['disciplina_id'] === $disciplinaId) {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace App\Modules\Planning\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\TurmaDisciplina;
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
 * - o professor vê e elabora os planos analíticos e quinzenais das classes e disciplinas que
 *   lecciona e consulta o programa de ensino; o plano de aula é só dele.
 */
class AmbitoPlanificacao
{
    /**
     * Regras de âmbito já calculadas, por utilizador (o serviço vive durante um pedido).
     *
     * @var array<int, array{funcoes: list<array{classes: list<int>|null, disciplina_id: int|null, elabora: bool}>, lecciona: list<array{classe: int, disciplina_id: int}>}>
     */
    private array $regras = [];

    public function __construct(private readonly EstruturaEnsinoService $ensino) {}

    public function supervisiona(User $user): bool
    {
        return $user->temPermissao('planificacoes.supervisionar');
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
            'funcoes' => FuncaoPedagogica::query()->where('user_id', $user->id)->with('turma:id,classe')->get()
                ->map(fn (FuncaoPedagogica $funcao) => match ($funcao->funcao) {
                    Funcao::CoordenadorCiclo => ['classes' => $this->ensino->classesDe($funcao->nivel?->value ?? '', $funcao->ciclo?->value), 'disciplina_id' => null, 'elabora' => true],
                    Funcao::CoordenadorClasse => ['classes' => [$funcao->classe], 'disciplina_id' => null, 'elabora' => true],
                    Funcao::DelegadoDisciplina => ['classes' => $funcao->nivel ? $this->ensino->classesDe($funcao->nivel->value) : null, 'disciplina_id' => $funcao->disciplina_id, 'elabora' => true],
                    // O director de turma acompanha (só consulta) a planificação da classe da sua turma.
                    Funcao::DirectorTurma => $funcao->turma ? ['classes' => [$funcao->turma->classe], 'disciplina_id' => null, 'elabora' => false] : null,
                    Funcao::MembroConselhoEscola => null,
                })
                ->filter()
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
     * Pode elaborar um documento deste tipo para a classe e a disciplina. O plano de aula é do
     * professor que lecciona a disciplina na classe; o programa de ensino é da supervisão e das
     * funções pedagógicas; os planos analíticos e quinzenais também dos professores da disciplina.
     */
    public function podeElaborar(User $user, TipoPlanificacao $tipo, int $classe, int $disciplinaId): bool
    {
        if ($tipo === TipoPlanificacao::Aula) {
            return $user->temPermissao('aulas.leccionar') && $this->lecciona($user, $classe, $disciplinaId);
        }

        if (! $user->temPermissao('planificacoes.gerir')) {
            return false;
        }

        return $this->supervisiona($user)
            || $this->pelaFuncao($user, $classe, $disciplinaId, paraElaborar: true)
            || ($tipo !== TipoPlanificacao::Programa && $this->lecciona($user, $classe, $disciplinaId));
    }

    public function podeAlterar(User $user, Planificacao $planificacao): bool
    {
        if ($planificacao->tipo === TipoPlanificacao::Aula) {
            return $user->temPermissao('aulas.leccionar') && $planificacao->professor_id !== null && $planificacao->professor_id === $user->professor?->id;
        }

        return $this->podeElaborar($user, $planificacao->tipo, $planificacao->classe, $planificacao->disciplina_id);
    }

    /**
     * Resumo para o frontend: o que o utilizador vê e o que pode elaborar.
     *
     * @return array{supervisiona: bool, funcoes: list<array{classes: list<int>|null, disciplina_id: int|null, elabora: bool}>, lecciona: list<array{classe: int, disciplina_id: int}>, elabora: array<string, bool>}
     */
    public function resumo(User $user): array
    {
        $regras = $this->regras($user);
        $temAmbito = $this->supervisiona($user) || collect($regras['funcoes'])->contains('elabora', true);
        $gere = $user->temPermissao('planificacoes.gerir');

        return [
            'supervisiona' => $this->supervisiona($user),
            ...$regras,
            'elabora' => [
                TipoPlanificacao::Programa->value => $gere && $temAmbito,
                TipoPlanificacao::Analitico->value => $gere && ($temAmbito || $regras['lecciona'] !== []),
                TipoPlanificacao::Quinzenal->value => $gere && ($temAmbito || $regras['lecciona'] !== []),
                TipoPlanificacao::Aula->value => $user->temPermissao('aulas.leccionar') && $regras['lecciona'] !== [],
            ],
        ];
    }

    private function pelaFuncao(User $user, int $classe, int $disciplinaId, bool $paraElaborar = false): bool
    {
        foreach ($this->regras($user)['funcoes'] as $regra) {
            if ($paraElaborar && ! $regra['elabora']) {
                continue;
            }

            if (($regra['classes'] === null || in_array($classe, $regra['classes'], true))
                && ($regra['disciplina_id'] === null || $regra['disciplina_id'] === $disciplinaId)) {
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

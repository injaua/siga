<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Enums\NivelEnsino as Nivel;
use App\Modules\Academic\Models\CicloEnsino;
use App\Modules\Academic\Models\NivelEnsino;
use App\Modules\Academic\Models\Turma;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Organizations\Services\EstruturaService;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Estrutura de ensino da escola em contexto: os níveis de ensino que oferece (primário,
 * secundário), os dois ciclos de cada um e as classes de cada ciclo. Sem estrutura registada,
 * a escola aceita todas as classes (1.ª à 12.ª).
 */
class EstruturaEnsinoService
{
    /**
     * Níveis de ensino já carregados, por escola (o serviço vive durante um pedido).
     *
     * @var array<int, Collection<int, NivelEnsino>>
     */
    private array $carregados = [];

    public function __construct(
        private readonly ContextoEscola $contexto,
        private readonly AuditoriaService $auditoria,
        private readonly EstruturaService $estrutura,
    ) {}

    /**
     * @return Collection<int, NivelEnsino>
     */
    public function niveis(): Collection
    {
        $escolaId = $this->contexto->id();

        if ($escolaId === null) {
            return collect();
        }

        return $this->carregados[$escolaId] ??= NivelEnsino::query()
            ->with('ciclos')
            ->get()
            ->sortBy(fn (NivelEnsino $nivelEnsino) => array_search($nivelEnsino->nivel, Nivel::cases(), true))
            ->values();
    }

    public function configurada(): bool
    {
        return $this->niveis()->isNotEmpty();
    }

    /**
     * Classes leccionadas na escola, por ordem.
     *
     * @return list<int>
     */
    public function classes(): array
    {
        return $this->niveis()
            ->flatMap(fn (NivelEnsino $nivelEnsino) => $nivelEnsino->ciclos->flatMap(fn (CicloEnsino $ciclo) => $ciclo->classes()))
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Classes de um nível de ensino (ou só de um dos seus ciclos).
     *
     * @return list<int>
     */
    public function classesDe(string $nivel, ?int $ciclo = null): array
    {
        return $this->niveis()
            ->filter(fn (NivelEnsino $nivelEnsino) => $nivelEnsino->nivel->value === $nivel)
            ->flatMap(fn (NivelEnsino $nivelEnsino) => $nivelEnsino->ciclos)
            ->filter(fn (CicloEnsino $cicloEnsino) => $ciclo === null || $cicloEnsino->ciclo->value === $ciclo)
            ->flatMap(fn (CicloEnsino $cicloEnsino) => $cicloEnsino->classes())
            ->values()
            ->all();
    }

    /**
     * Classes de um ciclo em todos os níveis de ensino da escola (ex.: o I Ciclo do ESG).
     *
     * @return list<int>
     */
    public function classesDoCiclo(int $ciclo): array
    {
        return $this->niveis()
            ->flatMap(fn (NivelEnsino $nivelEnsino) => $nivelEnsino->ciclos)
            ->filter(fn (CicloEnsino $cicloEnsino) => $cicloEnsino->ciclo->value === $ciclo)
            ->flatMap(fn (CicloEnsino $cicloEnsino) => $cicloEnsino->classes())
            ->unique()->sort()->values()->all();
    }

    /**
     * Nível de ensino e ciclo a que pertence a classe, ou null se a escola não a tiver registada.
     *
     * @return array{nivel: string, nivel_label: string, ciclo: int, ciclo_label: string}|null
     */
    public function descrever(?int $classe): ?array
    {
        if ($classe === null) {
            return null;
        }

        foreach ($this->niveis() as $nivelEnsino) {
            foreach ($nivelEnsino->ciclos as $ciclo) {
                if ($classe >= $ciclo->classe_inicial && $classe <= $ciclo->classe_final) {
                    return [
                        'nivel' => $nivelEnsino->nivel->value,
                        'nivel_label' => $nivelEnsino->nivel->label(),
                        'ciclo' => $ciclo->ciclo->value,
                        'ciclo_label' => $ciclo->ciclo->label(),
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Estrutura para o frontend: níveis de ensino com os seus ciclos e classes.
     *
     * @return list<array{nivel: string, label: string, ciclos: list<array{ciclo: int, label: string, classe_inicial: int, classe_final: int, classes: list<int>}>}>
     */
    public function paraApresentar(): array
    {
        return $this->niveis()->map(fn (NivelEnsino $nivelEnsino) => [
            'nivel' => $nivelEnsino->nivel->value,
            'label' => $nivelEnsino->nivel->label(),
            'ciclos' => $nivelEnsino->ciclos->map(fn (CicloEnsino $ciclo) => [
                'ciclo' => $ciclo->ciclo->value,
                'label' => $ciclo->ciclo->label(),
                'classe_inicial' => $ciclo->classe_inicial,
                'classe_final' => $ciclo->classe_final,
                'classes' => $ciclo->classes(),
            ])->values()->all(),
        ])->values()->all();
    }

    /**
     * Substitui a estrutura da escola. Não deixa retirar classes que ainda tenham turmas.
     * O nível de ensino da escola (dados institucionais) passa a reflectir os níveis registados.
     *
     * @param  list<array{nivel: string, ciclos: list<array{ciclo: int, classe_inicial: int, classe_final: int}>}>  $niveis
     *
     * @throws ValidationException
     */
    public function guardar(array $niveis): void
    {
        $classes = collect($niveis)
            ->flatMap(fn (array $nivel) => collect($nivel['ciclos'])->flatMap(fn (array $ciclo) => range($ciclo['classe_inicial'], $ciclo['classe_final'])))
            ->all();

        $semNivel = Turma::query()->whereNotIn('classe', $classes)->distinct()->orderBy('classe')->pluck('classe');

        if ($semNivel->isNotEmpty()) {
            throw ValidationException::withMessages(['niveis' => trans_choice(
                'A :classes classe tem turmas e tem de pertencer a um nível de ensino.|As classes :classes têm turmas e têm de pertencer a um nível de ensino.',
                $semNivel->count(),
                ['classes' => $semNivel->map(fn (int $classe) => "{$classe}.ª")->join(', ', ' e ')],
            )]);
        }

        DB::transaction(function () use ($niveis) {
            NivelEnsino::query()->whereNotIn('nivel', array_column($niveis, 'nivel'))->delete();

            foreach ($niveis as $dados) {
                $nivelEnsino = NivelEnsino::query()->firstOrCreate(['nivel' => $dados['nivel']]);
                $nivelEnsino->ciclos()->delete();
                $nivelEnsino->ciclos()->createMany($dados['ciclos']);
            }

            $descricaoNiveis = collect($niveis)
                ->map(fn (array $nivel) => Nivel::from($nivel['nivel']))
                ->sortBy(fn (Nivel $nivel) => array_search($nivel, Nivel::cases(), true))
                ->map(fn (Nivel $nivel) => $nivel->label())
                ->join(' e ') ?: null;

            Configuracao::query()->updateOrCreate(['chave' => 'escola_nivel_ensino'], ['valor' => $descricaoNiveis]);
            $this->estrutura->actualizarDaConfiguracao($this->contexto->escola(), ['escola_nivel_ensino' => $descricaoNiveis]);

            $this->auditoria->registar('ensino.actualizado', __('Estrutura de ensino actualizada: :nivel', [
                'nivel' => $descricaoNiveis ?? __('sem níveis de ensino'),
            ]), null, ['niveis' => $niveis], $this->contexto->id());
        });

        unset($this->carregados[$this->contexto->id()]);
    }
}

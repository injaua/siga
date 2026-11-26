<?php

namespace App\Modules\Reporting\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Attendance\Models\Presenca;
use App\Modules\Finance\Models\Cobranca;
use App\Modules\Grades\Models\Nota;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Comparação das escolas da jurisdição do utilizador (rede ou plataforma): dimensão, notas
 * positivas do trimestre em curso, assiduidade dos últimos 30 dias e cobrança das propinas do
 * ano, com alertas para as escolas bem abaixo da média.
 */
class ComparativoRedeService
{
    /**
     * Diferença (pontos percentuais) abaixo da média que gera um alerta.
     */
    public const LIMIAR_ALERTA = 10;

    /**
     * @var array<string, string>
     */
    public const INDICADORES = [
        'positivas' => 'Notas positivas (%)',
        'media' => 'Média das notas',
        'assiduidade' => 'Assiduidade, 30 dias (%)',
        'cobranca' => 'Propinas cobradas (%)',
    ];

    public function __construct(private readonly ContextoEscola $contexto) {}

    /**
     * @return array{escolas: list<array<string, mixed>>, medias: array<string, float|null>, alertas: list<array<string, mixed>>}
     */
    public function comparar(User $user): array
    {
        $escolas = Entidade::query()->escolas()->where('activo', true)
            ->when(! $user->isPlataforma(), fn ($query) => $query->whereIn('id', $user->jurisdicao() ?? []))
            ->orderBy('nome')->get();

        $linhas = $escolas->map(fn (Entidade $escola) => Cache::remember("comparativo.{$escola->id}", now()->addMinutes(15), fn () => [
            'id' => $escola->id,
            'nome' => $escola->nome,
            ...$this->contexto->executarEm($escola, fn () => $this->indicadores()),
        ]))->values();

        $medias = collect(array_keys(self::INDICADORES))->mapWithKeys(function (string $chave) use ($linhas) {
            $valores = $linhas->pluck($chave)->filter(fn ($valor) => $valor !== null);

            return [$chave => $valores->isEmpty() ? null : round($valores->avg(), 1)];
        })->all();

        return ['escolas' => $linhas->all(), 'medias' => $medias, 'alertas' => $this->alertas($linhas, $medias)];
    }

    /**
     * @return array<string, int|float|null>
     */
    private function indicadores(): array
    {
        $ano = AnoLectivo::corrente();
        $trimestre = (int) (Configuracao::valor('trimestre_actual') ?? 1);
        $notas = Nota::query()->where('trimestre', $trimestre)->whereHas('turmaDisciplina.turma', fn ($query) => $query->where('ano_lectivo_id', $ano?->id ?? 0));
        $totalNotas = (clone $notas)->count();
        $presencas = Presenca::query()->whereHas('aula', fn ($query) => $query->whereDate('data', '>=', today()->subDays(30)));
        $totalPresencas = (clone $presencas)->count();
        $cobrancas = Cobranca::query()->whereNot('estado', 'anulada')->whereYear('vencimento', today()->year)->whereDate('vencimento', '<=', today());
        $emitido = (float) (clone $cobrancas)->sum('valor');

        return [
            'alunos' => Matricula::query()->where('ano_lectivo_id', $ano?->id ?? 0)->where('estado', EstadoMatricula::Activa->value)->count(),
            'turmas' => Turma::query()->where('ano_lectivo_id', $ano?->id ?? 0)->count(),
            'professores' => Professor::query()->count(),
            'positivas' => $totalNotas ? round((clone $notas)->where('valor', '>=', 10)->count() / $totalNotas * 100, 1) : null,
            'media' => $totalNotas ? round((float) (clone $notas)->avg('valor'), 1) : null,
            'assiduidade' => $totalPresencas ? round((clone $presencas)->whereIn('status', ['presente', 'atraso'])->count() / $totalPresencas * 100, 1) : null,
            'cobranca' => $emitido > 0 ? round((float) (clone $cobrancas)->sum('valor_pago') / $emitido * 100, 1) : null,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $linhas
     * @param  array<string, float|null>  $medias
     * @return list<array<string, mixed>>
     */
    private function alertas(Collection $linhas, array $medias): array
    {
        $alertas = [];

        foreach ($linhas as $linha) {
            foreach (['positivas', 'assiduidade', 'cobranca'] as $chave) {
                if ($linha[$chave] !== null && $medias[$chave] !== null && $medias[$chave] - $linha[$chave] >= self::LIMIAR_ALERTA) {
                    $alertas[] = ['escola' => $linha['nome'], 'indicador' => $chave, 'valor' => $linha[$chave], 'media' => $medias[$chave]];
                }
            }
        }

        return $alertas;
    }
}

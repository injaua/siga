<?php

namespace App\Modules\Planning\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Planning\Models\DocumentoPlanificacao;
use App\Modules\Planning\Models\Planificacao;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Grava os documentos da planificação: guarda o ficheiro de origem (Word ou PDF), garante a
 * ligação ao documento a que cada um se subordina e preenche o título quando vem vazio.
 */
class PlanificacaoService
{
    public function __construct(
        private readonly AmbitoPlanificacao $ambito,
        private readonly AuditoriaService $auditoria,
        private readonly ContextoEscola $contexto,
    ) {}

    /**
     * @param  array<string, mixed>  $dados
     *
     * @throws ValidationException
     */
    public function guardar(TipoPlanificacao $tipo, array $dados, ?UploadedFile $ficheiro, User $user, ?Planificacao $planificacao = null): Planificacao
    {
        $dados = $this->completar($tipo, $dados, $user, $planificacao);

        if (! $this->ambito->podeElaborar($user, $tipo, $dados['classe'], $dados['disciplina_id'])) {
            throw ValidationException::withMessages(['disciplina_id' => $tipo === TipoPlanificacao::Aula
                ? __('Só o professor que lecciona a disciplina nesta classe pode elaborar o plano de aula.')
                : __('Não pode elaborar :documento desta classe e disciplina.', ['documento' => mb_strtolower($tipo->label())])]);
        }

        $colunas = array_keys($tipo->colunas());
        $dados['linhas'] = collect($dados['linhas'] ?? [])
            ->map(fn (array $linha) => array_map(fn ($valor) => trim((string) $valor), array_replace(array_fill_keys($colunas, ''), Arr::only($linha, $colunas))))
            ->filter(fn (array $linha) => implode('', $linha) !== '')
            ->values()
            ->all();
        $dados['cabecalho'] = array_values(array_filter(array_map('trim', $dados['cabecalho'] ?? []), fn (string $linha) => $linha !== ''));
        $dados['campos'] = Arr::only(array_filter($dados['campos'] ?? [], fn ($valor) => filled($valor)), array_keys($tipo->camposExtra())) ?: null;
        $dados['titulo'] = filled($dados['titulo'] ?? null) ? $dados['titulo'] : $this->tituloAutomatico($tipo, $dados);

        return DB::transaction(function () use ($tipo, $dados, $ficheiro, $user, $planificacao) {
            $anterior = $planificacao?->ficheiro_path;
            $planificacao ??= new Planificacao(['tipo' => $tipo, 'user_id' => $user->id, 'origem' => 'formulario']);
            $planificacao->fill(Arr::except($dados, ['turma_ids']));

            if ($ficheiro) {
                $planificacao->fill([
                    'ficheiro_path' => $ficheiro->store('planificacoes/'.$this->contexto->id()),
                    'ficheiro_nome' => $ficheiro->getClientOriginalName(),
                    'origem' => 'ficheiro',
                ]);
            }

            $novo = ! $planificacao->exists;
            $planificacao->save();

            if ($tipo === TipoPlanificacao::Aula) {
                $planificacao->turmas()->sync($dados['turma_ids']);
            }

            if ($ficheiro && $anterior) {
                DB::afterCommit(fn () => Storage::delete($anterior));
            }

            $this->auditoria->registar($novo ? 'planificacao.criada' : 'planificacao.actualizada', __(':documento :accao: :titulo', [
                'documento' => $tipo->label(),
                'accao' => $novo ? __('criado') : __('actualizado'),
                'titulo' => $planificacao->titulo,
            ]), $planificacao, [], $this->contexto->id());

            return $planificacao;
        });
    }

    public function eliminar(Planificacao $planificacao): void
    {
        if ($planificacao->filhos()->exists()) {
            throw ValidationException::withMessages(['planificacao' => __('Há documentos que dependem deste (ex.: planos de aula de um plano quinzenal). Elimine-os ou altere-os primeiro.')]);
        }

        DB::transaction(function () use ($planificacao) {
            $this->auditoria->registar('planificacao.eliminada', __(':documento eliminado: :titulo', [
                'documento' => $planificacao->tipo->label(),
                'titulo' => $planificacao->titulo,
            ]), $planificacao, [], $this->contexto->id());

            $planificacao->delete();
        });

        if ($planificacao->ficheiro_path) {
            Storage::delete($planificacao->ficheiro_path);
        }
    }

    /**
     * O plano de aula depende de um plano quinzenal do arquivo: herda a classe, a disciplina, o
     * ano e o trimestre, e o dia tem de estar no período do plano quinzenal. Os outros documentos só se ligam a um documento
     * da mesma classe e disciplina (e, no plano quinzenal, do mesmo trimestre).
     *
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function completar(TipoPlanificacao $tipo, array $dados, User $user, ?Planificacao $actual): array
    {
        $pai = filled($dados['plano_pai_id'] ?? null) ? Planificacao::query()->find($dados['plano_pai_id']) : null;

        if ($tipo === TipoPlanificacao::Aula) {
            $quinzenal = DocumentoPlanificacao::query()->where('tipo', TipoPlanificacao::Quinzenal->value)->find($dados['documento_quinzenal_id'] ?? 0);

            if ($quinzenal === null) {
                throw ValidationException::withMessages(['documento_quinzenal_id' => __('Escolha o plano quinzenal de que o plano de aula depende.')]);
            }

            if ($quinzenal->data_inicio && ($dados['data'] < $quinzenal->data_inicio->toDateString() || $dados['data'] > $quinzenal->data_fim->toDateString())) {
                throw ValidationException::withMessages(['data' => __('A data tem de estar no período do plano quinzenal (:inicio a :fim).', [
                    'inicio' => $quinzenal->data_inicio->format('d/m/Y'),
                    'fim' => $quinzenal->data_fim->format('d/m/Y'),
                ])]);
            }

            $dados = [...$dados,
                'plano_pai_id' => null,
                'classe' => (int) $quinzenal->classe,
                'disciplina_id' => (int) $quinzenal->disciplina_id,
                'ano_lectivo_id' => $quinzenal->ano_lectivo_id,
                'trimestre' => $quinzenal->trimestre,
                'professor_id' => $actual?->professor_id ?? $user->professor?->id];
            $disciplina = Disciplina::query()->find($dados['disciplina_id']);
            $turmasLeccionadas = TurmaDisciplina::query()
                ->where('professor_id', $dados['professor_id'] ?? 0)
                ->where('disciplina_id', $dados['disciplina_id'])
                ->whereHas('turma', fn (Builder $turma) => $turma->where('classe', $dados['classe']))
                ->pluck('turma_id')
                ->all();

            if (array_diff($dados['turma_ids'], $turmasLeccionadas) !== []) {
                throw ValidationException::withMessages(['turma_ids' => __('Escolha apenas turmas da :classe.ª classe em que lecciona :disciplina.', [
                    'classe' => $dados['classe'],
                    'disciplina' => $disciplina?->nome,
                ])]);
            }

            return $dados;
        }

        $dados['classe'] = (int) $dados['classe'];
        $dados['disciplina_id'] = (int) $dados['disciplina_id'];

        if ($pai !== null && ($pai->tipo !== $tipo->pai() || $pai->classe !== $dados['classe'] || $pai->disciplina_id !== $dados['disciplina_id']
            || ($tipo === TipoPlanificacao::Quinzenal && $pai->trimestre !== (int) $dados['trimestre']))) {
            throw ValidationException::withMessages(['plano_pai_id' => __('O :documento escolhido não é da mesma classe e disciplina (e trimestre).', [
                'documento' => mb_strtolower($tipo->pai()?->label() ?? ''),
            ])]);
        }

        return $dados;
    }

    /**
     * Ex.: "Plano analítico de Biologia — 12.ª classe, 2.º trimestre de 2026".
     *
     * @param  array<string, mixed>  $dados
     */
    private function tituloAutomatico(TipoPlanificacao $tipo, array $dados): string
    {
        $disciplina = Disciplina::query()->find($dados['disciplina_id'])?->nome;
        $ano = filled($dados['ano_lectivo_id'] ?? null) ? AnoLectivo::query()->find($dados['ano_lectivo_id'])?->ano : null;
        $partes = [__(':n.ª classe', ['n' => $dados['classe']])];

        if (filled($dados['trimestre'] ?? null)) {
            $partes[] = __(':n.º trimestre', ['n' => $dados['trimestre']]).($ano ? ' '.__('de :ano', ['ano' => $ano]) : '');
        } elseif ($ano) {
            $partes[] = (string) $ano;
        }

        if ($tipo === TipoPlanificacao::Quinzenal && filled($dados['data_inicio'] ?? null)) {
            $partes[] = date('d/m', strtotime($dados['data_inicio'])).'–'.date('d/m', strtotime($dados['data_fim']));
        }

        if ($tipo === TipoPlanificacao::Aula) {
            $partes = [filled($dados['campos']['tema'] ?? null) ? $dados['campos']['tema'] : date('d/m/Y', strtotime($dados['data']))];
        }

        return "{$tipo->label()} de {$disciplina} — ".implode(', ', $partes);
    }
}

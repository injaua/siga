<?php

namespace App\Modules\Planning\Resources;

use App\Modules\Academic\Services\EstruturaEnsinoService;
use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Planning\Models\Planificacao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Planificacao
 */
class PlanificacaoResource extends JsonResource
{
    /**
     * O documento tem um campo "data" (a data do plano de aula): sem isto, o Laravel tomaria a
     * resposta por já embrulhada em "data".
     */
    public static bool $forceWrapping = true;

    /**
     * Na listagem vêm só os dados de identificação; o texto e a tabela, ao abrir o documento.
     */
    public bool $completo = false;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'tipo_label' => $this->tipo->label(),
            'titulo' => $this->titulo,
            'classe' => $this->classe,
            'ensino' => app(EstruturaEnsinoService::class)->descrever($this->classe),
            'disciplina' => $this->whenLoaded('disciplina', fn () => ['id' => $this->disciplina->id, 'nome' => $this->disciplina->nome]),
            'disciplina_id' => $this->disciplina_id,
            'ano_lectivo_id' => $this->ano_lectivo_id,
            'ano_lectivo' => $this->whenLoaded('anoLectivo', fn () => $this->anoLectivo?->ano),
            'trimestre' => $this->trimestre,
            'data_inicio' => $this->data_inicio?->toDateString(),
            'data_fim' => $this->data_fim?->toDateString(),
            'data' => $this->data?->toDateString(),
            'hora_inicio' => $this->hora_inicio ? substr($this->hora_inicio, 0, 5) : null,
            'duracao' => $this->duracao,
            'plano_pai_id' => $this->plano_pai_id,
            'documento_quinzenal_id' => $this->documento_quinzenal_id,
            // Plano quinzenal (ficheiro do arquivo) de que o plano de aula depende.
            'quinzenal' => $this->whenLoaded('quinzenal', fn () => $this->quinzenal ? [
                'id' => $this->quinzenal->id, 'titulo' => $this->quinzenal->titulo, 'pasta_id' => $this->quinzenal->pasta_id,
                'data_inicio' => $this->quinzenal->data_inicio?->toDateString(), 'data_fim' => $this->quinzenal->data_fim?->toDateString(),
            ] : null),
            'pai' => $this->whenLoaded('pai', fn () => $this->pai ? [
                'id' => $this->pai->id, 'tipo' => $this->pai->tipo->value, 'titulo' => $this->pai->titulo,
                'data_inicio' => $this->pai->data_inicio?->toDateString(), 'data_fim' => $this->pai->data_fim?->toDateString(),
            ] : null),
            'professor' => $this->whenLoaded('professor', fn () => $this->professor?->user?->name),
            'turmas' => $this->whenLoaded('turmas', fn () => $this->turmas->map(fn ($turma) => ['id' => $turma->id, 'nome' => $turma->nome])->values()),
            'autor' => $this->whenLoaded('autor', fn () => $this->autor?->name),
            'origem' => $this->origem,
            'ficheiro_nome' => $this->ficheiro_nome,
            'filhos_count' => $this->whenCounted('filhos'),
            'linhas_count' => count($this->linhas ?? []),
            'actualizado_em' => $this->updated_at?->format('Y-m-d H:i'),
            'pode_alterar' => $request->user()?->can('update', $this->resource) ?? false,
            ...($this->completo ? [
                'titulo_documento' => $this->tituloDocumento(),
                'cabecalho' => $this->cabecalho ?? [],
                'texto' => $this->texto,
                'campos' => (object) ($this->campos ?? []),
                'linhas' => $this->linhas ?? [],
                'colunas' => collect($this->tipo->colunas())->map(fn (string $label, string $chave) => ['chave' => $chave, 'label' => $label])->values(),
                'campos_extra' => collect($this->tipo->camposExtra())->map(fn (string $label, string $chave) => ['chave' => $chave, 'label' => $label])->values(),
                'filhos' => $this->whenLoaded('filhos', fn () => $this->filhos->map(fn (Planificacao $filho) => [
                    'id' => $filho->id, 'tipo' => $filho->tipo->value, 'titulo' => $filho->titulo,
                    'data' => $filho->data?->toDateString(), 'data_inicio' => $filho->data_inicio?->toDateString(),
                ])->values()),
            ] : []),
        ];
    }

    /**
     * Título impresso: ex. "PLANO ANALÍTICO DA DISCIPLINA DE BIOLOGIA" e "12ª CLASSE, II TRIMESTRE, 2021".
     *
     * @return list<string>
     */
    private function tituloDocumento(): array
    {
        $romanos = [1 => 'I', 2 => 'II', 3 => 'III'];
        $disciplina = mb_strtoupper($this->disciplina?->nome ?? '');
        $segunda = array_filter([
            __(':nª CLASSE', ['n' => $this->classe]),
            $this->trimestre ? __(':romano TRIMESTRE', ['romano' => $romanos[$this->trimestre]]) : null,
            $this->anoLectivo?->ano,
        ]);
        $linhas = [__(':documento DA DISCIPLINA DE :disciplina', ['documento' => $this->tipo->tituloDocumento(), 'disciplina' => $disciplina]), implode(', ', $segunda)];

        if ($this->tipo === TipoPlanificacao::Quinzenal && $this->data_inicio) {
            $linhas[] = __('PERÍODO: :inicio A :fim', ['inicio' => $this->data_inicio->format('d/m/Y'), 'fim' => $this->data_fim?->format('d/m/Y')]);
        }

        if ($this->tipo === TipoPlanificacao::Aula && $this->data) {
            $linhas[] = __('DATA: :data · HORA: :hora · DURAÇÃO: :duracao MIN', [
                'data' => $this->data->format('d/m/Y'), 'hora' => substr((string) $this->hora_inicio, 0, 5), 'duracao' => $this->duracao,
            ]);
        }

        return $linhas;
    }

    public function completo(): static
    {
        $this->completo = true;

        return $this;
    }
}

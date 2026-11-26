<?php

namespace App\Modules\Planning\Requests;

use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Planning\Models\Planificacao;
use App\Modules\Schools\Support\ContextoEscola;
use App\Shared\Requests\Concerns\AceitaCarregamento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Documento de planificação, enviado como multipart: os dados vão em "dados" (JSON) e o
 * ficheiro de origem (Word ou PDF), opcional, em "ficheiro". Quem pode elaborar é verificado
 * pelo PlanificacaoService (âmbito do utilizador).
 */
class SavePlanificacaoRequest extends FormRequest
{
    use AceitaCarregamento;

    /**
     * Tipos MIME aceites: PDF e Word (alguns servidores identificam o .docx como ZIP e o .doc
     * como ficheiro OLE). O conteúdo é confirmado ao ler o ficheiro.
     */
    public const TIPOS_FICHEIRO = 'application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,'
        .'application/zip,application/x-zip-compressed,application/octet-stream,application/x-ole-storage,application/CDFV2';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('dados'))) {
            $this->merge(json_decode($this->input('dados'), true) ?: []);
        }

        // Ficheiro enviado em partes (programas de ensino em PDF passam facilmente os 2 MB).
        $this->usarCarregamento('ficheiro');

        /** @var Planificacao|null $planificacao */
        $planificacao = $this->route('planificacao');

        if ($planificacao) {
            $this->merge(['tipo' => $planificacao->tipo->value]);
        }
    }

    public function tipo(): TipoPlanificacao
    {
        return TipoPlanificacao::from($this->input('tipo'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tipo = TipoPlanificacao::tryFrom((string) $this->input('tipo'));
        $escola = app(ContextoEscola::class)->id();
        $aula = $tipo === TipoPlanificacao::Aula;
        $comTrimestre = in_array($tipo, [TipoPlanificacao::Analitico, TipoPlanificacao::Quinzenal], true);

        return [
            'tipo' => ['required', Rule::enum(TipoPlanificacao::class)],
            'titulo' => ['nullable', 'string', 'max:255'],
            'classe' => [$aula ? 'nullable' : 'required', 'integer', 'between:1,12'],
            'disciplina_id' => [$aula ? 'nullable' : 'required', 'integer', Rule::exists('disciplinas', 'id')->where('escola_id', $escola)],
            'ano_lectivo_id' => [$comTrimestre ? 'required' : 'nullable', 'integer', Rule::exists('anos_lectivos', 'id')->where('escola_id', $escola)],
            'trimestre' => [$comTrimestre ? 'required' : 'nullable', 'integer', 'between:1,3'],
            'data_inicio' => [$tipo === TipoPlanificacao::Quinzenal ? 'required' : 'nullable', 'date'],
            'data_fim' => [$tipo === TipoPlanificacao::Quinzenal ? 'required' : 'nullable', 'date', 'after_or_equal:data_inicio',
                ...($tipo === TipoPlanificacao::Quinzenal && $this->date('data_inicio') ? ['before_or_equal:'.$this->date('data_inicio')->addDays(13)->toDateString()] : [])],
            'plano_pai_id' => [$aula ? 'required' : 'nullable', 'integer', Rule::exists('planificacoes', 'id')->where('escola_id', $escola)],
            'data' => [$aula ? 'required' : 'nullable', 'date'],
            'hora_inicio' => [$aula ? 'required' : 'nullable', 'date_format:H:i'],
            'duracao' => [$aula ? 'required' : 'nullable', 'integer', 'between:10,300'],
            'turma_ids' => [$aula ? 'required' : 'nullable', 'array', 'min:1'],
            'turma_ids.*' => ['integer', 'distinct'],
            'cabecalho' => ['nullable', 'array', 'max:15'],
            'cabecalho.*' => ['nullable', 'string', 'max:255'],
            'texto' => ['nullable', 'string', 'max:2000000'],
            'campos' => ['nullable', 'array'],
            'campos.*' => ['nullable', 'string', 'max:20000'],
            'linhas' => ['nullable', 'array', 'max:1000'],
            'linhas.*' => ['array'],
            'linhas.*.*' => ['nullable', 'string', 'max:20000'],
            'ficheiro' => ['nullable', 'file', 'max:20480', 'extensions:pdf,doc,docx', 'mimetypes:'.self::TIPOS_FICHEIRO],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'data_fim.before_or_equal' => __('O plano quinzenal cobre no máximo duas semanas (14 dias).'),
            'ficheiro.uploaded' => __('O ficheiro não chegou ao servidor (pode exceder o limite de envio). Tente de novo.'),
            'ficheiro.max' => __('O ficheiro excede 20 MB.'),
            'turma_ids.required' => __('Escolha as turmas em que o plano de aula será usado.'),
            'plano_pai_id.required' => __('Escolha o plano quinzenal a que o plano de aula pertence.'),
        ];
    }
}

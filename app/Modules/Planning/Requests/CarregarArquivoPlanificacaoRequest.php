<?php

namespace App\Modules\Planning\Requests;

use App\Modules\Planning\Enums\TipoPlanificacao;
use App\Modules\Schools\Support\ContextoEscola;
use App\Shared\Requests\Concerns\AceitaCarregamento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Carregamento de um programa de ensino, plano analítico ou plano quinzenal (Word ou PDF) para
 * uma pasta do arquivo, com a sua dependência e os seus dados (regrasDependencias). O ficheiro
 * pode chegar em partes, para passar o limite de upload do PHP.
 */
class CarregarArquivoPlanificacaoRequest extends FormRequest
{
    use AceitaCarregamento;

    /**
     * Quem gere o arquivo é verificado no controller (AmbitoPlanificacao::gereArquivo).
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->usarCarregamento('ficheiro');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ficheiro' => ['required', 'file', 'max:51200', 'extensions:pdf,doc,docx,odt'],
            'titulo' => ['nullable', 'string', 'max:255'],
            'pasta_id' => ['nullable', 'integer'],
            ...self::regrasDependencias($this->tipo(), $this->date('data_inicio')),
        ];
    }

    /**
     * O tipo vem da rota (já convertido no enum pela ligação dos parâmetros).
     */
    private function tipo(): ?TipoPlanificacao
    {
        $tipo = $this->route('tipo');

        return $tipo instanceof TipoPlanificacao ? $tipo : TipoPlanificacao::tryFrom((string) $tipo);
    }

    /**
     * Programa: classe; plano analítico: o programa de que depende (de que herda a classe), a
     * disciplina, o ano lectivo e o trimestre; plano quinzenal: o plano analítico de que depende e o período (até 14 dias).
     *
     * @param  bool  $obrigatorio  na edição, os dados só se validam quando são enviados
     * @return array<string, array<mixed>>
     */
    public static function regrasDependencias(?TipoPlanificacao $tipo, ?Carbon $inicio, bool $obrigatorio = true): array
    {
        $escola = app(ContextoEscola::class)->id();
        $exige = $obrigatorio ? 'required' : 'sometimes';

        return match ($tipo) {
            TipoPlanificacao::Programa => [
                'classe' => [$exige, 'integer', 'between:1,12'],
            ],
            TipoPlanificacao::Analitico => [
                'documento_pai_id' => [$exige, 'integer'],
                'disciplina_id' => [$exige, 'integer', Rule::exists('disciplinas', 'id')->where('escola_id', $escola)],
                'ano_lectivo_id' => [$exige, 'integer', Rule::exists('anos_lectivos', 'id')->where('escola_id', $escola)],
                'trimestre' => [$exige, 'integer', 'between:1,3'],
            ],
            TipoPlanificacao::Quinzenal => [
                'documento_pai_id' => [$exige, 'integer'],
                'data_inicio' => [$exige, 'date'],
                'data_fim' => [$exige, 'date', 'after_or_equal:data_inicio', ...($inicio ? ['before_or_equal:'.$inicio->copy()->addDays(13)->toDateString()] : [])],
            ],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ficheiro.extensions' => __('Envie um ficheiro Word (.docx ou .doc) ou PDF.'),
            'ficheiro.max' => __('O ficheiro excede 50 MB.'),
            'data_fim.before_or_equal' => __('O plano quinzenal cobre no máximo duas semanas (14 dias).'),
        ];
    }
}

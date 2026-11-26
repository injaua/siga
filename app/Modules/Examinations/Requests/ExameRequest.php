<?php

namespace App\Modules\Examinations\Requests;

use App\Modules\Examinations\Models\Exame;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Agendamento de exames e registo de resultados.
 */
class ExameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->route()->getName() === 'exames.resultados') {
            return [
                'linhas' => ['required', 'array'],
                'linhas.*.aluno_id' => ['required', 'integer'],
                'linhas.*.presente' => ['nullable', 'boolean'],
                'linhas.*.nota' => ['nullable', 'numeric', 'between:0,20'],
                'linhas.*.ocorrencia' => ['nullable', 'string', 'max:1000'],
            ];
        }

        return [
            'ano_lectivo_id' => ['required', 'integer', NaEscola::existe('anos_lectivos')],
            'disciplina_id' => ['required', 'integer', NaEscola::existe('disciplinas')],
            'classe' => ['required', 'integer', 'between:1,13'],
            'epoca' => ['required', Rule::in(Exame::EPOCAS)],
            'data' => ['required', 'date'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'duracao' => ['required', 'integer', 'between:15,480'],
            'sala' => ['nullable', 'string', 'max:100'],
            'estado' => ['sometimes', Rule::in(Exame::ESTADOS)],
            'observacoes' => ['nullable', 'string', 'max:2000'],
            'vigilantes' => ['sometimes', 'array'],
            'vigilantes.*' => ['integer', 'distinct', NaEscola::existe('professores')],
        ];
    }
}

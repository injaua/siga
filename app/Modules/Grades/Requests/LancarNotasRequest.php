<?php

namespace App\Modules\Grades\Requests;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Grades\Services\AvaliacaoService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LancarNotasRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var TurmaDisciplina $turmaDisciplina */
        $turmaDisciplina = $this->route('turma_disciplina');

        return $this->user()->can('lancarNotas', $turmaDisciplina);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var TurmaDisciplina $turmaDisciplina */
        $turmaDisciplina = $this->route('turma_disciplina');

        return [
            // Só o trimestre actual está aberto ao lançamento.
            'trimestre' => ['required', 'integer', Rule::in([app(AvaliacaoService::class)->trimestreActual()])],
            'notas' => ['required', 'array'],
            'notas.*.aluno_id' => [
                'required', 'integer',
                Rule::exists('matriculas', 'aluno_id')->where('turma_id', $turmaDisciplina->turma_id),
            ],
            'notas.*.tipo' => ['required', Rule::enum(TipoNota::class)->only(TipoNota::lancaveis())],
            'notas.*.numero' => ['required', 'integer', 'between:1,5'],
            'notas.*.valor' => ['nullable', 'numeric', 'between:0,20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'trimestre.in' => __('Só o trimestre actual (:n.º) está aberto ao lançamento de notas.', ['n' => app(AvaliacaoService::class)->trimestreActual()]),
            'notas.*.trimestre.in' => __('Só o trimestre actual (:n.º) está aberto ao lançamento de notas.', ['n' => app(AvaliacaoService::class)->trimestreActual()]),
            'notas.*.valor.between' => __('As notas devem estar entre 0 e 20 valores.'),
            'notas.*.aluno_id.exists' => __('O aluno não está matriculado nesta turma.'),
        ];
    }
}

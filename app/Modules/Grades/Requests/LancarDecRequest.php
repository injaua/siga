<?php

namespace App\Modules\Grades\Requests;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Grades\Services\AvaliacaoService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Lançamento no DEC (o ano inteiro numa folha): cada nota indica o seu trimestre, que tem de ser
 * o trimestre actual (os outros estão fechados). Só ACS (até 5 por trimestre) e AT.
 */
class LancarDecRequest extends LancarNotasRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var TurmaDisciplina $turmaDisciplina */
        $turmaDisciplina = $this->route('turma_disciplina');

        return [
            'notas' => ['required', 'array'],
            'notas.*.aluno_id' => ['required', 'integer', Rule::exists('matriculas', 'aluno_id')->where('turma_id', $turmaDisciplina->turma_id)],
            'notas.*.trimestre' => ['required', 'integer', Rule::in([app(AvaliacaoService::class)->trimestreActual()])],
            'notas.*.tipo' => ['required', Rule::enum(TipoNota::class)->only(TipoNota::lancaveis())],
            'notas.*.numero' => ['required', 'integer', 'between:1,5'],
            'notas.*.valor' => ['nullable', 'numeric', 'between:0,20'],
        ];
    }
}

<?php

namespace App\Modules\Attendance\Requests;

use App\Modules\Academic\Models\Aula;
use App\Modules\Attendance\Enums\EstadoPresenca;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistarPresencasRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Aula $aula */
        $aula = $this->route('aula');

        return $this->user()->can('leccionar', $aula->turmaDisciplina);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Aula $aula */
        $aula = $this->route('aula');

        return [
            'presencas' => ['required', 'array'],
            'presencas.*.aluno_id' => [
                'required', 'integer',
                Rule::exists('matriculas', 'aluno_id')->where('turma_id', $aula->turmaDisciplina->turma_id),
            ],
            'presencas.*.status' => ['required', Rule::enum(EstadoPresenca::class)],
            'presencas.*.observacao' => ['nullable', 'string', 'max:255'],
        ];
    }
}

<?php

namespace App\Modules\Academic\Requests;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveTurmaDisciplinaRequest extends FormRequest
{
    /**
     * O acesso é restringido à gestão (admin/secretaria) pelo middleware da rota.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var TurmaDisciplina|null $turmaDisciplina */
        $turmaDisciplina = $this->route('turma_disciplina');

        if ($turmaDisciplina) {
            return [
                'professor_id' => ['sometimes', 'nullable', 'integer', Rule::exists('professores', 'id')->where('escola_id', app(ContextoEscola::class)->id())],
                'carga_horaria' => ['sometimes', 'nullable', 'integer', 'between:0,15'],
            ];
        }

        return [
            'turma_id' => ['required', 'integer', Rule::exists('turmas', 'id')->where('escola_id', app(ContextoEscola::class)->id())],
            'disciplina_id' => [
                'required', 'integer', Rule::exists('disciplinas', 'id')->where('escola_id', app(ContextoEscola::class)->id()),
                Rule::unique('turma_disciplinas', 'disciplina_id')->where('turma_id', $this->integer('turma_id')),
            ],
            'professor_id' => ['nullable', 'integer', Rule::exists('professores', 'id')->where('escola_id', app(ContextoEscola::class)->id())],
            'carga_horaria' => ['nullable', 'integer', 'between:0,15'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'disciplina_id.unique' => __('Esta disciplina já está associada à turma.'),
            'carga_horaria.between' => __('A carga horária deve estar entre 0 e 15 tempos semanais.'),
        ];
    }
}

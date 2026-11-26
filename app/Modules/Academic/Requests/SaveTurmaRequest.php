<?php

namespace App\Modules\Academic\Requests;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Services\EstruturaEnsinoService;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Timetables\Enums\Turno;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveTurmaRequest extends FormRequest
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
        /** @var Turma|null $turma */
        $turma = $this->route('turma');
        $ensino = app(EstruturaEnsinoService::class);

        return [
            'ano_lectivo_id' => ['required', 'integer', Rule::exists('anos_lectivos', 'id')->where('escola_id', app(ContextoEscola::class)->id())],
            'nome' => [
                'required', 'string', 'max:50',
                Rule::unique('turmas', 'nome')->where('ano_lectivo_id', $this->integer('ano_lectivo_id'))->ignore($turma),
            ],
            // Com a estrutura de ensino registada, só as classes dos níveis de ensino da escola.
            'classe' => ['required', 'integer', 'between:1,12', ...($ensino->configurada() ? [Rule::in($ensino->classes())] : [])],
            'turno' => ['nullable', Rule::enum(Turno::class)],
            'sala' => ['nullable', 'string', 'max:30'],
            'disciplina_ids' => ['sometimes', 'array'],
            'disciplina_ids.*' => ['integer', Rule::exists('disciplinas', 'id')->where('escola_id', app(ContextoEscola::class)->id())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nome.unique' => __('Já existe uma turma com este nome no ano lectivo seleccionado.'),
            'classe.in' => __('A escola não lecciona esta classe. Registe-a primeiro num nível de ensino (Ensino e classes).'),
        ];
    }
}

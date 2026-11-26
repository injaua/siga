<?php

namespace App\Modules\Admissions\Requests;

use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveMatriculaRequest extends FormRequest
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
        /** @var Matricula|null $matricula */
        $matricula = $this->route('matricula');

        return [
            'aluno_id' => [$matricula ? 'prohibited' : 'required', 'integer', Rule::exists('alunos', 'id')->where('escola_id', app(ContextoEscola::class)->id())],
            'turma_id' => [$matricula ? 'sometimes' : 'required', 'integer', Rule::exists('turmas', 'id')->where('escola_id', app(ContextoEscola::class)->id())],
            'data_matricula' => ['nullable', 'date'],
            'estado' => ['sometimes', Rule::enum(EstadoMatricula::class)],
        ];
    }
}

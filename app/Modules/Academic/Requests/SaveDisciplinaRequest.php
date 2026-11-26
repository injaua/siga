<?php

namespace App\Modules\Academic\Requests;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDisciplinaRequest extends FormRequest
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
        /** @var Disciplina|null $disciplina */
        $disciplina = $this->route('disciplina');

        return [
            'nome' => ['required', 'string', 'max:100', Rule::unique('disciplinas', 'nome')->where('escola_id', app(ContextoEscola::class)->id())->ignore($disciplina)],
            'codigo' => ['nullable', 'string', 'max:20', Rule::unique('disciplinas', 'codigo')->where('escola_id', app(ContextoEscola::class)->id())->ignore($disciplina)],
        ];
    }
}

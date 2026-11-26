<?php

namespace App\Modules\Health\Requests;

use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Criação e edição: vacina administrada a um aluno.
 */
class SaveVacinaAlunoRequest extends FormRequest
{
    /**
     * O acesso é restringido pelo middleware da rota.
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
        return [
            'aluno_id' => ['required', 'integer', NaEscola::existe('alunos')],
            'vacina' => ['required', 'string', 'max:100'],
            'dose' => ['nullable', 'string', 'max:30'],
            'data' => ['nullable', 'date', 'before_or_equal:today'],
            'observacoes' => ['nullable', 'string', 'max:255'],
        ];
    }
}

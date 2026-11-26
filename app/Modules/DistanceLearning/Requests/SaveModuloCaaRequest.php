<?php

namespace App\Modules\DistanceLearning\Requests;

use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Criação e edição: módulo de estudo do ensino à distância (disciplina e classe), distribuído aos alunos do CAA.
 */
class SaveModuloCaaRequest extends FormRequest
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
            'disciplina_id' => ['required', 'integer', NaEscola::existe('disciplinas')],
            'classe' => ['required', 'integer', 'between:1,12'],
            'numero' => ['required', 'integer', 'between:1,99'],
            'titulo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:3000'],
            'documento_id' => ['nullable', 'integer', NaEscola::existe('documentos')],
        ];
    }
}

<?php

namespace App\Modules\Health\Requests;

use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Criação e edição: atendimento de saúde de um aluno na escola (motivo e acção cifrados).
 */
class SaveAtendimentoSaudeRequest extends FormRequest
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
            'data_hora' => ['required', 'date'],
            'motivo' => ['required', 'string', 'max:3000'],
            'accao' => ['nullable', 'string', 'max:3000'],
            'encaminhado_para' => ['nullable', 'string', 'max:255'],
            'encarregado_contactado' => ['sometimes', 'boolean'],
        ];
    }
}

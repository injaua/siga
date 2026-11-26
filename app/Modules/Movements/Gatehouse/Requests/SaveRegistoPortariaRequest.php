<?php

namespace App\Modules\Movements\Gatehouse\Requests;

use App\Modules\Movements\Gatehouse\Models\RegistoPortaria;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: entrada e saída de uma pessoa na portaria (visitante, aluno fora de horas, funcionário, fornecedor).
 */
class SaveRegistoPortariaRequest extends FormRequest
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
            'tipo_pessoa' => ['required', Rule::in(RegistoPortaria::TIPOS)],
            'nome' => ['required', 'string', 'max:255'],
            'documento' => ['nullable', 'string', 'max:60'],
            'aluno_id' => ['nullable', 'integer', NaEscola::existe('alunos')],
            'motivo' => ['required', 'string', 'max:255'],
            'pessoa_visitada' => ['nullable', 'string', 'max:255'],
            'viatura' => ['nullable', 'string', 'max:30'],
            'autorizado_por' => ['nullable', 'string', 'max:255', Rule::requiredIf(fn () => $this->input('tipo_pessoa') === 'aluno')],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

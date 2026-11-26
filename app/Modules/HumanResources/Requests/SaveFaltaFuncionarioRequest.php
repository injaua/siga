<?php

namespace App\Modules\HumanResources\Requests;

use App\Modules\HumanResources\Models\FaltaFuncionario;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: falta de um funcionário; as injustificadas descontam no salário do mês.
 */
class SaveFaltaFuncionarioRequest extends FormRequest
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
            'funcionario_id' => ['required', 'integer', NaEscola::existe('funcionarios')],
            'data' => ['required', 'date'],
            'tipo' => ['required', Rule::in(FaltaFuncionario::TIPOS)],
            'dias' => ['required', 'numeric', 'min:0.5', 'max:31'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ];
    }
}

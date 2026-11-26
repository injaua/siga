<?php

namespace App\Modules\Finance\Requests;

use App\Modules\Finance\Models\Rubrica;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: rubrica de cobrança da escola (propina mensal, taxa de matrícula, exame, uniforme, multa…).
 */
class SaveRubricaRequest extends FormRequest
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
            'nome' => ['required', 'string', 'max:255'],
            'tipo' => ['required', Rule::in(Rubrica::TIPOS)],
            'valor' => ['required', 'numeric', 'min:0'],
            'periodicidade' => ['required', Rule::in(Rubrica::PERIODICIDADES)],
            'classe' => ['nullable', 'integer', 'between:1,13'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}

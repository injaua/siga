<?php

namespace App\Modules\Boarding\Requests;

use App\Modules\Boarding\Models\SupervisaoInternato;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: supervisão diária de uma área do internato (dormitórios, balneários, refeitório), com o estado encontrado.
 */
class SaveSupervisaoInternatoRequest extends FormRequest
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
            'data' => ['required', 'date', 'before_or_equal:today'],
            'area' => ['required', 'string', 'max:60'],
            'estado' => ['required', Rule::in(SupervisaoInternato::ESTADOS)],
            'observacoes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}

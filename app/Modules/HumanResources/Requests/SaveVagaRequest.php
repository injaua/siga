<?php

namespace App\Modules\HumanResources\Requests;

use App\Modules\HumanResources\Models\Vaga;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: vaga de recrutamento (processo de contratação).
 */
class SaveVagaRequest extends FormRequest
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
            'titulo' => ['required', 'string', 'max:255'],
            'cargo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'requisitos' => ['nullable', 'string', 'max:5000'],
            'quantidade' => ['required', 'integer', 'min:1'],
            'data_limite' => ['nullable', 'date'],
            'estado' => ['required', Rule::in(Vaga::ESTADOS)],
        ];
    }
}

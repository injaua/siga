<?php

namespace App\Modules\Transport\Requests;

use App\Modules\Transport\Models\Viatura;
use App\Shared\Support\NaEscola;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Criação e edição: viatura do transporte escolar, com a lotação e a validade do seguro e da inspecção.
 */
class SaveViaturaRequest extends FormRequest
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
            'matricula' => ['required', 'string', 'max:20', NaEscola::unico('viaturas', 'matricula', $this->route('viatura'))],
            'marca' => ['nullable', 'string', 'max:60'],
            'modelo' => ['nullable', 'string', 'max:60'],
            'lotacao' => ['required', 'integer', 'between:1,120'],
            'estado' => ['required', Rule::in(Viatura::ESTADOS)],
            'seguro_valido_ate' => ['nullable', 'date'],
            'inspeccao_valida_ate' => ['nullable', 'date'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}

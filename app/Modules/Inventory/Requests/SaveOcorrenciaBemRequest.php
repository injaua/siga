<?php

namespace App\Modules\Inventory\Requests;

use App\Modules\Inventory\Models\OcorrenciaBem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Transferência, avaria, manutenção, reparação ou abate de um bem.
 */
class SaveOcorrenciaBemRequest extends FormRequest
{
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
            'tipo' => ['required', Rule::in(OcorrenciaBem::TIPOS)],
            'data' => ['required', 'date', 'before_or_equal:today'],
            'descricao' => ['required', 'string', 'max:2000'],
            'custo' => ['nullable', 'numeric', 'min:0'],
            'localizacao_nova' => ['nullable', 'required_if:tipo,transferencia', 'string', 'max:255'],
        ];
    }
}
